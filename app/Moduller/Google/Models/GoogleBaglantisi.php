<?php

namespace App\Moduller\Google\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * İşletmenin Google İşletme Profili bağlantısı. Erişim anahtarları veritabanında şifreli durur (APP_KEY ile).
 * durum: bagli, konum_secilmedi, hata, kesildi
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $baglayan_id
 * @property string|null $google_eposta
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $token_bitis_at
 * @property string|null $hesap_adi
 * @property string|null $konum_adi
 * @property string|null $konum_basligi
 * @property string $durum
 * @property Carbon|null $son_senkron_at
 * @property string|null $son_hata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read User|null $baglayan
 */
class GoogleBaglantisi extends Model
{
    protected $table = 'google_baglantilari';

    protected $guarded = ['id'];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_bitis_at' => 'datetime',
            'son_senkron_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, $this> */
    public function baglayan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'baglayan_id');
    }

    public function hazirMi(): bool
    {
        return $this->durum === 'bagli' && filled($this->konum_adi);
    }

    /** v4 API yolu: accounts/x/locations/y */
    public function v4Konum(): string
    {
        return $this->hesap_adi.'/'.$this->konum_adi;
    }

    public function tokenGecerli(): bool
    {
        return filled($this->access_token) && $this->token_bitis_at?->isAfter(now()->addMinute());
    }

    public function hataKaydet(string $mesaj, bool $yetki = false): void
    {
        $this->forceFill(['son_hata' => mb_substr($mesaj, 0, 500), 'durum' => $yetki ? 'hata' : $this->durum])->save();
    }

    /** @return array<string, mixed> Panele gidecek özet (anahtarlar hariç) */
    public function ozet(): array
    {
        return [
            'durum' => $this->durum,
            'hazir' => $this->hazirMi(),
            'eposta' => $this->google_eposta,
            'konum' => $this->konum_basligi,
            'son_senkron' => $this->son_senkron_at?->diffForHumans(),
            'hata' => $this->durum === 'hata' ? $this->son_hata : null,
        ];
    }
}
