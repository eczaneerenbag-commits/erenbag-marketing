<?php

namespace App\Moduller\Panel\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Rapor\DonemOzeti;
use App\Moduller\Rapor\ProfilSagligi;
use App\Moduller\Yorum\Enums\YorumDurumu;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Panel özeti: KPI'lar, onay bekleyenler, Bağbot bu hafta, profil sağlığı. */
class OzetController extends Controller
{
    public function __invoke(Request $request, DonemOzeti $ozet, ProfilSagligi $saglik): Response
    {
        $isletme = IsletmeGerekli::isletme($request);
        $hafta = $ozet->hesapla($isletme, now()->subDays(6)->startOfDay(), now()->startOfDay());

        return Inertia::render('panel/Ozet', [
            'ozet' => $hafta,
            'saglik' => $saglik->hesapla($isletme),
            'google' => $isletme->googleBaglantisi?->ozet(),
            'bekleyenYorumlar' => $isletme->yorumlar()->with('taslak')
                ->whereIn('durum', [YorumDurumu::OnayBekliyor, YorumDurumu::YayinHatasi])
                ->orderBy('puan')->latest('yorum_tarihi')->limit(3)->get()->map->panel(),
            'bekleyenSayilari' => [
                'yorum' => $isletme->yorumlar()->where('durum', YorumDurumu::OnayBekliyor)->count(),
                'icerik' => $isletme->gonderiler()->where('durum', IcerikDurumu::OnayBekliyor)->count()
                    + $isletme->fotograflar()->where('durum', IcerikDurumu::OnayBekliyor)->count(),
            ],
            'davetler' => IsletmeGerekli::davetler($request->user()),
            'gunluk' => DenetimKaydi::where('team_id', $isletme->id)->with('user:id,name,is_admin,is_ekip')
                ->latest('created_at')->limit(8)->get()->map(fn (DenetimKaydi $d) => [
                    'etiket' => $d->etiket(),
                    'kim' => $d->user ? ($d->user->ekiptenMi() ? 'Erenbağ ekibi' : $d->user->name) : 'Bağbot',
                    'zaman' => $d->created_at->diffForHumans(),
                ]),
        ]);
    }
}
