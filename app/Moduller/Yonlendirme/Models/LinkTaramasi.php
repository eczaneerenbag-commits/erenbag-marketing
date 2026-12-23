<?php

namespace App\Moduller\Yonlendirme\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bir tarama. Kişisel veri yok: yalnız kanal (qr, nfc, link) ve cihaz türü (mobil, masaustu).
 *
 * @property int $id
 * @property int $kisa_link_id
 * @property string $kanal
 * @property string $cihaz
 * @property Carbon $created_at
 * @property-read KisaLink|null $link
 */
class LinkTaramasi extends Model
{
    protected $table = 'link_taramalari';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return BelongsTo<KisaLink, $this> */
    public function link(): BelongsTo
    {
        return $this->belongsTo(KisaLink::class, 'kisa_link_id');
    }
}
