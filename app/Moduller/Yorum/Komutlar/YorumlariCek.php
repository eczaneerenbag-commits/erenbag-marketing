<?php

namespace App\Moduller\Yorum\Komutlar;

use App\Models\Team;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Console\Command;

/** Her 5 dakikada: izlenen tüm işletmelerin yorumlarını Google'dan çeker. */
class YorumlariCek extends Command
{
    protected $signature = 'bagbot:yorumlari-cek {isletme? : Yalnızca bu işletme (slug)}';

    protected $description = 'Google yorumlarını çeker, yeni yorumlara taslak hazırlatır, kötü yorumda uyarır';

    public function handle(YorumSenkronu $senkron): int
    {
        $isletmeler = Team::isletme()
            ->whereIn('durum', [IsletmeDurumu::Kurulum, IsletmeDurumu::Aktif])
            ->whereHas('googleBaglantisi', fn ($q) => $q->where('durum', 'bagli')->whereNotNull('konum_adi'))
            ->when($this->argument('isletme'), fn ($q, $s) => $q->where('slug', $s))
            ->with('googleBaglantisi')
            ->get();

        foreach ($isletmeler as $isletme) {
            try {
                $s = $senkron->senkronla($isletme);
                $this->line("{$isletme->name}: {$s['yeni']} yeni, {$s['guncellenen']} güncel");
            } catch (GoogleHatasi $e) {
                $this->warn("{$isletme->name}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
