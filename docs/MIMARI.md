# Mimari

## Klasörler

```
app/
  Moduller/        İş kuralları burada. Her modül kendi modelini, akışını, HTTP ve komutlarını taşır.
    Site/          Ayarlar (Ayar), SEO, robots/sitemap, güvenlik başlıkları
    Yasal/         KVKK, gizlilik, çerez, hizmet sözleşmesi… sürümlü metinler + onay kayıtları
    Denetim/       Değişmez denetim kaydı (kim, neyi, ne zaman onayladı)
    Isletme/       İşletme kurulumu (müşteri + sahibine davet), panel ayarları
    Google/        Business Profile istemcisi (gerçek / sahte), OAuth bağlantısı
    Yorum/         Yorum senkronu, yanıt taslağı (Claude / şablon), onay akışı
    Icerik/        Gönderi ve fotoğraf: onay → planlama → yayın; panelde kısa video sayfası
    Rapor/         Günlük performans, dönem özeti, profil sağlığı, haftalık PDF
    Yonlendirme/   Kısa link /r/{kod}, QR ve NFC stand sayaçları
    Abonelik/      Paket, abonelik, tahsilat (havale), hatırlatmalar
    Teklif/        Vitrin teklif / ücretsiz analiz formu (UTM kaynağıyla)
    Bildirim/      Alıcı kuralları ve tüm e-posta bildirimleri
    Panel/         Müşteri paneli: işletme seçimi (IsletmeGerekli), özet
    Yonetim/       admin:yap, ekip:yap komutları
  Filament/        Yönetim paneli: modüllerin akışlarını çağırır, kural yazmaz
  Http/, Actions/  Başlangıç kiti (Fortify, ekip/davet, ayarlar)
resources/js/
  lib/shorts       Kısa video motoru (tuval + WebCodecs/MP4), panel ve stüdyo ortak
  pages/vitrin     Tanıtım sitesi
  pages/panel      Müşteri paneli
  components/      marka/, vitrin/, panel/ + başlangıç kiti bileşenleri
araclar/
  shorts-studyosu  Ajansın tek dosyalık video stüdyosu (npm run studyo:derle)
```

`tests/Unit/MimariTest.php` sınırları korur: modüller `App\Filament`'e bağımlı olamaz, modül controller'ları doğrudan `DB` sorgusu yazamaz, komutlar `Command`'dan türer.

## Kiracılık (tenancy)

Başlangıç kitindeki **Team = işletme**. `is_personal` ekipler işletme sayılmaz (`Team::isletme()` kapsamı).

| Rol                    | Panelde yapabildiği                                  |
| ---------------------- | ---------------------------------------------------- |
| İşletme sahibi (owner) | Her şey: yanıt/içerik onayı, ayarlar, çalışan daveti |
| Yönetici (admin)       | Sahiple aynı                                         |
| Çalışan (member)       | Görüntüler; onaylayamaz, içerik ekleyemez            |

`User::onaylayabilir(Team)` tek yetki kapısıdır. Ajans ekibi (`is_ekip`) ve tam yönetici (`is_admin`) her işletme adına onay verebilir; yalnız `is_admin` kullanıcıları yönetebilir.

Her panel isteği `IsletmeGerekli` ara katmanından geçer; kayıtlar `team_id` ile süzülür, başka işletmenin kaydı **404** döner (testlerle korunur). Müşteri panelden yeni işletme açamaz ve işletmesini silemez; işletmeyi ajans açar (`IsletmeKurulumu`), sahibine şifre belirleme bağlantılı davet gider. Kayıt yalnızca geçerli bir davetle yapılabilir.

## Yorum akışı

1. `bagbot:yorumlari-cek` (5 dk) → `YorumSenkronu`: yeni yorumları ekler, Google'da yanıtlanmışları işaretler.
2. Yanıtsız her yorum için `TaslakHazirla` işi: `YanitYazari` (Claude, yoksa şablon) işletmenin tonu, imzası ve notlarıyla taslak yazar.
3. Son 48 saatteki ≤ eşik (varsayılan 3★) yorum için işletmeye **bir kez** anlık e-posta.
4. İşletme panelde taslağı düzenler/onaylar → `YanitAkisi::onayla` → Google'a gönderilir, denetime yazılır. İsterse "ekibe bırak" der, ekibe e-posta gider.
5. `bagbot:taslak-hatirlat` (saatlik): 24 saati geçen onaysız taslaklar için hatırlatma.

Onaysız yayın yolu yoktur: Google'a yazan tek yer `YanitAkisi::onayla` ve `IcerikAkisi::yayinla`'dır; ikisi de onay/yetki kontrolü yapar.

## İçerik akışı

Sahip/yönetici eklerse doğrudan **planlandı**; ajans eklerse **onay bekliyor**. `bagbot:icerik-yayinla` (5 dk) zamanı gelen onaylı içeriği yayınlar (işletme başına en fazla 5). Reddedilen ya da onaylanmamış içerik yayınlanamaz.

## Zamanlanmış görevler (`routes/console.php`)

| Komut                   | Zaman                      |
| ----------------------- | -------------------------- |
| bagbot:yorumlari-cek    | 5 dakikada bir             |
| bagbot:icerik-yayinla   | 5 dakikada bir             |
| bagbot:taslak-hatirlat  | saatlik                    |
| bagbot:performans-cek   | 06:00                      |
| bagbot:gunluk-ozet      | 08:30                      |
| bagbot:haftalik-rapor   | Pazartesi 07:00 (PDF ekli) |
| bagbot:tahsilat-kontrol | 09:00                      |

## Sürücüler

| Değişken            | Değerler            | Not                                                                  |
| ------------------- | ------------------- | -------------------------------------------------------------------- |
| `GOOGLE_SURUCU`     | `sahte` / `google`  | Canlıda her zaman gerçek istemci kullanılır                          |
| `YAPAY_ZEKA_SURUCU` | `sablon` / `claude` | `claude` için `ANTHROPIC_API_KEY` gerekir; hata olursa şablona düşer |

## Ön yüz

Tasarım belirteçleri `resources/css/app.css` içinde (açık/koyu). Marka: gece `#16142E`, menekşe `#6C5CFF`, mercan `#FF7759`. Yazı: Space Grotesk (başlık), Inter. Tema seçimi `appearance` çerezinde; varsayılan sistem teması. Filament teması `resources/css/filament/admin/theme.css`, e-posta teması `resources/views/vendor/mail/html/themes/bagbot.css`.
