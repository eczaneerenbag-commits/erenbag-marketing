<?php

namespace App\Moduller\Yorum\Isler;

use App\Moduller\Yorum\Models\Yorum;
use App\Moduller\Yorum\YanitAkisi;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Yoruma yanıt taslağı hazırlar; kötü yorumsa ardından anlık uyarıyı gönderir. */
class TaslakHazirla implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $yorumId, public bool $uyar = false) {}

    public function handle(YanitAkisi $akis): void
    {
        $yorum = Yorum::with('team')->find($this->yorumId);
        if (! $yorum) {
            return;
        }

        $akis->taslakHazirla($yorum);

        if ($this->uyar) {
            YorumSenkronu::uyar($yorum->fresh(['team', 'taslak']));
        }
    }
}
