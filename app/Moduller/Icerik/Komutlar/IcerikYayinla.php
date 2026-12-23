<?php

namespace App\Moduller\Icerik\Komutlar;

use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\IcerikAkisi;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use Illuminate\Console\Command;

/**
 * Her 5 dakikada: saati gelen onaylı gönderi ve fotoğrafları Google'a gönderir.
 * Google profil başına dakikada 10 düzenleme sınırı: işletme başına turda en fazla 5 içerik.
 */
class IcerikYayinla extends Command
{
    protected $signature = 'bagbot:icerik-yayinla';

    protected $description = 'Planlanan gönderi ve fotoğrafları Google’da yayınlar';

    public function handle(IcerikAkisi $akis): int
    {
        $hazir = fn ($q) => $q->where('durum', IcerikDurumu::Planlandi)
            ->whereNotNull('onaylandi_at')
            ->where(fn ($q) => $q->whereNull('planlanan_at')->orWhere('planlanan_at', '<=', now()))
            ->with('team.googleBaglantisi')
            ->orderBy('planlanan_at');

        $icerikler = $hazir(Gonderi::query())->get()->concat($hazir(Fotograf::query())->get());
        $basarili = 0;
        foreach ($icerikler->groupBy('team_id') as $grup) {
            foreach ($grup->take(5) as $icerik) {
                $basarili += (int) $akis->yayinla($icerik);
            }
        }
        $this->line("{$basarili} içerik yayınlandı");

        return self::SUCCESS;
    }
}
