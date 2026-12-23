<?php

namespace App\Moduller\Google\Veri;

use Carbon\CarbonImmutable;

/** Google'dan gelen yorum (v4 reviews kaynağı). */
final readonly class GoogleYorum
{
    public function __construct(
        public string $adi,           // accounts/x/locations/y/reviews/z
        public ?string $yazarAdi,
        public ?string $yazarFoto,
        public int $puan,
        public ?string $metin,
        public CarbonImmutable $tarih,
        public ?string $yanitMetni = null,
        public ?CarbonImmutable $yanitTarihi = null,
    ) {}

    public const PUANLAR = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5];
}
