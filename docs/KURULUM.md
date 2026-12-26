# Yerel geliştirme kurulumu (Windows)

Önerilen düzen: **VS Code + Laravel Herd + Claude Code + GitHub Desktop**.

## 1. Programlar

1. **Laravel Herd** (herd.laravel.com): PHP 8.4, Composer ve Nginx'i birlikte kurar. Herd ayarlarından PHP sürümünü **8.4** seç.
2. **Node.js 22 LTS** (nodejs.org).
3. **Git** ve **GitHub Desktop**.
4. **VS Code** eklentileri: Laravel (resmi), Vue - Official, PHP Intelephense, Tailwind CSS IntelliSense, Pest.

VS Code'u **yönetici olarak çalıştırma**; Herd ve npm normal kullanıcıyla çalışır.

## 2. Projeyi al

GitHub Desktop → _Clone repository_ → `erenbag-marketing`. Konum olarak Herd'in park klasörünü seç (varsayılan `C:\Users\<sen>\Herd`). Herd klasör adını alan adı yapar: `http://erenbag-marketing.test`.

## 3. İlk kurulum

PowerShell'i proje klasöründe aç ve komutları **tek tek** çalıştır (PowerShell 5'te `&&` çalışmaz):

```powershell
composer install
copy .env.example .env
php artisan key:generate
New-Item database\database.sqlite -ItemType File
php artisan migrate
php artisan db:seed --class=DemoSeeder
npm install
npm run build
```

`.env` içinde `APP_URL=http://erenbag-marketing.test` yap. Geri kalan varsayılanlar yerel için uygundur:

```
GOOGLE_SURUCU=sahte
YAPAY_ZEKA_SURUCU=sablon
QUEUE_CONNECTION=sync
MAIL_MAILER=log
ADMIN_YOLU=yonetim
```

E-postalar `storage/logs/laravel.log` dosyasına yazılır. Görsel önizleme için Herd Pro'nun Mail özelliğini ya da Mailpit'i kullanabilirsin.

## 4. Günlük çalışma

```powershell
npm run dev
```

Zamanlanmış görevleri yerelde denemek için: `php artisan schedule:work` (ayrı pencerede). Tek bir komut: `php artisan bagbot:yorumlari-cek`.

Sahte yeni yorum: `php artisan bagbot:ornek-yorum 2 1` (2 numaralı işletmeye 1 yıldızlı yorum). Ardından `php artisan bagbot:yorumlari-cek` ile taslak hazırlanır ve uyarı e-postası log'a düşer.

## 5. Gerçek Google ve Claude ile yerel deneme

Yalnızca gerektiğinde, kendi test hesabınla:

```
GOOGLE_SURUCU=google
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://erenbag-marketing.test/panel/google/donus
YAPAY_ZEKA_SURUCU=claude
ANTHROPIC_API_KEY=...
```

Bu değerleri bir makineden diğerine elle ve güvenli yoldan (parola yöneticisi gibi) taşı; WhatsApp ya da e-postayla gönderme. `.env` hiçbir zaman commit edilmez.

## 6. Commit öncesi

```powershell
vendor/bin/pint
npm run check:fix
php artisan test
```

GitHub Desktop'ta değişiklik listesinde `.env`, `database.sqlite` ya da `vendor/` görünmemeli. Görünüyorsa commit etme, `.gitignore`'u kontrol et.

## Sık karşılaşılan sorunlar

| Belirti                          | Çözüm                                             |
| -------------------------------- | ------------------------------------------------- |
| `Vite manifest not found`        | `npm run build` (ya da `npm run dev` açık olmalı) |
| `could not find driver (sqlite)` | Herd → PHP → uzantılarda `pdo_sqlite` açık olmalı |
| Composer "requires php ^8.4"     | Herd'de PHP 8.4'ü seç, terminali yeniden aç       |
| Sayfa eski görünüyor             | `php artisan optimize:clear`                      |
| Bellek hatası (PHPStan)          | `vendor/bin/phpstan analyse --memory-limit=1G`    |
