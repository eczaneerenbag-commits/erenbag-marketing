<?php

namespace App\Moduller\Icerik\Models;

use App\Models\Team;
use App\Models\User;
use App\Moduller\Icerik\Enums\GonderiTuru;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Google gönderisi (duyuru, kampanya, etkinlik). Durumu yalnızca IcerikAkisi değiştirir.
 *
 * @property int $id
 * @property int $team_id
 * @property GonderiTuru $tur
 * @property string|null $baslik
 * @property string $metin
 * @property string|null $gorsel_yolu
 * @property string|null $eylem
 * @property string|null $eylem_linki
 * @property Carbon|null $planlanan_at
 * @property IcerikDurumu $durum
 * @property string|null $google_adi
 * @property int|null $olusturan_id
 * @property int|null $onaylayan_id
 * @property Carbon|null $onaylandi_at
 * @property Carbon|null $yayinlandi_at
 * @property string|null $hata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read User|null $olusturan
 */
class Gonderi extends Model
{
    protected $table = 'gonderiler';

    protected $guarded = ['id'];

    public const AZAMI_UZUNLUK = 1500;

    protected function casts(): array
    {
        return [
            'tur' => GonderiTuru::class,
            'durum' => IcerikDurumu::class,
            'planlanan_at' => 'datetime',
            'onaylandi_at' => 'datetime',
            'yayinlandi_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, $this> */
    public function olusturan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'olusturan_id');
    }

    /** @return array<string, mixed> */
    public function panel(): array
    {
        return [
            'id' => $this->id,
            'tur' => $this->tur->value,
            'tur_etiket' => $this->tur->etiket(),
            'baslik' => $this->baslik,
            'metin' => $this->metin,
            'gorsel' => $this->gorsel_yolu ? Storage::disk('public')->url($this->gorsel_yolu) : null,
            'eylem' => $this->eylem ? (GonderiTuru::eylemler()[$this->eylem] ?? $this->eylem) : null,
            'planlanan' => $this->planlanan_at?->translatedFormat('d M Y H:i'),
            'yayinlandi' => $this->yayinlandi_at?->translatedFormat('d M Y H:i'),
            'durum' => $this->durum->value,
            'durum_etiket' => $this->durum->etiket(),
            'hata' => $this->hata,
        ];
    }
}
