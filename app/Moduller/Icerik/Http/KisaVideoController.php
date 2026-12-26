<?php

namespace App\Moduller\Icerik\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Rapor\Models\PerformansKaydi;
use App\Moduller\Yorum\Models\Yorum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Panel > Kısa video: işletme kendi Google verisinden (puan, yorumlar, görüntülenme) markalı
 * dikey video üretir. Video tamamen tarayıcıda üretilir; sunucu yalnızca başlangıç verisini verir.
 */
class KisaVideoController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $isletme = IsletmeGerekli::isletme($request);
        $yorumlar = $isletme->yorumlar();

        return Inertia::render('panel/KisaVideo', [
            'veri' => [
                'isletme' => $isletme->name,
                'adres' => collect([$isletme->ilce, $isletme->il])->filter()->unique()->join(' · '),
                'genelPuan' => round((float) (clone $yorumlar)->avg('puan'), 1),
                'yorumSayisi' => (clone $yorumlar)->count(),
                'goruntulenme' => (int) PerformansKaydi::query()
                    ->where('team_id', $isletme->id)
                    ->where('tarih', '>=', now()->subDays(30)->toDateString())
                    ->selectRaw('COALESCE(SUM(arama_goruntulenme + harita_goruntulenme), 0) as toplam')
                    ->value('toplam'),
            ],
            // Müşteri yorumu şablonu için: metni olan, 4 ve 5 yıldızlı son yorumlar
            'yorumlar' => (clone $yorumlar)
                ->where('puan', '>=', 4)
                ->whereNotNull('metin')
                ->where('metin', '!=', '')
                ->latest('yorum_tarihi')
                ->limit(12)
                ->get()
                ->map(fn (Yorum $y) => [
                    'id' => $y->id,
                    'yazar' => (string) $y->yazar_adi,
                    'puan' => $y->puan,
                    'metin' => (string) $y->metin,
                    'tarih' => $y->yorum_tarihi->translatedFormat('d F Y'),
                ])
                ->values(),
        ]);
    }
}
