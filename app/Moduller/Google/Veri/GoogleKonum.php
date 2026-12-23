<?php

namespace App\Moduller\Google\Veri;

/** Google İşletme Profilindeki bir konum (işletme). */
final readonly class GoogleKonum
{
    public function __construct(
        public string $hesapAdi,      // accounts/123
        public string $konumAdi,      // locations/456
        public string $baslik,
        public ?string $adres = null,
        public ?string $yorumLinki = null,
    ) {}

    /** @return array<string, string|null> */
    public function dizi(): array
    {
        return get_object_vars($this);
    }
}
