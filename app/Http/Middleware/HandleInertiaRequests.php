<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Site\Models\Ayar;
use App\Moduller\Yorum\Enums\YorumDurumu;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    ...$user->only(['id', 'name', 'email', 'email_verified_at', 'created_at']),
                    'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
                    'ekip' => $user->ekiptenMi(),
                    'yonetim' => $user->ekiptenMi() ? url(config('site.admin_yolu')) : null,
                ] : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
            // Panelde seçili işletme ve kenar çubuğundaki sayaçlar
            'isletme' => fn () => ($i = $request->attributes->get('isletme')) instanceof Team ? [
                'id' => $i->id,
                'ad' => $i->name,
                'slug' => $i->slug,
                'sektor' => $i->sektorEtiketi(),
                'google' => (bool) $i->googleBaglantisi?->hazirMi(),
                'onaylayabilir' => $user->onaylayabilir($i),
                'bekleyen' => [
                    'yorum' => $i->yorumlar()->whereIn('durum', [YorumDurumu::OnayBekliyor, YorumDurumu::YayinHatasi])->count(),
                    'icerik' => $i->gonderiler()->where('durum', IcerikDurumu::OnayBekliyor)->count()
                        + $i->fotograflar()->where('durum', IcerikDurumu::OnayBekliyor)->count(),
                ],
                'digerleri' => $user->teams()->where('is_personal', false)->where('teams.id', '!=', $i->id)->get(['teams.id', 'name', 'slug'])
                    ->map(fn (Team $t) => ['ad' => $t->name, 'slug' => $t->slug])->values(),
            ] : null,
            // Firma iletişim bilgileri (yönetim paneli > Ayarlar)
            'site' => fn () => Ayar::vitrin(),
            // back()->with('basari', '...') → ekranda bildirim
            'bildirim' => fn () => array_filter([
                'basari' => $request->session()->get('basari'),
                'hata' => $request->session()->get('hata'),
            ]),
            'gonderildi' => fn () => (bool) $request->session()->get('gonderildi'),
        ];
    }
}
