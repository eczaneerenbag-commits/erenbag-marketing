<?php

namespace App\Moduller\Yasal\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Yasal\Models\YasalMetin;
use Inertia\Inertia;
use Inertia\Response;

class YasalController extends Controller
{
    /** Yasal metnin yürürlükteki sürümü; işletme bilgileri yer tutuculara doldurulur. */
    public function goster(string $slug): Response
    {
        $metin = YasalMetin::guncelHepsi()[$slug] ?? null;

        return Inertia::render('vitrin/Yasal', [
            'slug' => $slug,
            'metin' => $metin ? [
                'baslik' => $metin->baslik,
                'surum' => $metin->surum,
                'taslak' => $metin->taslakMi(),
                'yururluk' => $metin->yururluk_tarihi->format('d.m.Y'),
                'icerik' => YasalMetin::doldur(YasalMetin::temizle($metin->icerik)),
            ] : null,
            'liste' => collect(YasalMetin::SAYFALAR)
                ->map(fn (string $baslik, string $s) => ['slug' => $s, 'baslik' => $baslik])
                ->values(),
        ]);
    }
}
