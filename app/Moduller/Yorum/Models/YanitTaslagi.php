<?php

namespace App\Moduller\Yorum\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Yoruma hazırlanan yanıt. kaynak: ai | sablon | elle · durum: bekliyor | onaylandi | eskidi
 *
 * @property int $id
 * @property int $yorum_id
 * @property string $metin
 * @property string $kaynak
 * @property string $durum
 * @property int|null $olusturan_id
 * @property int|null $onaylayan_id
 * @property Carbon|null $onaylandi_at
 * @property Carbon|null $yayinlandi_at
 * @property string|null $hata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Yorum $yorum
 * @property-read User|null $onaylayan
 */
class YanitTaslagi extends Model
{
    protected $table = 'yanit_taslaklari';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'onaylandi_at' => 'datetime',
            'yayinlandi_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Yorum, $this> */
    public function yorum(): BelongsTo
    {
        return $this->belongsTo(Yorum::class);
    }

    /** @return BelongsTo<User, $this> */
    public function onaylayan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'onaylayan_id');
    }
}
