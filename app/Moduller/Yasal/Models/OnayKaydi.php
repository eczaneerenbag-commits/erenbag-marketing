<?php

namespace App\Moduller\Yasal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Müşterinin onayladığı yasal metin ve sürümü (KVKK aydınlatma, hizmet sözleşmesi…). Değiştirilmez.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $teklif_talebi_id
 * @property string|null $eposta
 * @property string $tur
 * @property int|null $belge_surumu
 * @property string|null $ip
 * @property string|null $tarayici
 * @property Carbon $created_at
 */
class OnayKaydi extends Model
{
    protected $table = 'onay_kayitlari';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public const BELGE = [
        'kvkk_aydinlatma' => 'kvkk',
        'hizmet_sozlesmesi' => 'hizmet-sozlesmesi',
        'veri_isleme' => 'veri-isleme',
    ];

    /** @param list<string> $turler */
    public static function kaydet(array $turler, ?int $userId, ?int $teklifTalebiId, ?string $eposta): void
    {
        foreach ($turler as $tur) {
            $slug = static::BELGE[$tur] ?? null;
            static::create([
                'user_id' => $userId,
                'teklif_talebi_id' => $teklifTalebiId,
                'eposta' => $eposta,
                'tur' => $tur,
                'belge_surumu' => $slug ? YasalMetin::surumu($slug) : null,
                'ip' => request()->ip(),
                'tarayici' => mb_substr((string) request()->userAgent(), 0, 500),
            ]);
        }
    }
}
