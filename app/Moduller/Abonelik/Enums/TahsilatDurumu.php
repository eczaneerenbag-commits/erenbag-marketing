<?php

namespace App\Moduller\Abonelik\Enums;

enum TahsilatDurumu: string
{
    case Bekliyor = 'bekliyor';
    case Odendi = 'odendi';
    case Gecikti = 'gecikti';
    case Iptal = 'iptal';

    public function etiket(): string
    {
        return match ($this) {
            self::Bekliyor => 'Bekliyor',
            self::Odendi => 'Ödendi',
            self::Gecikti => 'Gecikti',
            self::Iptal => 'İptal',
        };
    }

    public function renk(): string
    {
        return match ($this) {
            self::Bekliyor => 'warning',
            self::Odendi => 'success',
            self::Gecikti => 'danger',
            self::Iptal => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
