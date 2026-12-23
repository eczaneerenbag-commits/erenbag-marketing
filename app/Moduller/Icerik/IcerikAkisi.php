<?php

namespace App\Moduller\Icerik;

use App\Models\Team;
use App\Models\User;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use Illuminate\Http\UploadedFile;

/**
 * Gönderi ve fotoğraf akışı. Kural: işletmenin onayı olmadan Google'a gitmez.
 * - Gelen dosya: panelde UploadedFile, yönetim panelinde (Filament) public diskteki yol.
 * - İşletme sahibi / yöneticisi oluşturursa onaylı sayılır → planlandı.
 * - Ekip oluşturursa → onay bekliyor; işletme panelden onaylar ya da reddeder.
 * - Planlanan saat gelince bagbot:icerik-yayinla Google'a gönderir.
 */
class IcerikAkisi
{
    public function __construct(private GoogleIstemcisi $google) {}

    /** @param array{tur: string, baslik?: ?string, metin: string, eylem?: ?string, eylem_linki?: ?string, planlanan_at?: mixed} $veri */
    public function gonderiOlustur(Team $isletme, User $olusturan, array $veri, UploadedFile|string|null $gorsel = null): Gonderi
    {
        $isletmeOnayli = $this->isletmeAdinaOnaylayabilir($olusturan, $isletme);

        $gonderi = $isletme->gonderiler()->create([
            ...$veri,
            'gorsel_yolu' => $gorsel instanceof UploadedFile ? $gorsel->store("icerik/{$isletme->id}", 'public') : $gorsel,
            'durum' => $isletmeOnayli ? IcerikDurumu::Planlandi : IcerikDurumu::OnayBekliyor,
            'olusturan_id' => $olusturan->id,
            'onaylayan_id' => $isletmeOnayli ? $olusturan->id : null,
            'onaylandi_at' => $isletmeOnayli ? now() : null,
        ]);

        if ($isletmeOnayli) {
            DenetimKaydi::yaz('gonderi.onaylandi', $gonderi);
        }

        return $gonderi;
    }

    public function fotografEkle(Team $isletme, User $yukleyen, UploadedFile|string $dosya, string $kategori, ?string $aciklama, mixed $planlanan = null): Fotograf
    {
        $isletmeOnayli = $this->isletmeAdinaOnaylayabilir($yukleyen, $isletme);

        $foto = $isletme->fotograflar()->create([
            'yol' => $dosya instanceof UploadedFile ? $dosya->store("icerik/{$isletme->id}", 'public') : $dosya,
            'kategori' => $kategori,
            'aciklama' => $aciklama,
            'planlanan_at' => $planlanan,
            'durum' => $isletmeOnayli ? IcerikDurumu::Planlandi : IcerikDurumu::OnayBekliyor,
            'yukleyen_id' => $yukleyen->id,
            'onaylayan_id' => $isletmeOnayli ? $yukleyen->id : null,
            'onaylandi_at' => $isletmeOnayli ? now() : null,
        ]);

        if ($isletmeOnayli) {
            DenetimKaydi::yaz('fotograf.onaylandi', $foto);
        }

        return $foto;
    }

    public function onayla(Gonderi|Fotograf $icerik, User $onaylayan): void
    {
        $this->yetki($onaylayan, $icerik->team);
        if ($icerik->durum !== IcerikDurumu::OnayBekliyor) {
            throw new IcerikKuralHatasi('Bu içerik onay beklemiyor.');
        }
        $icerik->update(['durum' => IcerikDurumu::Planlandi, 'onaylayan_id' => $onaylayan->id, 'onaylandi_at' => now(), 'hata' => null]);
        DenetimKaydi::yaz($this->tur($icerik).'.onaylandi', $icerik);
    }

    public function reddet(Gonderi|Fotograf $icerik, User $kullanici): void
    {
        $this->yetki($kullanici, $icerik->team);
        if (! in_array($icerik->durum, [IcerikDurumu::OnayBekliyor, IcerikDurumu::Planlandi, IcerikDurumu::Hata], true)) {
            throw new IcerikKuralHatasi('Yayınlanmış içerik geri alınamaz; Google profilinden kaldırılmalı.');
        }
        $icerik->update(['durum' => IcerikDurumu::Reddedildi]);
        DenetimKaydi::yaz($this->tur($icerik).'.reddedildi', $icerik);
    }

    /** Planlı içeriği Google'a gönderir. Başarıysa true. */
    public function yayinla(Gonderi|Fotograf $icerik): bool
    {
        if (! in_array($icerik->durum, [IcerikDurumu::Planlandi, IcerikDurumu::Hata], true) || ! $icerik->onaylandi_at) {
            throw new IcerikKuralHatasi('Onaylanmamış içerik yayınlanamaz.');
        }

        $baglanti = $icerik->team->googleBaglantisi;
        try {
            if (! $baglanti?->hazirMi()) {
                throw new GoogleHatasi('Google profili bağlı değil.');
            }
            $ad = $icerik instanceof Gonderi
                ? $this->google->gonderiPaylas($baglanti, $icerik)
                : $this->google->fotografYukle($baglanti, $icerik);
        } catch (GoogleHatasi $e) {
            $icerik->update(['durum' => IcerikDurumu::Hata, 'hata' => mb_substr($e->getMessage(), 0, 500)]);
            $baglanti?->hataKaydet($e->getMessage(), $e->yetkiSorunu);

            return false;
        }

        $icerik->update(['durum' => IcerikDurumu::Yayinlandi, 'google_adi' => $ad, 'yayinlandi_at' => now(), 'hata' => null]);
        DenetimKaydi::yaz($this->tur($icerik).'.yayinlandi', $icerik);

        return true;
    }

    /** Ekip üyesi işletme adına onay veremez; işletme sahibi / yöneticisi verir. */
    private function isletmeAdinaOnaylayabilir(User $kullanici, Team $isletme): bool
    {
        return $kullanici->belongsToTeam($isletme) && $kullanici->onaylayabilir($isletme);
    }

    private function yetki(User $kullanici, Team $isletme): void
    {
        if (! $this->isletmeAdinaOnaylayabilir($kullanici, $isletme)) {
            throw new IcerikKuralHatasi('İçeriği yalnızca işletme sahibi veya işletme yöneticisi onaylayabilir.');
        }
    }

    private function tur(Gonderi|Fotograf $icerik): string
    {
        return $icerik instanceof Gonderi ? 'gonderi' : 'fotograf';
    }
}
