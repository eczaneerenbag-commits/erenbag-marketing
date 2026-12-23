<?php

namespace App\Moduller\Yorum\Komutlar;

use App\Models\Team;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\Istemciler\SahteGoogleIstemcisi;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Console\Command;

/** Demo: sahte Google sürücüsünde yeni yorum gelmiş gibi yapar ve senkronlar (canlıda çalışmaz). */
class OrnekYorum extends Command
{
    protected $signature = 'bagbot:ornek-yorum {isletme : İşletme slug} {puan=2} {--yazar=Deneme Müşteri} {--metin=Beklediğimden uzun sürdü, kimse de bilgi vermedi.}';

    protected $description = 'Sahte sürücüde örnek yorum ekler (demo)';

    public function handle(GoogleIstemcisi $google, YorumSenkronu $senkron): int
    {
        if (! $google instanceof SahteGoogleIstemcisi) {
            $this->error('Yalnızca GOOGLE_SURUCU=sahte iken çalışır.');

            return self::FAILURE;
        }
        $isletme = Team::isletme()->where('slug', $this->argument('isletme'))->firstOrFail();
        $baglanti = $isletme->googleBaglantisi;
        if (! $baglanti?->hazirMi()) {
            $this->error('İşletmenin Google bağlantısı hazır değil.');

            return self::FAILURE;
        }

        $google->ornekYorumEkle($baglanti, (int) $this->argument('puan'), $this->option('yazar'), $this->option('metin'));
        $senkron->senkronla($isletme);
        $this->info('Örnek yorum eklendi ve senkronlandı.');

        return self::SUCCESS;
    }
}
