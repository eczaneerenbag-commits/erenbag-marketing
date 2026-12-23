<?php

namespace App\Moduller\Rapor;

use App\Models\Team;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;

/** Haftalık rapor PDF'i (2 sayfa): özet kartları, günlük grafik, yorumlar, öneriler. */
class RaporPdf
{
    public function __construct(private DonemOzeti $ozet, private ProfilSagligi $saglik) {}

    public function olustur(Team $isletme, CarbonInterface $baslangic, CarbonInterface $bitis): string
    {
        return Pdf::loadView('pdf.haftalik-rapor', [
            'isletme' => $isletme,
            'ozet' => $this->ozet->hesapla($isletme, $baslangic, $bitis),
            'saglik' => $this->saglik->hesapla($isletme),
            'yorumlar' => $isletme->yorumlar()->whereBetween('yorum_tarihi', [$baslangic->startOfDay(), $bitis->endOfDay()])
                ->latest('yorum_tarihi')->limit(6)->get(),
        ])->setPaper('a4')->output();
    }

    public function dosyaAdi(Team $isletme, CarbonInterface $bitis): string
    {
        return 'Bagbot-Haftalik-Rapor-'.str($isletme->name)->slug().'-'.$bitis->format('Y-m-d').'.pdf';
    }
}
