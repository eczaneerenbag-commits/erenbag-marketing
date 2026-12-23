<?php

namespace App\Moduller\Google\Veri;

use Carbon\CarbonImmutable;

/** Bir günün profil performansı (Business Profile Performance API). */
final readonly class PerformansGunu
{
    public function __construct(
        public CarbonImmutable $tarih,
        public int $aramaGoruntulenme = 0,
        public int $haritaGoruntulenme = 0,
        public int $webTiklama = 0,
        public int $aramaTiklama = 0,
        public int $yolTarifi = 0,
    ) {}
}
