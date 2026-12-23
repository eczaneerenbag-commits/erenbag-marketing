<?php

namespace App\Moduller\Abonelik\Enums;

/** Paketler fiyatsızdır (teklif usulü); tutar abonelik kaydında işletmeye özel tutulur. */
enum Paket: string
{
    case Baslangic = 'baslangic';
    case Profesyonel = 'profesyonel';
    case IsletmeSite = 'isletme_site';

    public function etiket(): string
    {
        return config('site.paketler')[$this->value];
    }

    /** @return list<string> */
    public function kapsam(): array
    {
        return match ($this) {
            self::Baslangic => ['Profil kurulumu ve düzeltme', 'Yorum takibi ve kötü yorum uyarısı', 'Bağbot yanıt taslakları', 'Aylık rapor'],
            self::Profesyonel => ['Başlangıç paketindeki her şey', 'Haftalık gönderi ve fotoğraf', '08:30 günlük özet + anlık uyarı e-postası', 'Rakip takibi, haftalık rapor'],
            self::IsletmeSite => ['Profesyonel paketindeki her şey', 'Hızlı tanıtım sitesi ve alan adı', 'Online randevu düzeni', 'Yerinde fotoğraf çekimi'],
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->etiket()])->all();
    }
}
