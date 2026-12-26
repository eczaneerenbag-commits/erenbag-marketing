# Yayına alma (canlı sunucu)

Hedef: Türkiye'de bir VPS (ör. Turhost VPS 4: 4 vCPU, 8 GB RAM) üzerinde **Ubuntu 24.04**. Yedekler ayrı bir sağlayıcıda tutulur.

## 1. Sunucu hazırlığı

```bash
# root olarak
adduser deploy && usermod -aG sudo deploy
apt update && apt -y upgrade
apt -y install software-properties-common curl unzip git ufw fail2ban
add-apt-repository -y ppa:ondrej/php
apt -y install nginx mysql-server redis-server supervisor \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-redis php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-intl php8.4-bcmath php8.4-gd
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
```

SSH: parola girişini kapat (`PasswordAuthentication no`), yalnız anahtarla giriş. fail2ban varsayılan `sshd` kuralıyla açık kalsın.

## 2. Veritabanı

```sql
CREATE DATABASE bagbot CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
CREATE USER 'bagbot'@'localhost' IDENTIFIED BY '<güçlü-parola>';
GRANT ALL ON bagbot.* TO 'bagbot'@'localhost';
```

## 3. Klasör düzeni

```
/var/www/erenbag-marketing/
  ortak/.env            elle oluşturulur, depoda yok
  ortak/storage/        app/public, logs, framework/{cache,sessions,views}
  surumler/2026...      her yayın ayrı klasör (son 5 tutulur)
  guncel -> surumler/…  Nginx buraya bakar
```

```bash
sudo mkdir -p /var/www/erenbag-marketing/{ortak/storage,surumler}
sudo chown -R deploy:www-data /var/www/erenbag-marketing
cd /var/www/erenbag-marketing/ortak
mkdir -p storage/{app/public,logs,framework/{cache,sessions,views}}
chmod -R 775 storage
```

`ortak/.env` (örnek, değerleri doldur):

```
APP_NAME="Erenbağ Marketing"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erenbag-marketing.com
APP_KEY=            # php artisan key:generate --show ile üret
DB_CONNECTION=mysql
DB_DATABASE=bagbot
DB_USERNAME=bagbot
DB_PASSWORD=...
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
ADMIN_YOLU=<tahmin-edilmesi-zor-bir-yol>
GOOGLE_SURUCU=google
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://erenbag-marketing.com/panel/google/donus
YAPAY_ZEKA_SURUCU=claude
ANTHROPIC_API_KEY=...
MAIL_MAILER=ses
MAIL_FROM_ADDRESS=bildirim@erenbag-marketing.com
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=eu-central-1
```

`chmod 640 ortak/.env`. İlk yayından sonra bir kez: `php guncel/artisan db:seed --class=YasalMetinSeeder --force` ve `php guncel/artisan admin:yap <e-posta>`. **DemoSeeder canlıda çalışmaz.**

## 4. Nginx + HTTPS

```nginx
server {
    listen 80;
    server_name erenbag-marketing.com www.erenbag-marketing.com;
    root /var/www/erenbag-marketing/guncel/public;
    index index.php;
    client_max_body_size 25M;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }
    location ~ /\.(?!well-known) { deny all; }
    location ~* \.(css|js|woff2|svg|webp|png|jpg|ico)$ { expires 30d; access_log off; }
}
```

`$realpath_root` önemli: sembolik link değişince PHP yeni sürümü görür. Ardından:

```bash
sudo apt -y install certbot python3-certbot-nginx
sudo certbot --nginx -d erenbag-marketing.com -d www.erenbag-marketing.com
```

## 5. Kuyruk ve zamanlayıcı

`/etc/supervisor/conf.d/bagbot.conf`:

```ini
[program:bagbot-kuyruk]
command=php /var/www/erenbag-marketing/guncel/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
user=deploy
numprocs=2
process_name=%(program_name)s_%(process_num)02d
autostart=true
autorestart=true
stopwaitsecs=3600
stdout_logfile=/var/www/erenbag-marketing/ortak/storage/logs/kuyruk.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
crontab -e   # deploy kullanıcısı
* * * * * cd /var/www/erenbag-marketing/guncel && php artisan schedule:run >> /dev/null 2>&1
```

Yayın iş akışının PHP-FPM'i yeniden yükleyebilmesi için `sudo visudo -f /etc/sudoers.d/deploy`:

```
deploy ALL=NOPASSWD: /usr/bin/systemctl reload php8.4-fpm
```

## 6. GitHub'dan otomatik yayın

1. Sunucuda `deploy` için yalnız yayına özel anahtar üret: `ssh-keygen -t ed25519 -f ~/gh-deploy -N ""`, açık anahtarı `~/.ssh/authorized_keys`'e ekle.
2. GitHub → depo → _Settings → Environments_ → `canli` ortamını oluştur (isteğe bağlı: onay gereksin).
3. _Settings → Secrets and variables → Actions_: `SUNUCU_HOST`, `SUNUCU_KULLANICI` (deploy), `SUNUCU_SSH_ANAHTARI` (gh-deploy özel anahtarı), `SUNUCU_SSH_PORT`, `UYGULAMA_URL`.
4. `main`'e push → `testler` geçer → `yayina-al` paketi yükler, migrate eder, `guncel` linkini değiştirir, `/up` sağlık kontrolü başarısızsa önceki sürüme döner.

## 7. E-posta (Amazon SES)

1. SES'te `erenbag-marketing.com` alan adını doğrula, _production access_ iste.
2. DNS kayıtları:
    - **SPF**: `v=spf1 include:amazonses.com ~all`
    - **DKIM**: SES'in verdiği 3 CNAME kaydı
    - **DMARC**: `_dmarc` TXT `v=DMARC1; p=quarantine; rua=mailto:dmarc@erenbag-marketing.com`
    - Özel MAIL FROM alt alanı (ör. `bounce.erenbag-marketing.com`) için MX + SPF.
3. IAM'de yalnız `ses:SendRawEmail` yetkili kullanıcı oluştur, anahtarını `.env`'e yaz.

## 8. Google Business Profile API

1. Google Cloud'da proje aç, **OAuth izin ekranı**nı (External) doldur: uygulama adı Bağbot, gizlilik politikası `https://erenbag-marketing.com/yasal/gizlilik`, hizmet koşulları `/yasal/kullanim`.
2. _Business Profile APIs_ erişim başvurusunu yap (Google'ın başvuru formu; onay birkaç gün–birkaç hafta sürebilir). Onaydan sonra şu API'leri etkinleştir: My Business Account Management, My Business Business Information, Business Profile Performance, ve yorum/gönderi için Google My Business API (v4).
3. OAuth istemcisi (Web): yönlendirme adresi `https://erenbag-marketing.com/panel/google/donus`.
4. Kapsam: `https://www.googleapis.com/auth/business.manage`. Hassas kapsam olduğu için uygulama doğrulaması istenir; doğrulama bitene kadar en fazla 100 test kullanıcısı eklenebilir.

## 9. Yedekleme

- Günlük `mysqldump --single-transaction bagbot | gzip` + `ortak/storage/app` arşivi, şifrelenmiş olarak **başka bir sağlayıcıya** (ör. Backblaze B2 / Hetzner Storage Box) gönderilir. 30 gün saklanır.
- Ayda bir geri yükleme denemesi yapılır.
- `ortak/.env` ayrıca parola yöneticisinde saklanır.

## 10. KVKK notları

- Aydınlatma metni, gizlilik, çerez, hizmet sözleşmesi ve **veri işleme sözleşmesi** (işletmeler adına işlenen yorum verisi için Bağbot veri işleyendir) `/yasal/*` altında sürümlü yayınlanır; yeni sürüm yönetim panelinden çıkarılır.
- Teklif formu ve kayıtta onaylar `onay_kayitlari` tablosuna IP, tarayıcı ve belge sürümüyle yazılır.
- Sunucu Türkiye'de olduğu için yurt dışına aktarım yalnız Google, Anthropic ve AWS SES ile sınırlıdır; bunlar aydınlatma metninde açıkça yazılmalı ve gerekirse açık rıza alınmalıdır. Metinleri yayından önce bir hukukçuya kontrol ettir; VERBİS kaydı yükümlülüğünü değerlendir.
- Erişim anahtarları (Google token) şifreli saklanır; hesap silinince Google bağlantısı da silinir.

## Yayın sonrası kontrol listesi

- [ ] `https://erenbag-marketing.com/up` 200
- [ ] `APP_DEBUG=false`, hata sayfası marka sayfası
- [ ] `/{ADMIN_YOLU}` açılıyor, `/yonetim` (eski varsayılan) 404
- [ ] Test e-postası SPF/DKIM "pass"
- [ ] Bir işletme açıldı, sahibine davet geldi, Google bağlandı, yorumlar çekildi
- [ ] `php artisan schedule:list` görevleri gösteriyor, supervisor kuyrukları çalışıyor
- [ ] Gece yedeği oluştu ve başka sağlayıcıda görünüyor
