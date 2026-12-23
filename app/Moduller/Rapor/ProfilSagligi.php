<?php

namespace App\Moduller\Rapor;

use App\Models\Team;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Yorum\Enums\YorumDurumu;

/**
 * Profil sağlığı puanı (0–100): Bağbot'un gördüğü verilerle basit bir kontrol listesi.
 * Google'ın kendi sıralama puanı değildir; eksikleri göstermek içindir.
 */
class ProfilSagligi
{
    /** @return array{puan: int, maddeler: list<array{ad: string, tamam: bool, oneri: string, agirlik: int}>} */
    public function hesapla(Team $isletme): array
    {
        $yorumSayisi = $isletme->yorumlar()->count();
        $yanitli = $isletme->yorumlar()->where('durum', YorumDurumu::Yanitlandi)->count();
        $sonFoto = $isletme->fotograflar()->where('durum', IcerikDurumu::Yayinlandi)->max('yayinlandi_at');
        $sonGonderi = $isletme->gonderiler()->where('durum', IcerikDurumu::Yayinlandi)->max('yayinlandi_at');

        $maddeler = [
            ['ad' => 'Google profili bağlı', 'tamam' => (bool) $isletme->googleBaglantisi?->hazirMi(), 'oneri' => 'Ayarlar’dan Google profilini bağla.', 'agirlik' => 20],
            ['ad' => 'İletişim bilgileri tam', 'tamam' => filled($isletme->telefon) && filled($isletme->adres), 'oneri' => 'Telefon ve adres bilgisini ekle.', 'agirlik' => 10],
            ['ad' => 'Yorumların en az %90’ı yanıtlı', 'tamam' => $yorumSayisi > 0 && $yanitli / $yorumSayisi >= 0.9, 'oneri' => 'Onay bekleyen taslakları onayla.', 'agirlik' => 25],
            ['ad' => 'Son 30 günde fotoğraf', 'tamam' => $sonFoto && now()->diffInDays($sonFoto, true) <= 30, 'oneri' => 'Yeni fotoğraf yükle ya da çekim planla.', 'agirlik' => 15],
            ['ad' => 'Son 14 günde gönderi', 'tamam' => $sonGonderi && now()->diffInDays($sonGonderi, true) <= 14, 'oneri' => 'Bir duyuru ya da kampanya gönderisi paylaş.', 'agirlik' => 15],
            ['ad' => 'Yorum toplama standı', 'tamam' => $isletme->kisaLinkler()->where('aktif', true)->exists(), 'oneri' => 'Google yorum linkiyle bir QR / NFC standı oluştur.', 'agirlik' => 15],
        ];

        return [
            'puan' => collect($maddeler)->where('tamam', true)->sum('agirlik'),
            'maddeler' => $maddeler,
        ];
    }
}
