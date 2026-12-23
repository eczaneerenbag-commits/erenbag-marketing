<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTeamSlugs;
use App\Enums\TeamRole;
use App\Moduller\Abonelik\Models\Abonelik;
use App\Moduller\Abonelik\Models\Tahsilat;
use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Rapor\Models\PerformansKaydi;
use App\Moduller\Yonlendirme\Models\KisaLink;
use App\Moduller\Yorum\Models\Yorum;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Başlangıç kitindeki "team", Bağbot'ta müşteri işletmedir (kişisel ekipler hariç: is_personal).
 * Üyeler: işletme sahibi (owner), yönetici (admin), çalışan (member).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_personal
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property IsletmeDurumu $durum
 * @property string|null $sektor
 * @property string|null $telefon
 * @property string|null $eposta
 * @property string|null $adres
 * @property string|null $ilce
 * @property string|null $il
 * @property string|null $web_sitesi
 * @property string|null $instagram
 * @property string|null $google_yorum_linki
 * @property string $yanit_tonu
 * @property string|null $yanit_imzasi
 * @property string|null $yanit_notlari
 * @property array<array-key, mixed>|null $bildirim_alicilari
 * @property array<array-key, mixed>|null $bildirim_tercihleri
 * @property string|null $ekip_notlari
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, TeamInvitation> $invitations
 * @property-read GoogleBaglantisi|null $googleBaglantisi
 * @property-read Collection<int, Yorum> $yorumlar
 * @property-read Collection<int, Gonderi> $gonderiler
 * @property-read Collection<int, Fotograf> $fotograflar
 * @property-read Collection<int, PerformansKaydi> $performans
 * @property-read Collection<int, KisaLink> $kisaLinkler
 * @property-read Abonelik|null $abonelik
 * @property-read Collection<int, Tahsilat> $tahsilatlar
 */
#[Fillable(['name', 'slug', 'is_personal', 'durum', 'sektor', 'telefon', 'eposta', 'adres', 'ilce', 'il', 'web_sitesi', 'instagram',
    'google_yorum_linki', 'yanit_tonu', 'yanit_imzasi', 'yanit_notlari', 'bildirim_alicilari', 'bildirim_tercihleri', 'ekip_notlari'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use GeneratesUniqueTeamSlugs, HasFactory, SoftDeletes;

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Team $team) {
            if (empty($team->slug)) {
                $team->slug = static::generateUniqueTeamSlug($team->name);
            }
        });

        static::updating(function (Team $team) {
            if ($team->isDirty('name')) {
                $team->slug = static::generateUniqueTeamSlug($team->name, $team->id);
            }
        });
    }

    /**
     * Get the team owner.
     */
    public function owner(): ?Model
    {
        return $this->members()
            ->wherePivot('role', TeamRole::Owner->value)
            ->first();
    }

    /**
     * Get all members of this team.
     *
     * @return BelongsToMany<User, $this, Membership, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members', 'team_id', 'user_id')
            ->using(Membership::class)
            ->withPivot(['role'])
            ->withTimestamps();
    }

    /**
     * Get all memberships for this team.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Get all invitations for this team.
     *
     * @return HasMany<TeamInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
            'durum' => IsletmeDurumu::class,
            'bildirim_alicilari' => 'array',
            'bildirim_tercihleri' => 'array',
        ];
    }

    /** @param Builder<Team> $q */
    public function scopeIsletme(Builder $q): void
    {
        $q->where('is_personal', false);
    }

    /** @return HasOne<GoogleBaglantisi, $this> */
    public function googleBaglantisi(): HasOne
    {
        return $this->hasOne(GoogleBaglantisi::class);
    }

    /** @return HasMany<Yorum, $this> */
    public function yorumlar(): HasMany
    {
        return $this->hasMany(Yorum::class);
    }

    /** @return HasMany<Gonderi, $this> */
    public function gonderiler(): HasMany
    {
        return $this->hasMany(Gonderi::class);
    }

    /** @return HasMany<Fotograf, $this> */
    public function fotograflar(): HasMany
    {
        return $this->hasMany(Fotograf::class);
    }

    /** @return HasMany<PerformansKaydi, $this> */
    public function performans(): HasMany
    {
        return $this->hasMany(PerformansKaydi::class);
    }

    /** @return HasMany<KisaLink, $this> */
    public function kisaLinkler(): HasMany
    {
        return $this->hasMany(KisaLink::class);
    }

    /** @return HasOne<Abonelik, $this> */
    public function abonelik(): HasOne
    {
        return $this->hasOne(Abonelik::class)->latestOfMany();
    }

    /** @return HasMany<Tahsilat, $this> */
    public function tahsilatlar(): HasMany
    {
        return $this->hasMany(Tahsilat::class);
    }

    /** Bildirim türü açık mı? (anlik, gunluk, haftalik, hatirlatma) Varsayılan: hepsi açık. */
    public function bildirimAcik(string $tur): bool
    {
        return (bool) ($this->bildirim_tercihleri[$tur] ?? true);
    }

    public function sektorEtiketi(): ?string
    {
        return $this->sektor ? (config('site.sektorler')[$this->sektor] ?? $this->sektor) : null;
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
