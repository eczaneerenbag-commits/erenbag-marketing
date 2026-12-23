<?php

namespace App\Moduller\Yonlendirme\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Stand linki: QR ve NFC'nin içine Google/Instagram linki yerine bu kısa link yazılır (/r/{kod}).
 * Hedef değişince stand yeniden basılmaz; her tarama sayılır.
 *
 * @property int $id
 * @property int $team_id
 * @property string $kod
 * @property string $etiket
 * @property string $hedef_turu
 * @property string $hedef_url
 * @property bool $aktif
 * @property int $tarama_sayisi
 * @property Carbon|null $son_tarama_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Collection<int, LinkTaramasi> $taramalar
 */
class KisaLink extends Model
{
    protected $table = 'kisa_linkler';

    protected $guarded = ['id'];

    public const TURLER = [
        'google_yorum' => 'Google yorum',
        'instagram' => 'Instagram',
        'web' => 'Web sitesi',
        'ozel' => 'Özel bağlantı',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'son_tarama_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (KisaLink $l) {
            $l->kod ??= static::yeniKod();
        });
    }

    /** Karışabilecek karakterler (0/O, 1/l/I) yok. */
    public static function yeniKod(): string
    {
        do {
            $kod = collect(range(1, 7))->map(fn () => '23456789abcdefghjkmnpqrstuvwxyz'[random_int(0, 30)])->implode('');
        } while (static::where('kod', $kod)->exists());

        return $kod;
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return HasMany<LinkTaramasi, $this> */
    public function taramalar(): HasMany
    {
        return $this->hasMany(LinkTaramasi::class);
    }

    public function adres(string $kanal = 'qr'): string
    {
        return route('yonlendir', $this->kod).($kanal === 'link' ? '' : '?k='.$kanal);
    }

    /** Instagram kullanıcı adı ya da tam linkten hedef adresi üretir. */
    public static function hedefOlustur(string $tur, string $deger): string
    {
        $deger = trim($deger);

        return match ($tur) {
            'instagram' => Str::startsWith($deger, 'http') ? $deger : 'https://instagram.com/'.ltrim($deger, '@/'),
            default => Str::startsWith($deger, ['http://', 'https://']) ? $deger : 'https://'.$deger,
        };
    }

    /** @return array<string, mixed> */
    public function panel(): array
    {
        return [
            'id' => $this->id,
            'kod' => $this->kod,
            'etiket' => $this->etiket,
            'tur' => $this->hedef_turu,
            'tur_etiket' => self::TURLER[$this->hedef_turu] ?? $this->hedef_turu,
            'hedef' => $this->hedef_url,
            'aktif' => $this->aktif,
            'tarama' => $this->tarama_sayisi,
            'son_tarama' => $this->son_tarama_at?->diffForHumans(),
            'qr_adres' => $this->adres('qr'),
            'nfc_adres' => $this->adres('nfc'),
            'qr_svg' => route('panel.standlar.qr', $this->id),
        ];
    }
}
