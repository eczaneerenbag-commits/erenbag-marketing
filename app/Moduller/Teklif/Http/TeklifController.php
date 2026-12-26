<?php

namespace App\Moduller\Teklif\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\EkipBildirimi;
use App\Moduller\Teklif\Http\Istekler\TeklifIstegi;
use App\Moduller\Teklif\Models\TeklifTalebi;
use App\Moduller\Yasal\Models\OnayKaydi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Vitrin: teklif al ve ücretsiz profil analizi formları. Talep ekibe e-postayla düşer. */
class TeklifController extends Controller
{
    public function form(Request $request, string $tur): Response
    {
        return Inertia::render('vitrin/Teklif', [
            'tur' => $tur,
            'paket' => array_key_exists((string) $request->query('paket'), config('site.paketler')) ? $request->query('paket') : null,
            'sektorler' => config('site.sektorler'),
            'paketler' => config('site.paketler'),
        ]);
    }

    public function store(TeklifIstegi $istek): RedirectResponse
    {
        $veri = $istek->safe()->except(['kvkk', 'web_adresi', 'kaynak']);
        $kaynak = array_filter((array) $istek->validated('kaynak', []), fn ($v) => is_string($v) && $v !== '');
        $talep = TeklifTalebi::create([...$veri, 'kaynak' => $kaynak ?: null, 'kvkk_onay_at' => now()]);
        OnayKaydi::kaydet(['kvkk_aydinlatma'], null, $talep->id, $talep->eposta);

        $tur = $talep->tur === 'analiz' ? 'Ücretsiz profil analizi' : 'Teklif';
        Alicilar::ekibe(new EkipBildirimi(
            "Yeni {$tur} talebi · {$talep->isletme_adi}",
            array_values(array_filter([
                "**{$talep->ad}** · {$talep->telefon}".($talep->eposta ? " · {$talep->eposta}" : ''),
                $talep->sektor ? '**Sektör:** '.(config('site.sektorler')[$talep->sektor] ?? $talep->sektor).($talep->ilce ? " · {$talep->ilce}" : '') : null,
                $talep->paket ? '**Paket:** '.config('site.paketler')[$talep->paket] : null,
                $talep->google_linki ? "**Google profili:** {$talep->google_linki}" : null,
                $talep->mesaj ? "**Mesaj:** {$talep->mesaj}" : null,
                $talep->kaynak ? '**Kaynak:** '.$talep->kaynakEtiketi() : null,
            ])),
            url(config('site.admin_yolu').'/teklif-talepleri/'.$talep->id),
        ));

        return redirect()->route($talep->tur === 'analiz' ? 'vitrin.analiz' : 'vitrin.teklif')
            ->with('gonderildi', true)
            ->with('basari', 'Talebin bize ulaştı. 1 iş günü içinde seni arayacağız.');
    }
}
