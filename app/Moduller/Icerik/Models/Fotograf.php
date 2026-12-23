<?php

namespace App\Moduller\Icerik\Models;

use App\Models\Team;
use App\Models\User;
use App\Moduller\Icerik\Enums\FotoKategori;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Google profiline yüklenecek fotoğraf. Durumu yalnızca IcerikAkisi değiştirir.
 *
 * @property int $id
 * @property int $team_id
 * @property string $yol
 * @property FotoKategori $kategori
 * @property string|null $aciklama
 * @property Carbon|null $planlanan_at
 * @property IcerikDurumu $durum
 * @property string|null $google_adi
 * @property int|null $yukleyen_id
 * @property int|null $onaylayan_id
 * @property Carbon|null $onaylandi_at
 * @property Carbon|null $yayinlandi_at
 * @property string|null $hata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read User|null $yukleyen
 */
class Fotograf extends Model
{
    protected $table = 'fotograflar';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kategori' => FotoKategori::class,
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
    public function yukleyen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'yukleyen_id');
    }

    /** @return array<string, mixed> */
    public function panel(): array
    {
        return [
            'id' => $this->id,
            'url' => Storage::disk('public')->url($this->yol),
            'kategori' => $this->kategori->etiket(),
            'aciklama' => $this->aciklama,
            'planlanan' => $this->planlanan_at?->translatedFormat('d M Y H:i'),
            'yayinlandi' => $this->yayinlandi_at?->translatedFormat('d M Y'),
            'durum' => $this->durum->value,
            'durum_etiket' => $this->durum->etiket(),
            'hata' => $this->hata,
        ];
    }
}
