<?php

namespace Database\Seeders;

use App\Moduller\Yasal\Models\YasalMetin;
use Illuminate\Database\Seeder;

/**
 * Yasal metin TASLAKLARI (sürüm 0). Yönetim panelinden düzenlenip "Yeni sürüm yayınla" ile sürüm 1 olur.
 * {unvan}, {adres} gibi yer tutucular Ayarlar'daki firma bilgileriyle doldurulur.
 * Bu metinler hukuki görüş değildir; yayından önce avukat / KVKK danışmanı tarafından gözden geçirilmelidir.
 */
class YasalMetinSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->metinler() as $slug => $icerik) {
            if (YasalMetin::where('slug', $slug)->exists()) {
                continue; // panelden yayınlanmış metinlerin üzerine yazma
            }
            YasalMetin::create([
                'slug' => $slug,
                'baslik' => YasalMetin::SAYFALAR[$slug],
                'surum' => 0,
                'icerik' => trim($icerik),
                'yururluk_tarihi' => today(),
            ]);
        }
    }

    private function firma(): string
    {
        return <<<'HTML'
<h2>Veri sorumlusu</h2>
<p><strong>Unvan:</strong> {unvan}<br>
<strong>Adres:</strong> {adres}<br>
<strong>Telefon:</strong> {telefon} · <strong>E-posta:</strong> {eposta}<br>
<strong>MERSİS No:</strong> {mersis} · <strong>Vergi Dairesi / No:</strong> {vergi_dairesi} / {vkn}</p>
HTML;
    }

    /** @return array<string, string> */
    private function metinler(): array
    {
        $firma = $this->firma();

        return [
            'kvkk' => $firma.<<<'HTML'
<h2>Hangi verileri işliyoruz?</h2>
<ul>
<li><strong>Teklif ve analiz formu:</strong> ad soyad, işletme adı, telefon, e-posta, sektör, ilçe, Google profil bağlantısı ve mesajınız.</li>
<li><strong>Müşteri paneli:</strong> hesap bilgileri (ad, e-posta, telefon), giriş kayıtları, onay ve düzenleme işlemleri.</li>
<li><strong>Google İşletme Profili:</strong> işletmenizin profilindeki yorumlar (yorum yapanın Google'da görünen adı ve yorumu), yanıtlar, gönderiler, fotoğraflar ve performans istatistikleri.</li>
<li><strong>Stand bağlantıları:</strong> yalnızca tarama sayısı, kanal (QR / NFC) ve cihaz türü. IP adresi ve kişiyi tanıtan bilgi tutulmaz.</li>
</ul>
<h2>Amaçlar ve hukuki sebepler</h2>
<p>Verileriniz; teklif hazırlamak ve sizinle iletişim kurmak (KVKK m.5/2-c, sözleşmenin kurulması), hizmet sözleşmesini yürütmek (m.5/2-c), yasal saklama yükümlülüklerini yerine getirmek (m.5/2-ç) ve hizmet güvenliğini sağlamak (m.5/2-f, meşru menfaat) amaçlarıyla işlenir.</p>
<h2>Aktarım</h2>
<p>Hizmetin sunulması için veriler; Google (İşletme Profili API), e-posta gönderim hizmeti, yapay zekâ yanıt taslağı hizmeti ve barındırma sağlayıcısı ile paylaşılabilir. Yurt dışında bulunan hizmet sağlayıcılara aktarım KVKK m.9 kapsamında standart sözleşme ile yapılır ve Kurula bildirilir.</p>
<h2>Saklama süresi</h2>
<p>Teklif talepleri 2 yıl, müşteri ve sözleşme kayıtları sözleşme bitiminden itibaren 10 yıl, denetim kayıtları 2 yıl saklanır; süre sonunda silinir veya anonimleştirilir.</p>
<h2>Haklarınız</h2>
<p>KVKK m.11 kapsamındaki haklarınız için {eposta} adresine yazabilirsiniz. Başvurular en geç 30 gün içinde ücretsiz yanıtlanır.</p>
HTML,
            'gizlilik' => <<<'HTML'
<p>{unvan} olarak gizliliğinize önem veriyoruz. Bu sayfa, {site} adresindeki site ve müşteri paneli için geçerlidir.</p>
<h2>Google hesabınıza erişim</h2>
<p>Bağbot, işletme profilinize yalnızca sizin verdiğiniz Google izniyle (OAuth) erişir. Google şifrenizi hiçbir zaman istemeyiz ve görmeyiz. Erişim anahtarları şifreli saklanır. İzni istediğiniz an Google hesabınızın güvenlik ayarlarından veya panelimizdeki "Bağlantıyı kes" düğmesiyle kaldırabilirsiniz.</p>
<h2>Onaysız yayın yok</h2>
<p>Yorum yanıtları, gönderiler ve fotoğraflar sizin veya yetkilendirdiğiniz ekip üyesinin onayı olmadan Google'da yayınlanmaz. Her onay denetim kaydına yazılır.</p>
<h2>Güvenlik</h2>
<p>Bağlantılar HTTPS ile şifrelenir, yönetim erişimi iki adımlı doğrulamayla korunur, veriler düzenli yedeklenir.</p>
<p>Ayrıntılar için <a href="/yasal/kvkk">KVKK Aydınlatma Metni</a>'ne bakabilirsiniz.</p>
HTML,
            'cerez' => <<<'HTML'
<p>Sitemizde yalnızca çalışması için zorunlu çerezler kullanılır:</p>
<table><thead><tr><th>Çerez</th><th>Amaç</th><th>Süre</th></tr></thead><tbody>
<tr><td>Oturum çerezi</td><td>Giriş yapmanızı ve formların güvenliğini sağlar</td><td>Oturum / 2 saat</td></tr>
<tr><td>XSRF-TOKEN</td><td>Form sahteciliğine karşı koruma</td><td>2 saat</td></tr>
<tr><td>appearance</td><td>Açık / koyu tema tercihiniz</td><td>1 yıl</td></tr>
</tbody></table>
<p>Reklam veya takip çerezi kullanılmaz. Bir analiz aracı eklenirse bu sayfa güncellenir ve onayınız istenir.</p>
HTML,
            'hizmet-sozlesmesi' => $firma.<<<'HTML'
<h2>1. Konu</h2>
<p>Bu sözleşme, {unvan} ("Ajans") tarafından müşteriye ("İşletme") sunulan Google İşletme Profili yönetimi, Bağbot yazılımı ve seçilen pakette yer alan hizmetlerin koşullarını düzenler.</p>
<h2>2. Hizmetin kapsamı</h2>
<ul>
<li>Yorum takibi, kötü yorum uyarısı ve yanıt taslakları,</li>
<li>Paket kapsamında fotoğraf ve gönderi paylaşımı,</li>
<li>Günlük özet ve haftalık rapor e-postaları,</li>
<li>Pakete göre web sitesi, randevu düzeni ve yerinde çekim.</li>
</ul>
<h2>3. Onay ilkesi</h2>
<p>Ajans, İşletme adına hiçbir yanıtı, gönderiyi veya fotoğrafı İşletmenin ya da İşletmenin yetkilendirdiği kişinin onayı olmadan yayınlamaz.</p>
<h2>4. Google kuralları</h2>
<p>Taraflar sahte yorum, teşvikli (hediye/indirim karşılığı) yorum ve seçici yorum isteme yapmayacağını kabul eder. Ajans, Google'ın profil üzerinde aldığı kararlardan sorumlu değildir; sonuçlar garanti edilmez.</p>
<h2>5. Ücret ve ödeme</h2>
<p>Ücret, İşletmeye özel teklifte belirtilir. Fatura kesildikten sonra ödeme süresi panelde yazan vade kadardır. Yıllık peşin ödemede teklifte belirtilen stant seti hediye edilir.</p>
<h2>6. Süre ve fesih</h2>
<p>Sözleşme seçilen dönem (aylık / yıllık) boyunca geçerlidir ve dönem sonunda aynı koşullarla yenilenir. Taraflar dönem bitiminden 15 gün önce yazılı bildirimle feshedebilir. Fesihte Ajansın Google profil erişimi kaldırılır; profil İşletmenin hesabında kalır.</p>
<h2>7. Kişisel veriler</h2>
<p>Ajans, İşletme adına veri işleyen sıfatıyla hareket eder; ayrıntılar <a href="/yasal/veri-isleme">Veri İşleme Sözleşmesi</a>'ndedir.</p>
HTML,
            'veri-isleme' => <<<'HTML'
<p>Bu ek, hizmet sözleşmesinin ayrılmaz parçasıdır. İşletme veri sorumlusu, {unvan} veri işleyendir.</p>
<h2>İşlenen veriler</h2>
<p>Google İşletme Profilindeki yorumlar ve yorum yapanların Google'da görünen adları, işletme çalışanlarının panel hesap bilgileri.</p>
<h2>Veri işleyenin yükümlülükleri</h2>
<ul>
<li>Verileri yalnız işletmenin talimatı ve hizmetin gerektirdiği ölçüde işlemek,</li>
<li>Uygun teknik ve idari tedbirleri almak (şifreleme, yetkilendirme, denetim kaydı, yedekleme),</li>
<li>Veri ihlalini öğrendiğinde gecikmeksizin işletmeye bildirmek,</li>
<li>Sözleşme bitiminde verileri 30 gün içinde silmek veya işletmeye teslim etmek.</li>
</ul>
<h2>Alt işleyenler</h2>
<p>Barındırma sağlayıcısı, e-posta gönderim hizmeti ve yapay zekâ yanıt taslağı hizmeti. Yurt dışındaki alt işleyenlere aktarım KVKK m.9 uyarınca standart sözleşmeyle yapılır.</p>
HTML,
            'kullanim' => <<<'HTML'
<p>{site} sitesini ve müşteri panelini kullanan herkes bu koşulları kabul etmiş sayılır.</p>
<ul>
<li>Panel hesabınızın güvenliğinden siz sorumlusunuz; şifrenizi paylaşmayın, iki adımlı doğrulamayı açmanızı öneririz.</li>
<li>Panel üzerinden yalnızca yetkili olduğunuz işletme adına işlem yapabilirsiniz.</li>
<li>Siteyi kötüye kullanma, otomatik isteklerle yükleme veya güvenliği aşma girişimleri yasaktır.</li>
<li>Erenbağ Marketing, Google ile bağlantılı ya da Google tarafından onaylanmış değildir. Google, Google İşletme Profili ve Google Haritalar Google LLC'nin markalarıdır.</li>
</ul>
HTML,
        ];
    }
}
