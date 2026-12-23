<?php

namespace App\Moduller\Yorum\Models;

use App\Models\Team;
use App\Moduller\Site\Models\Ayar;
use App\Moduller\Yorum\Enums\YorumDurumu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Google yorumu. Durumu yalnızca YorumSenkronu ve YanitAkisi değiştirir.
 *
 * @property int $id
 * @property int $team_id
 * @property string $google_adi
 * @property string|null $yazar_adi
 * @property string|null $yazar_foto
 * @property int $puan
 * @property string|null $metin
 * @property Carbon $yorum_tarihi
 * @property string|null $yanit_metni
 * @property Carbon|null $yanit_tarihi
 * @property YorumDurumu $durum
 * @property string|null $duygu
 * @property Carbon|null $uyari_gonderildi_at
 * @property Carbon|null $hatirlatma_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Collection<int, YanitTaslagi> $taslaklar
 * @property-read YanitTaslagi|null $taslak
 */
class Yorum extends Model
{
    protected $table = 'yorumlar';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'durum' => YorumDurumu::class,
            'puan' => 'integer',
            'yorum_tarihi' => 'datetime',
            'yanit_tarihi' => 'datetime',
            'uyari_gonderildi_at' => 'datetime',
            'hatirlatma_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return HasMany<YanitTaslagi, $this> */
    public function taslaklar(): HasMany
    {
        return $this->hasMany(YanitTaslagi::class)->latest('id');
    }

    /**
     * Geçerli (eskimemiş) son taslak
     *
     * @return HasOne<YanitTaslagi, $this>
     */
    public function taslak(): HasOne
    {
        return $this->hasOne(YanitTaslagi::class)->where('durum', '!=', 'eskidi')->latestOfMany();
    }

    /** @param Builder<Yorum> $q */
    public function scopeAcik(Builder $q): void
    {
        $q->whereIn('durum', YorumDurumu::acik());
    }

    public function kotuMu(): bool
    {
        return $this->puan <= (int) Ayar::al('bagbot.kotu_yorum_esigi', 3);
    }

    /** @return array<string, mixed> Panele gidecek görünüm */
    public function panel(): array
    {
        $t = $this->taslak;

        return [
            'id' => $this->id,
            'yazar' => $this->yazar_adi ?: 'Google kullanıcısı',
            'foto' => $this->yazar_foto,
            'puan' => $this->puan,
            'metin' => $this->metin,
            'tarih' => $this->yorum_tarihi->translatedFormat('d M Y'),
            'once' => $this->yorum_tarihi->diffForHumans(),
            'durum' => $this->durum->value,
            'durum_etiket' => $this->durum->etiket(),
            'kotu' => $this->kotuMu(),
            'yanit' => $this->yanit_metni,
            'yanit_tarihi' => $this->yanit_tarihi?->translatedFormat('d M Y'),
            'taslak' => $t ? ['id' => $t->id, 'metin' => $t->metin, 'kaynak' => $t->kaynak, 'hata' => $t->hata] : null,
        ];
    }
}
