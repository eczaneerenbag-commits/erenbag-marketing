<?php

namespace App\Moduller\Abonelik\Models;

use App\Models\Team;
use App\Moduller\Abonelik\Enums\TahsilatDurumu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bir dönemin ödemesi. Kart bilgisi hiçbir zaman tutulmaz.
 *
 * @property int $id
 * @property int $abonelik_id
 * @property int $team_id
 * @property Carbon $donem_baslangic
 * @property Carbon $donem_bitis
 * @property string $tutar
 * @property Carbon $son_odeme_tarihi
 * @property TahsilatDurumu $durum
 * @property string|null $yontem
 * @property string|null $fatura_no
 * @property Carbon|null $odendi_at
 * @property Carbon|null $hatirlatma_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Abonelik $abonelik
 * @property-read Team $team
 */
class Tahsilat extends Model
{
    protected $table = 'tahsilatlar';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'durum' => TahsilatDurumu::class,
            'tutar' => 'decimal:2',
            'donem_baslangic' => 'date',
            'donem_bitis' => 'date',
            'son_odeme_tarihi' => 'date',
            'odendi_at' => 'datetime',
            'hatirlatma_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Abonelik, $this> */
    public function abonelik(): BelongsTo
    {
        return $this->belongsTo(Abonelik::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
