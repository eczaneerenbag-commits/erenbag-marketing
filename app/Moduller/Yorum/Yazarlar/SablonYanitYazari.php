<?php

namespace App\Moduller\Yorum\Yazarlar;

use App\Moduller\Yorum\Contracts\YanitYazari;
use App\Moduller\Yorum\Models\Yorum;

/**
 * Hazır şablonlarla yanıt taslağı. Yapay zekâ anahtarı yokken ya da hata verdiğinde kullanılır.
 * Ton: işletme ayarındaki yanit_tonu (samimi, resmi, kisa).
 */
class SablonYanitYazari implements YanitYazari
{
    private const SABLONLAR = [
        'samimi' => [
            'iyi' => ['{ad}, güzel yorumun için çok teşekkür ederiz! Seni yeniden aramızda görmek için sabırsızlanıyoruz.', '{ad}, bu güzel sözler bizi çok mutlu etti, teşekkürler! Yine bekleriz.'],
            'orta' => ['{ad}, yorumun için teşekkür ederiz. Daha iyisini yapabilmek için önerilerini dikkate alacağız; bir dahaki gelişinde farkı görmeni isteriz.'],
            'kotu' => ['{ad}, yaşadığın olumsuzluk için gerçekten üzgünüz. Durumu hemen inceliyoruz; bize {iletisim} üzerinden ulaşırsan birlikte çözelim.'],
        ],
        'resmi' => [
            'iyi' => ['Sayın {ad}, değerli yorumunuz için teşekkür ederiz. Sizi yeniden ağırlamaktan memnuniyet duyarız.'],
            'orta' => ['Sayın {ad}, geri bildiriminiz için teşekkür ederiz. Belirttiğiniz konuları ekibimizle değerlendireceğiz.'],
            'kotu' => ['Sayın {ad}, yaşadığınız olumsuz deneyim için özür dileriz. Konuyu incelemek üzere {iletisim} üzerinden bizimle iletişime geçmenizi rica ederiz.'],
        ],
        'kisa' => [
            'iyi' => ['Teşekkürler {ad}, yine bekleriz!'],
            'orta' => ['Teşekkürler {ad}, önerilerini dikkate alacağız.'],
            'kotu' => ['Üzgünüz {ad}. Lütfen {iletisim} üzerinden bize ulaş, hemen ilgilenelim.'],
        ],
    ];

    public function yaz(Yorum $yorum): string
    {
        $isletme = $yorum->team;
        $ton = array_key_exists($isletme->yanit_tonu, self::SABLONLAR) ? $isletme->yanit_tonu : 'samimi';
        $grup = $yorum->puan >= 4 ? 'iyi' : ($yorum->puan === 3 ? 'orta' : 'kotu');
        $secenekler = self::SABLONLAR[$ton][$grup];
        $metin = $secenekler[$yorum->id % count($secenekler)];

        $ad = trim(explode(' ', (string) $yorum->yazar_adi)[0]) ?: ($ton === 'resmi' ? 'Misafirimiz' : 'Merhaba');
        $iletisim = $isletme->telefon ?: ($isletme->eposta ?: 'işletmemiz');

        $metin = strtr($metin, ['{ad}' => $ad, '{iletisim}' => $iletisim]);

        return $isletme->yanit_imzasi ? $metin."\n\n".$isletme->yanit_imzasi : $metin;
    }

    public function kaynak(): string
    {
        return 'sablon';
    }
}
