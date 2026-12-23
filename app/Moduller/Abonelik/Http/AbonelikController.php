<?php

namespace App\Moduller\Abonelik\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Abonelik\Models\Tahsilat;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Site\Models\Ayar;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbonelikController extends Controller
{
    public function index(Request $request): Response
    {
        $isletme = IsletmeGerekli::isletme($request);
        $a = $isletme->abonelik;

        return Inertia::render('panel/Abonelik', [
            'abonelik' => $a ? [
                'paket' => $a->paket->etiket(),
                'kapsam' => $a->paket->kapsam(),
                'donem' => $a->donemEtiketi(),
                'tutar' => (float) $a->tutar,
                'durum' => $a->durum->value,
                'durum_etiket' => $a->durum->etiket(),
                'baslangic' => $a->baslangic->format('d.m.Y'),
                'sonraki_odeme' => $a->sonraki_odeme?->format('d.m.Y'),
                'stand_hediye' => $a->stand_hediye,
                'stand_teslim' => $a->stand_teslim_at?->format('d.m.Y'),
            ] : null,
            'tahsilatlar' => $isletme->tahsilatlar()->latest('donem_baslangic')->limit(24)->get()->map(fn (Tahsilat $t) => [
                'id' => $t->id,
                'donem' => $t->donem_baslangic->format('d.m.Y').' – '.$t->donem_bitis->format('d.m.Y'),
                'tutar' => (float) $t->tutar,
                'son_odeme' => $t->son_odeme_tarihi->format('d.m.Y'),
                'durum' => $t->durum->value,
                'durum_etiket' => $t->durum->etiket(),
                'odendi' => $t->odendi_at?->format('d.m.Y'),
                'fatura_no' => $t->fatura_no,
            ]),
            'havale' => Ayar::havaleHesabi(),
        ]);
    }
}
