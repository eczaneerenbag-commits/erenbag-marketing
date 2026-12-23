<?php

namespace App\Moduller\Icerik\Enums;

enum IcerikDurumu: string
{
    case OnayBekliyor = 'onay_bekliyor'; // ekip hazırladı, işletme onayı bekleniyor
    case Planlandi = 'planlandi';        // onaylı, planlanan saatte yayınlanacak
    case Yayinlandi = 'yayinlandi';
    case Hata = 'hata';
    case Reddedildi = 'reddedildi';

    public function etiket(): string
    {
        return match ($this) {
            self::OnayBekliyor => 'Onay bekliyor',
            self::Planlandi => 'Planlandı',
            self::Yayinlandi => 'Yayınlandı',
            self::Hata => 'Gönderilemedi',
            self::Reddedildi => 'Reddedildi',
        };
    }

    public function renk(): string
    {
        return match ($this) {
            self::OnayBekliyor => 'warning',
            self::Planlandi => 'info',
            self::Yayinlandi => 'success',
            self::Hata => 'danger',
            self::Reddedildi => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
