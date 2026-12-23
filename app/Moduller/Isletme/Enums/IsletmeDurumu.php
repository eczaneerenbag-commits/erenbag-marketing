<?php

namespace App\Moduller\Isletme\Enums;

enum IsletmeDurumu: string
{
    case Kurulum = 'kurulum';
    case Aktif = 'aktif';
    case Duraklatildi = 'duraklatildi';
    case Ayrildi = 'ayrildi';

    public function etiket(): string
    {
        return match ($this) {
            self::Kurulum => 'Kurulumda',
            self::Aktif => 'Aktif',
            self::Duraklatildi => 'Duraklatıldı',
            self::Ayrildi => 'Ayrıldı',
        };
    }

    public function renk(): string
    {
        return match ($this) {
            self::Kurulum => 'warning',
            self::Aktif => 'success',
            self::Duraklatildi => 'gray',
            self::Ayrildi => 'danger',
        };
    }

    /** Bağbot bu işletmede çalışsın mı? (yorum çekme, e-postalar) */
    public function izleniyor(): bool
    {
        return in_array($this, [self::Kurulum, self::Aktif], true);
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
