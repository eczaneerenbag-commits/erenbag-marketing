<?php

namespace App\Moduller\Yorum\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use App\Moduller\Yorum\YanitAkisi;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class YorumController extends Controller
{
    public function index(Request $request): Response
    {
        $isletme = IsletmeGerekli::isletme($request);
        $filtre = $request->validate([
            'durum' => ['nullable', 'in:acik,'.implode(',', array_keys(YorumDurumu::secenekler()))],
            'puan' => ['nullable', 'in:kotu,iyi,1,2,3,4,5'],
            'yorum' => ['nullable', 'integer'],
            'ara' => ['nullable', 'string', 'max:80'],
        ]);

        $yorumlar = $isletme->yorumlar()->with('taslak')
            ->when($filtre['durum'] ?? 'acik', fn ($q, $d) => $d === 'acik' ? $q->acik() : $q->where('durum', $d))
            ->when($filtre['puan'] ?? null, fn ($q, $p) => match ($p) {
                'kotu' => $q->where('puan', '<=', 3),
                'iyi' => $q->where('puan', '>=', 4),
                default => $q->where('puan', (int) $p),
            })
            ->when($filtre['ara'] ?? null, fn ($q, $a) => $q->where(fn ($q) => $q->where('metin', 'like', "%{$a}%")->orWhere('yazar_adi', 'like', "%{$a}%")))
            ->latest('yorum_tarihi')
            ->paginate(15)->withQueryString()
            ->through(fn (Yorum $y) => $y->panel());

        $sayilar = $isletme->yorumlar()->selectRaw('durum, COUNT(*) adet')->groupBy('durum')->pluck('adet', 'durum');

        return Inertia::render('panel/Yorumlar', [
            'yorumlar' => $yorumlar,
            'filtre' => ['durum' => $filtre['durum'] ?? 'acik', 'puan' => $filtre['puan'] ?? null, 'ara' => $filtre['ara'] ?? null, 'yorum' => $filtre['yorum'] ?? null],
            'sayilar' => [
                'acik' => collect(YorumDurumu::acik())->sum(fn ($d) => $sayilar[$d->value] ?? 0),
                'onay_bekliyor' => $sayilar['onay_bekliyor'] ?? 0,
                'ekipte' => $sayilar['ekipte'] ?? 0,
                'yanitlandi' => $sayilar['yanitlandi'] ?? 0,
            ],
            'onaylayabilir' => $request->user()->onaylayabilir($isletme),
            'google' => $isletme->googleBaglantisi?->ozet(),
        ]);
    }

    public function onayla(Request $request, Yorum $yorum, YanitAkisi $akis): RedirectResponse
    {
        $this->sahiplik($request, $yorum);
        $veri = $request->validate(['metin' => ['required', 'string', 'max:'.YanitAkisi::AZAMI_UZUNLUK]]);
        $akis->onayla($yorum, $request->user(), $veri['metin']);

        return back()->with('basari', 'Yanıt onaylandı ve Google’da yayınlandı.');
    }

    public function ekibe(Request $request, Yorum $yorum, YanitAkisi $akis): RedirectResponse
    {
        $this->sahiplik($request, $yorum);
        $veri = $request->validate(['not' => ['nullable', 'string', 'max:500']]);
        $akis->ekibeBirak($yorum, $request->user(), $veri['not'] ?? null);

        return back()->with('basari', 'Yorum ekibimize bırakıldı; en kısa sürede ilgileneceğiz.');
    }

    public function yenidenYaz(Request $request, Yorum $yorum, YanitAkisi $akis): RedirectResponse
    {
        $this->sahiplik($request, $yorum);
        $akis->taslakHazirla($yorum, $request->user());

        return back()->with('basari', 'Yeni bir taslak hazırlandı.');
    }

    public function senkronla(Request $request, YorumSenkronu $senkron): RedirectResponse
    {
        try {
            $s = $senkron->senkronla(IsletmeGerekli::isletme($request));
        } catch (GoogleHatasi $e) {
            return back()->with('hata', $e->getMessage());
        }

        return back()->with('basari', $s['yeni'] ? "{$s['yeni']} yeni yorum geldi." : 'Yorumlar güncel.');
    }

    private function sahiplik(Request $request, Yorum $yorum): void
    {
        abort_unless($yorum->team_id === IsletmeGerekli::isletme($request)->id, 404);
    }
}
