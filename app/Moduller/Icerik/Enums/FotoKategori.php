<?php

namespace App\Moduller\Icerik\Enums;

enum FotoKategori: string
{
    case DisMekan = 'dis_mekan';
    case IcMekan = 'ic_mekan';
    case Urun = 'urun';
    case Ekip = 'ekip';
    case Diger = 'diger';

    public function etiket(): string
    {
        return match ($this) {
            self::DisMekan => 'Dış mekân',
            self::IcMekan => 'İç mekân',
            self::Urun => 'Ürün / hizmet',
            self::Ekip => 'Ekip',
            self::Diger => 'Diğer',
        };
    }

    public function googleKategorisi(): string
    {
        return match ($this) {
            self::DisMekan => 'EXTERIOR',
            self::IcMekan => 'INTERIOR',
            self::Urun => 'PRODUCT',
            self::Ekip => 'TEAMS',
            self::Diger => 'ADDITIONAL',
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
