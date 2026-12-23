<?php

namespace App\Moduller\Yonlendirme\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Yonlendirme\Models\KisaLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** /r/{kod}: taramayı sayar ve hedefe yönlendirir. Pasif link ana sayfaya gider. */
class YonlendirmeController extends Controller
{
    public function __invoke(Request $request, string $kod): RedirectResponse
    {
        $link = KisaLink::where('kod', strtolower($kod))->first();
        if (! $link || ! $link->aktif) {
            return redirect()->route('home');
        }

        $kanal = in_array($request->query('k'), ['qr', 'nfc'], true) ? $request->query('k') : 'link';
        $mobil = (bool) preg_match('/Mobile|Android|iPhone|iPad/i', (string) $request->userAgent());

        $link->taramalar()->create(['kanal' => $kanal, 'cihaz' => $mobil ? 'mobil' : 'masaustu']);
        $link->increment('tarama_sayisi', 1, ['son_tarama_at' => now()]);

        return redirect()->away($link->hedef_url, 302)->header('Cache-Control', 'no-store');
    }
}
