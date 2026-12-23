<?php

namespace App\Moduller\Bildirim;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Moduller\Site\Models\Ayar;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as Bildirim;

/**
 * Bildirim alıcıları. Bağbot'ta tüm bilgilendirme e-postayla yapılır (WhatsApp / SMS yok).
 * İşletme: sahip ve yöneticiler + işletmenin eklediği ek adresler. Tür kapalıysa gönderilmez.
 * Ekip: Ayarlar'daki ekip e-postası + yönetim paneli kullanıcıları.
 */
class Alicilar
{
    public const TURLER = [
        'anlik' => 'Kötü yorum uyarısı (anında)',
        'hatirlatma' => 'Onay bekleyen taslak hatırlatması',
        'gunluk' => 'Günlük özet (her sabah)',
        'haftalik' => 'Haftalık rapor (pazartesi)',
    ];

    /** @return Collection<int, User|AnonymousNotifiable> */
    public static function isletme(Team $isletme): Collection
    {
        $kullanicilar = $isletme->members()
            ->wherePivotIn('role', [TeamRole::Owner->value, TeamRole::Admin->value])
            ->get();

        $ekler = collect($isletme->bildirim_alicilari ?? [])
            ->filter(fn ($e): bool => is_string($e) && filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
            ->reject(fn ($e) => $kullanicilar->contains(fn (User $u) => strcasecmp($u->email, $e) === 0))
            ->unique()
            ->map(fn (string $e) => (new AnonymousNotifiable)->route('mail', $e));

        return $kullanicilar->toBase()->merge($ekler)->values();
    }

    /** İşletmeye bildirim: tür kapalıysa ya da işletme izlenmiyorsa gönderilmez. Gönderildiyse true. */
    public static function isletmeye(Team $isletme, Notification $bildirim, string $tur): bool
    {
        if (! $isletme->bildirimAcik($tur) || ! $isletme->durum->izleniyor()) {
            return false;
        }
        $alicilar = static::isletme($isletme);
        if ($alicilar->isEmpty()) {
            return false;
        }
        Bildirim::send($alicilar, $bildirim);

        return true;
    }

    /** @return Collection<int, User|AnonymousNotifiable> */
    public static function ekip(): Collection
    {
        $kullanicilar = User::query()->where(fn ($q) => $q->where('is_admin', true)->orWhere('is_ekip', true))->get();

        $ekler = collect(explode(',', (string) Ayar::al('bildirim.ekip_eposta', '')))
            ->map(fn (string $e) => trim($e))
            ->filter(fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
            ->reject(fn ($e) => $kullanicilar->contains(fn (User $u) => strcasecmp($u->email, $e) === 0))
            ->map(fn (string $e) => (new AnonymousNotifiable)->route('mail', $e));

        return $kullanicilar->toBase()->merge($ekler)->values();
    }

    public static function ekibe(Notification $bildirim): void
    {
        $alicilar = static::ekip();
        if ($alicilar->isNotEmpty()) {
            Bildirim::send($alicilar, $bildirim);
        }
    }
}
