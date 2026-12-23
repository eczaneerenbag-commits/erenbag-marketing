<?php

namespace App\Moduller\Rapor;

use App\Models\Team;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Rapor\Models\PerformansKaydi;

/** Son N günün performansını Google'dan çekip günlük kayıtlara yazar (aynı gün tekrar gelirse güncellenir). */
class PerformansSenkronu
{
    public function __construct(private GoogleIstemcisi $google) {}

    public function senkronla(Team $isletme, int $gun = 10): int
    {
        $baglanti = $isletme->googleBaglantisi;
        if (! $baglanti?->hazirMi()) {
            return 0;
        }

        try {
            $gunler = $this->google->performans($baglanti, now()->subDays($gun)->startOfDay(), now()->subDay()->startOfDay());
        } catch (GoogleHatasi $e) {
            $baglanti->hataKaydet($e->getMessage(), $e->yetkiSorunu);
            throw $e;
        }

        foreach ($gunler as $g) {
            PerformansKaydi::updateOrCreate(
                ['team_id' => $isletme->id, 'tarih' => $g->tarih->toDateString()],
                [
                    'arama_goruntulenme' => $g->aramaGoruntulenme,
                    'harita_goruntulenme' => $g->haritaGoruntulenme,
                    'web_tiklama' => $g->webTiklama,
                    'arama_tiklama' => $g->aramaTiklama,
                    'yol_tarifi' => $g->yolTarifi,
                ],
            );
        }

        return count($gunler);
    }
}
