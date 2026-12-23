<?php

namespace App\Moduller\Panel\Http;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşteri paneli: kullanıcının seçili işletmesini bulur (kişisel ekipler işletme değildir).
 * İşletmesi yoksa: ekip üyesi yönetim paneline, diğerleri "işletme bekleniyor" ekranına gider.
 * Seçili işletme $request->attributes->get('isletme') ile okunur.
 */
class IsletmeGerekli
{
    public function handle(Request $request, Closure $next): Response
    {
        $kullanici = $request->user();
        $isletme = $kullanici->currentTeam;

        if (! $isletme || $isletme->is_personal || ! $kullanici->belongsToTeam($isletme)) {
            $isletme = $kullanici->teams()->where('is_personal', false)->orderBy('teams.id')->first();
            if ($isletme) {
                $kullanici->switchTeam($isletme);
            }
        }

        if (! $isletme instanceof Team) {
            if ($kullanici->ekiptenMi()) {
                return redirect('/'.config('site.admin_yolu'));
            }

            return Inertia::render('panel/IsletmeYok', ['davetler' => static::davetler($kullanici)])->toResponse($request);
        }

        $request->attributes->set('isletme', $isletme);

        return $next($request);
    }

    /**
     * Kullanıcının e-postasına gelmiş, bekleyen işletme davetleri.
     *
     * @return list<array{kod: string, isletme: string, davet_eden: string}>
     */
    public static function davetler(User $kullanici): array
    {
        return array_values(TeamInvitation::with(['team', 'inviter'])
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($kullanici->email)])
            ->whereNull('accepted_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->get()
            ->map(fn (TeamInvitation $d) => ['kod' => $d->code, 'isletme' => $d->team->name, 'davet_eden' => $d->inviter->name])
            ->all());
    }

    public static function isletme(Request $request): Team
    {
        return $request->attributes->get('isletme');
    }
}
