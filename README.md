# Erenbağ Marketing · Bağbot

Sandıklı ve Afyonkarahisar'daki yerel işletmelerin **Google İşletme Profili**ni yöneten hizmetin web sitesi, müşteri paneli ve ajans yönetim paneli.

- **Vitrin** (`/`): tanıtım, paketler, sektörler, SSS, teklif ve ücretsiz analiz formu, yasal metinler. Açık/koyu tema.
- **Müşteri paneli** (`/panel`): yorumlar ve Bağbot yanıt taslakları, içerik (gönderi/fotoğraf) onayı, raporlar (PDF), QR/NFC stand linkleri, ayarlar, abonelik.
- **Yönetim paneli** (`/{ADMIN_YOLU}`): ajans ekibi için Filament: işletmeler, onay kuyruğu, içerik, teklif talepleri, abonelik ve tahsilat, kullanıcılar, denetim kaydı, ayarlar.

Temel kural: **işletmenin onayı olmadan Google'a hiçbir şey yayınlanmaz.** Bildirimler yalnızca e-postayla gider.

## Teknoloji

| Katman     | Seçim                                                                        |
| ---------- | ---------------------------------------------------------------------------- |
| Sunucu     | PHP **8.4**, Laravel 13, MySQL 8 (yerelde SQLite), Redis (kuyruk + önbellek) |
| Yönetim    | Filament 5                                                                   |
| Ön yüz     | Inertia 3 + Vue 3.5 + TypeScript, Tailwind 4                                 |
| Giriş      | Fortify (2 adımlı doğrulama, geçiş anahtarı), yalnızca davetle kayıt         |
| Google     | Business Profile API'leri (OAuth `business.manage`)                          |
| Yapay zekâ | Anthropic Messages API (yanıt taslakları; anahtar yoksa şablon yazar)        |
| Test       | Pest 5, PHPStan seviye 7, Pint, vue-tsc                                      |

Mimari ayrıntılar: [docs/MIMARI.md](docs/MIMARI.md)

## Kısa video (Shorts) araçları

- **Müşteri paneli → Kısa video** (`/panel/kisa-video`): işletme kendi Google puanından, yorumlarından ve görüntülenme sayısından 9:16 markalı video üretip MP4 indirir. Şablonlar: Müşteri yorumu, Duyuru / kampanya, Rakamlarla biz.
- **Shorts stüdyosu** (ajans için, `araclar/shorts-studyosu/`): Bağbot'un kendi tanıtım videoları (Yorum alarmı, Önce / sonra, 3 ipucu, Rakamı tahmin et), sosyal medya planındaki 8 hazır senaryo, kendi videona kapak + Türkçe altyazı + son kart. Derleme: `npm run studyo:derle` → `araclar/shorts-studyosu/dist/shorts-studyosu.html` (tek dosya; tarayıcıda çift tıklayıp açılır).
- Her ikisi de aynı motoru kullanır: `resources/js/lib/shorts/` (`motor.ts` kareleri çizer, `disari.ts` WebCodecs ile MP4'e yazar). Video sunucuya gönderilmez. Güvenli alan Meta'nın 2026 kuralına göredir: üstten %14, alttan %35, yanlardan %6 boş.
- Teklif formu reklam linklerindeki `utm_*` parametrelerini kaydeder; yönetim panelinde **Teklif talepleri → Kaynak** sütununda görünür.

## Yerelde çalıştırma (Windows + Herd)

Ayrıntılı adımlar: [docs/KURULUM.md](docs/KURULUM.md). Kısaca (PowerShell, komutları **tek tek** çalıştır, `&&` kullanma):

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

Herd siteyi `http://erenbag-marketing.test` adresinde açar. Geliştirirken `npm run dev`.

Demo girişleri (yalnız yerel, `DemoSeeder`):

| Rol            | E-posta             | Şifre  | Nereye     |
| -------------- | ------------------- | ------ | ---------- |
| İşletme sahibi | sahip@ornek.test    | parola | `/panel`   |
| Tam yönetici   | yonetici@ornek.test | parola | `/yonetim` |
| Ajans ekibi    | ekip@ornek.test     | parola | `/yonetim` |

Yerelde `GOOGLE_SURUCU=sahte` ve `YAPAY_ZEKA_SURUCU=sablon` kalır: Google'a ve Anthropic'e hiçbir istek gitmez, örnek yorumlarla çalışılır. `bagbot:ornek-yorum {isletme-id} {puan}` ile yeni bir sahte yorum düşürülebilir.

## Testler ve kontroller

```powershell
php artisan test
vendor/bin/phpstan analyse
vendor/bin/pint --test
npm run check
npm run types:check
```

GitHub Actions her push'ta aynılarını çalıştırır (`.github/workflows/tests.yml`). `main` dalında testler geçerse `yayina-al` iş akışı sunucuya yayınlar.

## Yayına alma

Sunucu kurulumu, Google API başvurusu, e-posta (SPF/DKIM/DMARC), yedekleme ve KVKK notları: [docs/YAYINA-ALMA.md](docs/YAYINA-ALMA.md)

## Güvenlik kuralları

- `.env` ve hiçbir anahtar depoya girmez. GitHub Desktop'ta değişiklik listesinde `.env` görünüyorsa **commit etme**.
- Google client ID/secret ve Anthropic anahtarı makineler arasında elle, güvenli yoldan taşınır (WhatsApp vb. ile gönderme).
- Yönetim yolu `.env`'deki `ADMIN_YOLU` ile belirlenir. Vitrinde hiçbir yerden link verilmez, robots/sitemap'te geçmez.
- Google şifresi hiçbir zaman istenmez. Bağlantı OAuth ile kurulur, erişim anahtarları veritabanında şifreli saklanır.
- Kart bilgisi sunucumuza hiç gelmez ve saklanmaz (ödeme havale/EFT ya da sanal POS'un kendi sayfasında).
- VS Code'u yönetici olarak çalıştırma.
