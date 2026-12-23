<?php

namespace App\Models;

use App\Concerns\HasTeams;
use App\Enums\TeamRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Passkey;

/**
 * Kullanıcı: işletme sahibi / çalışanı (müşteri paneli) veya ajans ekibi (yönetim paneli).
 * is_admin: tam yetkili yönetici · is_ekip: ajans ekibi (onay kuyruğu, işletmeler).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $current_team_id
 * @property string|null $telefon
 * @property bool $is_admin
 * @property bool $is_ekip
 * @property Carbon|null $kvkk_onay_at
 * @property-read Collection<int, Team> $teams
 * @property-read Collection<int, Team> $ownedTeams
 * @property-read Collection<int, Membership> $teamMemberships
 * @property-read Team|null $currentTeam
 * @property-read Collection<int, DatabaseNotification> $notifications
 * @property-read Collection<int, Passkey> $passkeys
 */
#[Fillable(['name', 'email', 'password', 'current_team_id', 'telefon', 'kvkk_onay_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTeams, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'kvkk_onay_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_ekip' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->ekiptenMi();
    }

    public function ekiptenMi(): bool
    {
        return (bool) $this->is_admin || (bool) $this->is_ekip;
    }

    /** Yanıt, gönderi ve fotoğrafı onaylayıp yayınlayabilir mi? İşletme sahibi, işletme yöneticisi ve ajans ekibi. */
    public function onaylayabilir(Team $isletme): bool
    {
        return $this->ekiptenMi() || ($this->teamRole($isletme)?->isAtLeast(TeamRole::Admin) ?? false);
    }

    public function initials(): string
    {
        return str($this->name)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
