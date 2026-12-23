<?php

namespace App\Moduller\Abonelik\Komutlar;

use App\Moduller\Abonelik\AbonelikAkisi;
use Illuminate\Console\Command;

class TahsilatKontrol extends Command
{
    protected $signature = 'bagbot:tahsilat-kontrol';

    protected $description = 'Yeni dönem tahsilatlarını açar, ödeme hatırlatır, gecikmeleri işaretler';

    public function handle(AbonelikAkisi $akis): int
    {
        $s = $akis->gunlukKontrol();
        $this->line("{$s['acilan']} tahsilat açıldı, {$s['hatirlatilan']} hatırlatma, {$s['geciken']} gecikme");

        return self::SUCCESS;
    }
}
