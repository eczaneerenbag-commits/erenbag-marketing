<?php

namespace App\Moduller\Yorum;

use App\Models\Team;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\KotuYorumUyarisi;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Google\Veri\GoogleYorum;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Isler\TaslakHazirla;
use App\Moduller\Yorum\Models\Yorum;

/**
 * Google'dan yorumları çeker ve yerel kayıtla eşler.
 * - Yeni ve yanıtsız yorum → durum "yeni", taslak işi kuyruğa girer.
 * - Google'da yanıtı olan yorum → "yanitlandi" (başka yerden yanıtlanmış olabilir).
 * - Son 48 saatte gelen kötü yorum → taslak hazırlanınca anlık uyarı e-postası (bir kez).
 */
class YorumSenkronu
{
    public function __construct(private GoogleIstemcisi $google) {}

    /** @return array{yeni: int, guncellenen: int} */
    public function senkronla(Team $isletme): array
    {
        $baglanti = $isletme->googleBaglantisi;
        if (! $baglanti?->hazirMi()) {
            return ['yeni' => 0, 'guncellenen' => 0];
        }

        try {
            $yorumlar = $this->google->yorumlar($baglanti);
        } catch (GoogleHatasi $e) {
            $baglanti->hataKaydet($e->getMessage(), $e->yetkiSorunu);
            throw $e;
        }

        $sayac = ['yeni' => 0, 'guncellenen' => 0];
        foreach ($yorumlar as $g) {
            $sayac[$this->esle($isletme, $g)]++;
        }

        $baglanti->forceFill(['son_senkron_at' => now(), 'son_hata' => null, 'durum' => 'bagli'])->save();

        return $sayac;
    }

    /** @return 'yeni'|'guncellenen' */
    private function esle(Team $isletme, GoogleYorum $g): string
    {
        $yorum = Yorum::firstWhere('google_adi', $g->adi);
        $yeni = $yorum === null;
        $yorum ??= new Yorum(['team_id' => $isletme->id, 'google_adi' => $g->adi]);

        $yorum->fill([
            'yazar_adi' => $g->yazarAdi,
            'yazar_foto' => $g->yazarFoto,
            'puan' => $g->puan,
            'metin' => $g->metin,
            'yorum_tarihi' => $g->tarih,
            'yanit_metni' => $g->yanitMetni,
            'yanit_tarihi' => $g->yanitTarihi,
        ]);

        if ($g->yanitMetni) {
            $yorum->durum = YorumDurumu::Yanitlandi;
        } elseif ($yeni || $yorum->durum === YorumDurumu::Yanitlandi) {
            // Yeni yorum ya da Google'da yanıtı silinmiş / yorum değiştirilmiş
            $yorum->durum = YorumDurumu::Yeni;
        }

        $taslakGerekli = $yorum->durum === YorumDurumu::Yeni && ($yeni || $yorum->isDirty(['metin', 'puan', 'durum']));
        $yorum->save();

        if ($taslakGerekli) {
            TaslakHazirla::dispatch($yorum->id, uyar: $this->uyarilmali($yorum));
        }

        return $yeni ? 'yeni' : 'guncellenen';
    }

    private function uyarilmali(Yorum $yorum): bool
    {
        return $yorum->kotuMu() && $yorum->uyari_gonderildi_at === null && $yorum->yorum_tarihi->isAfter(now()->subHours(48));
    }

    /** Taslak hazırlandıktan sonra çağrılır: anlık uyarı (yalnız bir kez). */
    public static function uyar(Yorum $yorum): void
    {
        if ($yorum->uyari_gonderildi_at !== null) {
            return;
        }
        $yorum->forceFill(['uyari_gonderildi_at' => now()])->save();
        Alicilar::isletmeye($yorum->team, new KotuYorumUyarisi($yorum), 'anlik');
    }
}
