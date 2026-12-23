<?php

namespace App\Moduller\Yorum\Enums;

enum YorumDurumu: string
{
    case Yeni = 'yeni';                 // Google'dan geldi, taslak hazırlanıyor
    case OnayBekliyor = 'onay_bekliyor'; // taslak hazır, işletme onayı bekleniyor
    case Ekipte = 'ekipte';             // işletme ekibe bıraktı ya da kötü yorum süresinde yanıtlanmadı
    case YayinHatasi = 'yayin_hatasi';  // onaylandı ama Google'a gönderilemedi
    case Yanitlandi = 'yanitlandi';

    public function etiket(): string
    {
        return match ($this) {
            self::Yeni => 'Taslak hazırlanıyor',
            self::OnayBekliyor => 'Onay bekliyor',
            self::Ekipte => 'Ekipte',
            self::YayinHatasi => 'Gönderilemedi',
            self::Yanitlandi => 'Yanıtlandı',
        };
    }

    public function renk(): string
    {
        return match ($this) {
            self::Yeni => 'gray',
            self::OnayBekliyor => 'warning',
            self::Ekipte => 'info',
            self::YayinHatasi => 'danger',
            self::Yanitlandi => 'success',
        };
    }

    /**
     * Yanıt bekleyen durumlar
     *
     * @return list<self>
     */
    public static function acik(): array
    {
        return [self::Yeni, self::OnayBekliyor, self::Ekipte, self::YayinHatasi];
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
