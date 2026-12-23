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
        'home' => ['Google’da büyü, Bağbot gece gündüz baksın', 'Google İşletme Profili yönetimi: yorum takibi, kötü yorum uyarısı, yanıt taslakları, fotoğraf ve gönderi paylaşımı, haftalık rapor. Sandıklı’dan yerel ekip.'],
        'vitrin.bagbot' => ['Bağbot: Google profil asistanı', 'Bağbot Google İşletme Profilini 7/24 izler, yorumlara yanıt taslağı hazırlar, kötü yorumda anında e-posta gönderir. Onayın olmadan hiçbir şey yayınlanmaz.'],
        'vitrin.paketler' => ['Paketler', 'Başlangıç, Profesyonel ve İşletme + Site paketleri. İşletmene özel teklif al; yıllık peşin ödemede Google + Instagram stant seti hediye.'],
        'vitrin.sektorler' => ['Sektörler', 'Kaplıca ve otel, restoran ve kafe, kuaför ve klinik, müteahhit ve emlak işletmeleri için Google profil yönetimi.'],
        'vitrin.sss' => ['Sıkça sorulan sorular', 'Bağbot nasıl çalışır, profilime nasıl erişiyorsunuz, Google kuralları, sözleşme ve ödeme hakkında sorular.'],
        'vitrin.teklif' => ['Teklif al', 'İşletmene özel teklif ve ücretsiz Google profil analizi için formu doldur, 1 iş günü içinde dönelim.'],
        'vitrin.analiz' => ['Ücretsiz profil analizi', 'Google İşletme Profilini ücretsiz inceleyelim: puan, yorum, fotoğraf, bilgi eksikleri ve rakipler.'],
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
