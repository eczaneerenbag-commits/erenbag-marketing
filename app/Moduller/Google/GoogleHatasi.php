<?php

namespace App\Moduller\Google;

use RuntimeException;

/** Google API çağrısı başarısız (yetki, kota, ağ). Mesaj kullanıcıya gösterilebilir. */
class GoogleHatasi extends RuntimeException
{
    public bool $yetkiSorunu = false;

    public static function yetki(string $mesaj = 'Google bağlantısının yetkisi kalkmış. Panelden yeniden bağlanman gerekiyor.'): self
    {
        $e = new self($mesaj);
        $e->yetkiSorunu = true;

        return $e;
    }
}
