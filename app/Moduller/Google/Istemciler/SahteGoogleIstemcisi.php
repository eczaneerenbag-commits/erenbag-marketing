<?php

namespace App\Moduller\Google\Istemciler;

use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Google\Veri\GoogleKonum;
use App\Moduller\Google\Veri\GoogleYorum;
use App\Moduller\Google\Veri\PerformansGunu;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Örnek verili Google sürücüsü: API onayı gelene kadar geliştirme ve demo için.
 * Yorumlar işletmeye göre sabittir; yanıtlar ve "örnek yorum ekle" ile gelen yorumlar önbellekte tutulur.
 * Canlı ortamda kullanılmaz (AppServiceProvider).
 */
class SahteGoogleIstemcisi implements GoogleIstemcisi
{
    private const ORNEKLER = [
        [5, 'Ayşe K.', 'Çok ilgili bir ekip, her sorumuza sabırla cevap verdiler. Kesinlikle tavsiye ederim.'],
        [5, 'Mehmet T.', 'Temiz, düzenli ve hızlı. Fiyatlar da gayet makul.'],
        [4, 'Zeynep A.', 'Genel olarak memnun kaldık, sadece hafta sonu biraz kalabalıktı.'],
        [2, 'Hasan Y.', 'Bekleme süresi çok uzundu, telefonla ulaşmak da zor oldu.'],
        [5, 'Elif D.', 'Sandıklı’da bu kalitede hizmet bulmak güzel. Teşekkürler!'],
        [3, 'Murat Ç.', 'Fena değil ama daha iyi olabilir. Otopark sorunu var.'],
        [5, 'Fatma Ö.', null],
        [1, 'Ali R.', 'Söylenen saatte hazır değildi, kimse de haber vermedi.'],
        [4, 'Seda B.', 'Güler yüzlü personel, temiz ortam. Tekrar geleceğiz.'],
        [5, 'Burak E.', 'Her şey için teşekkürler, çok memnun kaldık.'],
    ];

    public function konumlar(GoogleBaglantisi $baglanti): array
    {
        $ad = $baglanti->team->name;

        return [
            new GoogleKonum('accounts/100'.$baglanti->team_id, 'locations/200'.$baglanti->team_id, $ad, 'Sandıklı / Afyonkarahisar', 'https://g.page/r/ornek-'.$baglanti->team_id.'/review'),
            new GoogleKonum('accounts/100'.$baglanti->team_id, 'locations/300'.$baglanti->team_id, $ad.' (2. şube)', 'Afyonkarahisar Merkez'),
        ];
    }

    public function yorumlar(GoogleBaglantisi $baglanti): array
    {
        $yanitlar = Cache::get($this->anahtar($baglanti, 'yanitlar'), []);
        /** @var list<array<string, mixed>> $ekler */
        $ekler = (array) Cache::get($this->anahtar($baglanti, 'ekler'), []);
        $simdi = CarbonImmutable::now();

        $liste = collect(self::ORNEKLER)->map(function (array $o, int $i) use ($baglanti, $simdi) {
            [$puan, $yazar, $metin] = $o;
            // Eski yorumların çoğu yanıtlanmış: yalnız son 4 yorum yanıtsız gelir
            $eski = $i >= 4;

            return [
                'adi' => $baglanti->v4Konum().'/reviews/ornek-'.($i + 1),
                'yazar' => $yazar, 'puan' => $puan, 'metin' => $metin,
                'tarih' => $simdi->subDays($i * 6 + 1)->subHours($i * 3),
                'yanit' => $eski ? 'Değerli yorumunuz için teşekkür ederiz, sizi yeniden ağırlamaktan mutluluk duyarız.' : null,
            ];
        })->toBase()->merge($ekler)->map(fn (array $y) => new GoogleYorum(
            adi: $y['adi'],
            yazarAdi: $y['yazar'],
            yazarFoto: null,
            puan: $y['puan'],
            metin: $y['metin'],
            tarih: CarbonImmutable::parse($y['tarih']),
            yanitMetni: $yanitlar[$y['adi']] ?? $y['yanit'],
            yanitTarihi: isset($yanitlar[$y['adi']]) || $y['yanit'] ? CarbonImmutable::parse($y['tarih'])->addDay() : null,
        ));

        return array_values($liste->sortByDesc(fn (GoogleYorum $y) => $y->tarih->timestamp)->all());
    }

    public function yanitla(GoogleBaglantisi $baglanti, string $yorumAdi, string $metin): void
    {
        $k = $this->anahtar($baglanti, 'yanitlar');
        Cache::forever($k, [...Cache::get($k, []), $yorumAdi => $metin]);
    }

    public function gonderiPaylas(GoogleBaglantisi $baglanti, Gonderi $gonderi): string
    {
        return $baglanti->v4Konum().'/localPosts/ornek-'.Str::lower(Str::random(10));
    }

    public function fotografYukle(GoogleBaglantisi $baglanti, Fotograf $fotograf): string
    {
        return $baglanti->v4Konum().'/media/ornek-'.Str::lower(Str::random(10));
    }

    public function performans(GoogleBaglantisi $baglanti, CarbonInterface $baslangic, CarbonInterface $bitis): array
    {
        $gunler = [];
        for ($g = CarbonImmutable::parse($baslangic)->startOfDay(); $g->lte($bitis); $g = $g->addDay()) {
            // İşletme ve güne göre sabit, hafta sonu biraz daha yüksek örnek değerler
            $t = crc32($baglanti->team_id.$g->toDateString()) % 100;
            $hs = $g->isWeekend() ? 1.4 : 1.0;
            $gunler[] = new PerformansGunu(
                tarih: $g,
                aramaGoruntulenme: (int) ((60 + $t) * $hs),
                haritaGoruntulenme: (int) ((35 + $t / 2) * $hs),
                webTiklama: (int) ((4 + $t % 7) * $hs),
                aramaTiklama: (int) ((2 + $t % 5) * $hs),
                yolTarifi: (int) ((3 + $t % 6) * $hs),
            );
        }

        return $gunler;
    }

    /** Demo / test: yeni yorum gelmiş gibi yap (bagbot:ornek-yorum komutu). */
    public function ornekYorumEkle(GoogleBaglantisi $baglanti, int $puan, string $yazar, ?string $metin): string
    {
        $adi = $baglanti->v4Konum().'/reviews/ek-'.Str::lower(Str::random(8));
        $k = $this->anahtar($baglanti, 'ekler');
        Cache::forever($k, [...Cache::get($k, []), [
            'adi' => $adi, 'yazar' => $yazar, 'puan' => $puan, 'metin' => $metin,
            'tarih' => now()->toIso8601String(), 'yanit' => null,
        ]]);

        return $adi;
    }

    private function anahtar(GoogleBaglantisi $baglanti, string $tur): string
    {
        return "sahte-google:{$baglanti->id}:{$tur}";
    }
}
