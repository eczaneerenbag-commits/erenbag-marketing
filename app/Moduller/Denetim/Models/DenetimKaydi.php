<?php

namespace App\Moduller\Denetim\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Denetim kaydı: kim, hangi işletmede, neyi, ne zaman yaptı. Değiştirilmez, silinmez (2 yıl saklanır).
 * Örnek eylemler: yanit.onaylandi, yanit.yayinlandi, gonderi.onaylandi, google.baglandi, google.kesildi.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $team_id
 * @property string $eylem
 * @property string|null $konu_turu
 * @property int|null $konu_id
 * @property array<array-key, mixed>|null $ayrinti
 * @property string|null $ip
 * @property Carbon $created_at
 * @property-read User|null $user
 * @property-read Team|null $team
 */
class DenetimKaydi extends Model
{
    protected $table = 'denetim_kayitlari';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ayrinti' => 'array'];
    }

    public const ETIKETLER = [
        'yanit.onaylandi' => 'Yanıt onaylandı',
        'yanit.yayinlandi' => 'Yanıt Google’da yayınlandı',
        'yanit.ekibe_birakildi' => 'Yorum ekibe bırakıldı',
        'yanit.duzenlendi' => 'Yanıt düzenlendi',
        'gonderi.onaylandi' => 'Gönderi onaylandı',
        'gonderi.yayinlandi' => 'Gönderi yayınlandı',
        'gonderi.reddedildi' => 'Gönderi reddedildi',
        'fotograf.onaylandi' => 'Fotoğraf onaylandı',
        'fotograf.yayinlandi' => 'Fotoğraf yayınlandı',
        'google.baglandi' => 'Google profili bağlandı',
        'google.kesildi' => 'Google bağlantısı kesildi',
        'google.konum_secildi' => 'Google konumu seçildi',
        'isletme.olusturuldu' => 'İşletme oluşturuldu',
        'tahsilat.odendi' => 'Ödeme alındı',
        'ayar.guncellendi' => 'Ayarlar güncellendi',
    ];

    /** @param array<string, mixed> $ayrinti */
    public static function yaz(string $eylem, ?Model $konu = null, ?int $teamId = null, array $ayrinti = []): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'team_id' => $teamId ?? ($konu?->getAttribute('team_id')),
            'eylem' => $eylem,
            'konu_turu' => $konu ? class_basename($konu) : null,
            'konu_id' => $konu?->getKey(),
            'ayrinti' => $ayrinti ?: null,
            'ip' => request()->ip(),
        ]);
    }

    public function etiket(): string
    {
        return self::ETIKETLER[$this->eylem] ?? $this->eylem;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }
}
