<?php

namespace App\Moduller\Rapor\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Günlük profil performansı (Google'dan ~2–3 gün gecikmeli gelir).
 *
 * @property int $id
 * @property int $team_id
 * @property Carbon $tarih
 * @property int $arama_goruntulenme
 * @property int $harita_goruntulenme
 * @property int $web_tiklama
 * @property int $arama_tiklama
 * @property int $yol_tarifi
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 */
class PerformansKaydi extends Model
{
    protected $table = 'performans_kayitlari';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tarih' => 'date'];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function goruntulenme(): int
    {
        return $this->arama_goruntulenme + $this->harita_goruntulenme;
    }
}
