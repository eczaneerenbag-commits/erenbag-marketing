<?php

namespace App\Moduller\Rapor\Komutlar;

use App\Models\Team;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\HaftalikRapor;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Rapor\DonemOzeti;
use App\Moduller\Rapor\RaporPdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Pazartesi 07:00: geçen haftanın (Pzt–Paz) raporu, PDF ekli. PDF'ler storage/app/raporlar'da 90 gün tutulur. */
class HaftalikRaporGonder extends Command
{
    protected $signature = 'bagbot:haftalik-rapor';

    protected $description = 'İşletmelere haftalık PDF rapor gönderir';

    public function handle(DonemOzeti $ozet, RaporPdf $pdf): int
    {
        $bas = now()->subWeek()->startOfWeek();
        $bit = now()->subWeek()->endOfWeek()->startOfDay();

        Team::isletme()->where('durum', IsletmeDurumu::Aktif)->each(function (Team $i) use ($ozet, $pdf, $bas, $bit) {
            if (! $i->bildirimAcik('haftalik')) {
                return;
            }
            $ad = $pdf->dosyaAdi($i, $bit);
            $yol = "raporlar/{$i->id}/{$ad}";
            Storage::put($yol, $pdf->olustur($i, $bas, $bit));

            Alicilar::isletmeye($i, new HaftalikRapor($i, $ozet->hesapla($i, $bas, $bit), Storage::path($yol), $ad), 'haftalik');
            $this->line("{$i->name}: rapor gönderildi");
        });

        // 90 günden eski PDF'leri temizle
        foreach (Storage::allFiles('raporlar') as $f) {
            if (Storage::lastModified($f) < now()->subDays(90)->timestamp) {
                Storage::delete($f);
            }
        }

        return self::SUCCESS;
    }
}
