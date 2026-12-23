<?php

namespace App\Moduller\Abonelik\Models;

use App\Models\Team;
use App\Moduller\Abonelik\Enums\AbonelikDurumu;
use App\Moduller\Abonelik\Enums\Paket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * İşletmenin aboneliği. donem: aylik | yillik · odeme_yontemi: havale | kart. Yıllık peşinde stant seti hediye.
 *
 * @property int $id
 * @property int $team_id
 * @property Paket $paket
 * @property string $donem
 * @property string $tutar
 * @property string $odeme_yontemi
 * @property Carbon $baslangic
 * @property Carbon|null $sonraki_odeme
 * @property AbonelikDurumu $durum
 * @property bool $stand_hediye
 * @property Carbon|null $stand_teslim_at
 * @property Carbon|null $iptal_at
 * @property string|null $notlar
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Collection<int, Tahsilat> $tahsilatlar
 */
class Abonelik extends Model
{
    protected $table = 'abonelikler';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'paket' => Paket::class,
            'durum' => AbonelikDurumu::class,
            'tutar' => 'decimal:2',
            'baslangic' => 'date',
            'sonraki_odeme' => 'date',
            'stand_hediye' => 'boolean',
            'stand_teslim_at' => 'datetime',
            'iptal_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return HasMany<Tahsilat, $this> */
    public function tahsilatlar(): HasMany
    {
        return $this->hasMany(Tahsilat::class)->latest('donem_baslangic');
    }

    public function donemEtiketi(): string
    {
        return $this->donem === 'yillik' ? 'Yıllık' : 'Aylık';
    }
}
