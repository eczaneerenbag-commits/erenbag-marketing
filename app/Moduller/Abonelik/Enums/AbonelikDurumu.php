<?php

namespace App\Moduller\Abonelik\Enums;

enum AbonelikDurumu: string
{
    case Aktif = 'aktif';
    case OdemeBekliyor = 'odeme_bekliyor';
    case Gecikmede = 'gecikmede';
    case Iptal = 'iptal';

    public function etiket(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::OdemeBekliyor => 'Ödeme bekliyor',
            self::Gecikmede => 'Ödeme gecikti',
            self::Iptal => 'İptal',
        };
    }

    public function renk(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::OdemeBekliyor => 'warning',
            self::Gecikmede => 'danger',
            self::Iptal => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
