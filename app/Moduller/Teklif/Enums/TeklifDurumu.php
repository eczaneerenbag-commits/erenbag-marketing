<?php

namespace App\Moduller\Teklif\Enums;

enum TeklifDurumu: string
{
    case Yeni = 'yeni';
    case Arandi = 'arandi';
    case TeklifVerildi = 'teklif_verildi';
    case Kazanildi = 'kazanildi';
    case Kaybedildi = 'kaybedildi';

    public function etiket(): string
    {
        return match ($this) {
            self::Yeni => 'Yeni',
            self::Arandi => 'Arandı',
            self::TeklifVerildi => 'Teklif verildi',
            self::Kazanildi => 'Müşteri oldu',
            self::Kaybedildi => 'Olmadı',
        };
    }

    public function renk(): string
    {
        return match ($this) {
            self::Yeni => 'warning',
            self::Arandi => 'info',
            self::TeklifVerildi => 'primary',
            self::Kazanildi => 'success',
            self::Kaybedildi => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function secenekler(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->etiket()])->all();
    }
}
