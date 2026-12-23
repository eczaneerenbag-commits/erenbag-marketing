<?php

namespace App\Moduller\Google\Contracts;

use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Google\Veri\GoogleKonum;
use App\Moduller\Google\Veri\GoogleYorum;
use App\Moduller\Google\Veri\PerformansGunu;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use Carbon\CarbonInterface;

/**
 * Google İşletme Profili ile konuşan sürücü. .env GOOGLE_SURUCU=google (gerçek API) | sahte (örnek veriler).
 * Hata durumunda GoogleHatasi fırlatır.
 */
interface GoogleIstemcisi
{
    /** @return list<GoogleKonum> Bağlanan Google hesabının yönettiği konumlar */
    public function konumlar(GoogleBaglantisi $baglanti): array;

    /** @return list<GoogleYorum> Seçili konumun yorumları (yeniden eskiye) */
    public function yorumlar(GoogleBaglantisi $baglanti): array;

    public function yanitla(GoogleBaglantisi $baglanti, string $yorumAdi, string $metin): void;

    /** @return string Google'daki gönderi adı */
    public function gonderiPaylas(GoogleBaglantisi $baglanti, Gonderi $gonderi): string;

    /** @return string Google'daki medya adı */
    public function fotografYukle(GoogleBaglantisi $baglanti, Fotograf $fotograf): string;

    /** @return list<PerformansGunu> */
    public function performans(GoogleBaglantisi $baglanti, CarbonInterface $baslangic, CarbonInterface $bitis): array;
}
