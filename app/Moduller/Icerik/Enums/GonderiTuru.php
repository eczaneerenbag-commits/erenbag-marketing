<?php

namespace App\Moduller\Icerik\Enums;

enum GonderiTuru: string
{
    case Guncelleme = 'guncelleme';
    case Teklif = 'teklif';
    case Etkinlik = 'etkinlik';

    public function etiket(): string
    {
        return match ($this) {
            self::Guncelleme => 'Duyuru / güncelleme',
            self::Teklif => 'Kampanya',
            self::Etkinlik => 'Etkinlik',
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }

    /**
     * Google gönderi düğmeleri
     *
     * @return array<string, string>
     */
    public static function eylemler(): array
    {
        return ['LEARN_MORE' => 'Daha fazla bilgi', 'CALL' => 'Hemen ara', 'BOOK' => 'Randevu al', 'ORDER' => 'Sipariş ver'];
    }
}
