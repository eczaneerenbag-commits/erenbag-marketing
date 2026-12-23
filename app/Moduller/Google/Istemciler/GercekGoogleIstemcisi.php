<?php

namespace App\Moduller\Google\Istemciler;

use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Google\Veri\GoogleKonum;
use App\Moduller\Google\Veri\GoogleYorum;
use App\Moduller\Google\Veri\PerformansGunu;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Google Business Profile API sürücüsü.
 * - Hesaplar: My Business Account Management API v1
 * - Konumlar: My Business Business Information API v1
 * - Yorum, yanıt, gönderi, medya: Google My Business API v4
 * - Performans: Business Profile Performance API v1
 * Proje Google'dan "Basic API Access" onayı almadan kotası 0'dır; onay gelene kadar GOOGLE_SURUCU=sahte kullan.
 * Google profil başına dakikada 10 düzenleme sınırı koyar; yayın işleri kuyrukta sırayla yürür.
 */
class GercekGoogleIstemcisi implements GoogleIstemcisi
{
    private const V4 = 'https://mybusiness.googleapis.com/v4/';

    public function konumlar(GoogleBaglantisi $baglanti): array
    {
        $hesaplar = $this->istek($baglanti)
            ->get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts');
        $this->kontrol($hesaplar);

        $konumlar = [];
        foreach ($hesaplar->json('accounts', []) as $hesap) {
            $sayfa = null;
            do {
                $yanit = $this->istek($baglanti)->get(
                    "https://mybusinessbusinessinformation.googleapis.com/v1/{$hesap['name']}/locations",
                    array_filter(['readMask' => 'name,title,storefrontAddress,metadata', 'pageSize' => 100, 'pageToken' => $sayfa]),
                );
                $this->kontrol($yanit);
                foreach ($yanit->json('locations', []) as $k) {
                    $adres = $k['storefrontAddress'] ?? [];
                    $konumlar[] = new GoogleKonum(
                        hesapAdi: $hesap['name'],
                        konumAdi: $k['name'],
                        baslik: $k['title'] ?? $k['name'],
                        adres: trim(implode(', ', $adres['addressLines'] ?? []).' '.($adres['locality'] ?? '')) ?: null,
                        yorumLinki: $k['metadata']['newReviewUri'] ?? null,
                    );
                }
                $sayfa = $yanit->json('nextPageToken');
            } while ($sayfa);
        }

        return $konumlar;
    }

    public function yorumlar(GoogleBaglantisi $baglanti): array
    {
        $sonuc = [];
        $sayfa = null;
        $tur = 0;
        do {
            $yanit = $this->istek($baglanti)->get(self::V4.$baglanti->v4Konum().'/reviews', array_filter([
                'pageSize' => 50, 'orderBy' => 'updateTime desc', 'pageToken' => $sayfa,
            ]));
            $this->kontrol($yanit);
            foreach ($yanit->json('reviews', []) as $r) {
                $sonuc[] = new GoogleYorum(
                    adi: $r['name'],
                    yazarAdi: $r['reviewer']['displayName'] ?? null,
                    yazarFoto: $r['reviewer']['profilePhotoUrl'] ?? null,
                    puan: GoogleYorum::PUANLAR[$r['starRating'] ?? 'FIVE'] ?? 5,
                    metin: $r['comment'] ?? null,
                    tarih: CarbonImmutable::parse($r['createTime']),
                    yanitMetni: $r['reviewReply']['comment'] ?? null,
                    yanitTarihi: isset($r['reviewReply']['updateTime']) ? CarbonImmutable::parse($r['reviewReply']['updateTime']) : null,
                );
            }
            $sayfa = $yanit->json('nextPageToken');
        } while ($sayfa && ++$tur < 10); // ilk senkronda en fazla 500 yorum

        return $sonuc;
    }

    public function yanitla(GoogleBaglantisi $baglanti, string $yorumAdi, string $metin): void
    {
        $this->kontrol($this->istek($baglanti)->put(self::V4.$yorumAdi.'/reply', ['comment' => $metin]));
    }

    public function gonderiPaylas(GoogleBaglantisi $baglanti, Gonderi $gonderi): string
    {
        $govde = array_filter([
            'languageCode' => 'tr',
            'summary' => $gonderi->metin,
            'topicType' => match ($gonderi->tur->value) {
                'teklif' => 'OFFER',
                'etkinlik' => 'EVENT',
                default => 'STANDARD',
            },
            'callToAction' => $gonderi->eylem ? array_filter(['actionType' => $gonderi->eylem, 'url' => $gonderi->eylem === 'CALL' ? null : $gonderi->eylem_linki]) : null,
            'media' => $gonderi->gorsel_yolu ? [['mediaFormat' => 'PHOTO', 'sourceUrl' => Storage::disk('public')->url($gonderi->gorsel_yolu)]] : null,
            'event' => in_array($gonderi->tur->value, ['teklif', 'etkinlik'], true) ? [
                'title' => $gonderi->baslik ?: mb_substr($gonderi->metin, 0, 58),
                'schedule' => $this->takvim($gonderi->planlanan_at ?? now(), ($gonderi->planlanan_at ?? now())->addDays(7)),
            ] : null,
        ]);

        $yanit = $this->istek($baglanti)->post(self::V4.$baglanti->v4Konum().'/localPosts', $govde);
        $this->kontrol($yanit);

        return (string) $yanit->json('name');
    }

    public function fotografYukle(GoogleBaglantisi $baglanti, Fotograf $fotograf): string
    {
        $yanit = $this->istek($baglanti)->post(self::V4.$baglanti->v4Konum().'/media', [
            'mediaFormat' => 'PHOTO',
            'locationAssociation' => ['category' => $fotograf->kategori->googleKategorisi()],
            'sourceUrl' => Storage::disk('public')->url($fotograf->yol),
            'description' => $fotograf->aciklama,
        ]);
        $this->kontrol($yanit);

        return (string) $yanit->json('name');
    }

    public function performans(GoogleBaglantisi $baglanti, CarbonInterface $baslangic, CarbonInterface $bitis): array
    {
        $olcutler = [
            'BUSINESS_IMPRESSIONS_DESKTOP_SEARCH' => 'arama', 'BUSINESS_IMPRESSIONS_MOBILE_SEARCH' => 'arama',
            'BUSINESS_IMPRESSIONS_DESKTOP_MAPS' => 'harita', 'BUSINESS_IMPRESSIONS_MOBILE_MAPS' => 'harita',
            'WEBSITE_CLICKS' => 'web', 'CALL_CLICKS' => 'telefon', 'BUSINESS_DIRECTION_REQUESTS' => 'yol',
        ];

        $sorgu = collect(array_keys($olcutler))->map(fn ($o) => 'dailyMetrics='.$o)->implode('&')
            .'&dailyRange.start_date.year='.$baslangic->year.'&dailyRange.start_date.month='.$baslangic->month.'&dailyRange.start_date.day='.$baslangic->day
            .'&dailyRange.end_date.year='.$bitis->year.'&dailyRange.end_date.month='.$bitis->month.'&dailyRange.end_date.day='.$bitis->day;

        $yanit = $this->istek($baglanti)->get("https://businessprofileperformance.googleapis.com/v1/{$baglanti->konum_adi}:fetchMultiDailyMetricsTimeSeries?{$sorgu}");
        $this->kontrol($yanit);

        /** @var array<string, array<string, int>> $gunler tarih → alan → değer */
        $gunler = [];
        foreach ($yanit->json('multiDailyMetricTimeSeries', []) as $grup) {
            foreach ($grup['dailyMetricTimeSeries'] ?? [] as $seri) {
                $alan = $olcutler[$seri['dailyMetric']] ?? null;
                foreach ($seri['timeSeries']['datedValues'] ?? [] as $d) {
                    $tarih = sprintf('%04d-%02d-%02d', $d['date']['year'], $d['date']['month'], $d['date']['day']);
                    $gunler[$tarih][$alan] = ($gunler[$tarih][$alan] ?? 0) + (int) ($d['value'] ?? 0);
                }
            }
        }

        return array_values(collect($gunler)->map(fn (array $v, string $t) => new PerformansGunu(
            tarih: CarbonImmutable::parse($t),
            aramaGoruntulenme: $v['arama'] ?? 0,
            haritaGoruntulenme: $v['harita'] ?? 0,
            webTiklama: $v['web'] ?? 0,
            aramaTiklama: $v['telefon'] ?? 0,
            yolTarifi: $v['yol'] ?? 0,
        ))->all());
    }

    /** Erişim anahtarı süresi dolduysa yenileyip yetkili istek döner. */
    private function istek(GoogleBaglantisi $baglanti): PendingRequest
    {
        if (! $baglanti->tokenGecerli()) {
            $this->tokenYenile($baglanti);
        }

        return Http::withToken($baglanti->access_token)->acceptJson()->timeout(20)->retry(2, 500, throw: false);
    }

    private function tokenYenile(GoogleBaglantisi $baglanti): void
    {
        if (blank($baglanti->refresh_token)) {
            throw GoogleHatasi::yetki();
        }

        $yanit = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $baglanti->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if ($yanit->failed()) {
            $baglanti->hataKaydet('Erişim anahtarı yenilenemedi: '.$yanit->json('error_description', $yanit->status()), yetki: true);
            throw GoogleHatasi::yetki();
        }

        $baglanti->forceFill([
            'access_token' => $yanit->json('access_token'),
            'token_bitis_at' => now()->addSeconds((int) $yanit->json('expires_in', 3600)),
        ])->save();
    }

    private function kontrol(Response $yanit): void
    {
        if ($yanit->successful()) {
            return;
        }
        $mesaj = $yanit->json('error.message') ?? ('HTTP '.$yanit->status());
        if (in_array($yanit->status(), [401, 403], true)) {
            throw GoogleHatasi::yetki('Google erişimi reddetti: '.$mesaj);
        }
        if ($yanit->status() === 429) {
            throw new GoogleHatasi('Google istek sınırı aşıldı, biraz sonra tekrar denenecek.');
        }
        throw new GoogleHatasi('Google API hatası: '.$mesaj);
    }

    /** @return array<string, array<string, int>> */
    private function takvim(CarbonInterface $bas, CarbonInterface $bit): array
    {
        $t = fn (CarbonInterface $d) => ['year' => $d->year, 'month' => $d->month, 'day' => $d->day];

        return ['startDate' => $t($bas), 'endDate' => $t($bit)];
    }
}
