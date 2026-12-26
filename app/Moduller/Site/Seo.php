<?php

namespace App\Moduller\Site;

use App\Moduller\Site\Models\Ayar;
use App\Moduller\Yasal\Models\YasalMetin;
use Illuminate\Http\Request;

/**
 * Sunucu tarafı SEO etiketleri (başlık, açıklama, canonical, Open Graph, JSON-LD).
 * Sayfa Vue ile çizilse de arama motorları ve paylaşım önizlemeleri bu etiketleri ilk yanıtta görür.
 */
class Seo
{
    /** Vitrin sayfaları: rota adı → [başlık, açıklama] */
    public const SAYFALAR = [
        'home' => ['Google İşletme Profili Yönetimi · Afyon', 'Afyonkarahisar ve Sandıklı’daki işletmeler için Google yorum yönetimi, kötü yorum uyarısı, yanıt taslağı, fotoğraf ve haftalık rapor.'],
        'vitrin.bagbot' => ['Google Yorum Yönetimi ve Yanıt Asistanı', 'Bağbot Google yorumlarını 7/24 izler, kötü yorumda anında e-posta gönderir ve yanıt taslağı hazırlar. Onayın olmadan hiçbir şey yayınlanmaz.'],
        'vitrin.paketler' => ['Google Profil Yönetimi Paketleri', 'Başlangıç, Profesyonel ve İşletme + Site paketleri. İşletmene özel teklif al; yıllık peşin ödemede QR + NFC stant seti hediye.'],
        'vitrin.sektorler' => ['Otel, Kafe, Usta ve Emlak İçin Google Profili', 'Termal otel, restoran ve kafe, kuaför ve klinik, müteahhit ve emlak işletmeleri için Google İşletme Profili yönetimi.'],
        'vitrin.sss' => ['Sık Sorulan Sorular', 'Bağbot nasıl çalışır, profilime nasıl erişiyorsunuz, Google kuralları, sözleşme ve ödeme hakkında sorular ve cevaplar.'],
        'vitrin.teklif' => ['Teklif Al: Google Profil ve Yorum Yönetimi', 'İşletmene özel teklif ve ücretsiz Google profil analizi için formu doldur, 1 iş günü içinde dönelim.'],
        'vitrin.analiz' => ['Ücretsiz Google İşletme Profili Analizi', 'Google İşletme Profilini ücretsiz inceleyelim: puan, yorum, fotoğraf, eksik bilgiler ve rakipler. 1 iş gününde e-postanda.'],
    ];

    /** @return array{baslik: string, aciklama: string, gorsel: string, canonical: string, tur: string, noindex: bool, jsonld: list<array<string, mixed>>} */
    public static function icin(Request $request): array
    {
        $ad = (string) Ayar::al('firma.unvan', config('app.name')) ?: 'Erenbağ Marketing';
        $rota = $request->route()?->getName();
        [$baslik, $aciklama] = self::SAYFALAR[$rota] ?? [null, self::SAYFALAR['home'][1]];

        $seo = [
            'baslik' => $baslik ? "{$baslik} | {$ad}" : $ad,
            'aciklama' => $aciklama,
            'gorsel' => url('/images/og-varsayilan.jpg'),
            'canonical' => $request->url(),
            'tur' => 'website',
            'noindex' => ! isset(self::SAYFALAR[$rota]) && $rota !== 'vitrin.yasal',
            'jsonld' => [],
        ];

        if ($rota === 'home') {
            $seo['jsonld'][] = array_filter([
                '@context' => 'https://schema.org', '@type' => 'ProfessionalService',
                'name' => $ad, 'url' => url('/'), 'logo' => url('/images/logo.svg'),
                'telephone' => Ayar::al('firma.telefon') ?: null, 'email' => Ayar::al('firma.eposta') ?: null,
                'areaServed' => 'Afyonkarahisar',
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => Ayar::al('firma.adres'), 'addressLocality' => Ayar::al('firma.ilce'), 'addressRegion' => Ayar::al('firma.il'), 'addressCountry' => 'TR'],
            ]);
        }

        if ($rota === 'vitrin.yasal') {
            $seo['baslik'] = (YasalMetin::SAYFALAR[$request->route('slug')] ?? 'Yasal bilgiler')." | {$ad}";
        }

        return $seo;
    }
}
