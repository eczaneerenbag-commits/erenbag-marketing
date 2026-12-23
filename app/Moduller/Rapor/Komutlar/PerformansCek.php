<?php

namespace App\Moduller\Rapor\Komutlar;

use App\Models\Team;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Rapor\PerformansSenkronu;
use Illuminate\Console\Command;

class PerformansCek extends Command
{
    protected $signature = 'bagbot:performans-cek {--gun=10}';

    protected $description = 'Google profil performansını (görüntülenme, arama, yol tarifi) çeker';

    public function handle(PerformansSenkronu $senkron): int
    {
        Team::isletme()->whereIn('durum', [IsletmeDurumu::Kurulum, IsletmeDurumu::Aktif])->with('googleBaglantisi')->each(function (Team $i) use ($senkron) {
            try {
                $this->line("{$i->name}: ".$senkron->senkronla($i, (int) $this->option('gun')).' gün');
            } catch (GoogleHatasi $e) {
                $this->warn("{$i->name}: {$e->getMessage()}");
            }
        });

        return self::SUCCESS;
    }
}
