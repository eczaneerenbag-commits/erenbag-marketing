<?php

namespace App\Moduller\Teklif\Models;

use App\Models\Team;
use App\Moduller\Teklif\Enums\TeklifDurumu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Vitrinden gelen teklif ya da ücretsiz profil analizi talebi. tur: teklif | analiz
 *
 * @property int $id
 * @property string $tur
 * @property string $ad
 * @property string $isletme_adi
 * @property string $telefon
 * @property string|null $eposta
 * @property string|null $sektor
 * @property string|null $ilce
 * @property string|null $google_linki
 * @property string|null $paket
 * @property string|null $mesaj
 * @property array<string, string>|null $kaynak
 * @property TeklifDurumu $durum
 * @property int|null $team_id
 * @property string|null $notlar
 * @property Carbon $kvkk_onay_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team|null $team
 */
class TeklifTalebi extends Model
{
    protected $table = 'teklif_talepleri';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'durum' => TeklifDurumu::class,
            'kvkk_onay_at' => 'datetime',
            'kaynak' => 'array',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** "instagram / reklam · lead-afyon-ocak27 · yorum-alarmi-v2" */
    public function kaynakEtiketi(): string
    {
        $k = (array) $this->kaynak;
        $bas = implode(' / ', array_filter([$k['utm_source'] ?? null, $k['utm_medium'] ?? null]));

        return implode(' · ', array_filter([$bas, $k['utm_campaign'] ?? null, $k['utm_content'] ?? null])) ?: 'doğrudan';
    }
}
