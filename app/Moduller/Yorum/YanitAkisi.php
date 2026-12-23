<?php

namespace App\Moduller\Yorum;

use App\Models\User;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\EkipBildirimi;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Yorum\Contracts\YanitYazari;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\YanitTaslagi;
use App\Moduller\Yorum\Models\Yorum;
use Illuminate\Support\Facades\DB;

/**
 * Yanıt akışı. Kural: hiçbir yanıt onaysız yayınlanmaz.
 * taslakHazirla → (işletme ya da ekip) onayla → Google'a gönder → yanitlandi
 *                                     ↘ ekibeBirak → ekip onaylar
 */
class YanitAkisi
{
    public const AZAMI_UZUNLUK = 4000;

    public function __construct(private YanitYazari $yazar, private GoogleIstemcisi $google) {}

    public function taslakHazirla(Yorum $yorum, ?User $isteyen = null): YanitTaslagi
    {
        if ($yorum->durum === YorumDurumu::Yanitlandi) {
            throw new YorumKuralHatasi('Bu yorum zaten yanıtlanmış.');
        }

        $metin = $this->yazar->yaz($yorum);

        return DB::transaction(function () use ($yorum, $metin, $isteyen) {
            $yorum->taslaklar()->where('durum', 'bekliyor')->update(['durum' => 'eskidi']);
            $taslak = $yorum->taslaklar()->create([
                'metin' => $metin,
                'kaynak' => $this->yazar->kaynak(),
                'olusturan_id' => $isteyen?->id,
            ]);
            if ($yorum->durum === YorumDurumu::Yeni || $yorum->durum === YorumDurumu::YayinHatasi) {
                $yorum->update(['durum' => YorumDurumu::OnayBekliyor]);
            }

            return $taslak;
        });
    }

    /** Onayla ve Google'a gönder. $metin verilirse taslak düzenlenmiş sayılır. */
    public function onayla(Yorum $yorum, User $onaylayan, ?string $metin = null): void
    {
        if (! $onaylayan->onaylayabilir($yorum->team)) {
            throw new YorumKuralHatasi('Yanıtları yalnızca işletme sahibi, işletme yöneticisi veya ekibimiz onaylayabilir.');
        }
        if ($yorum->durum === YorumDurumu::Yanitlandi) {
            throw new YorumKuralHatasi('Bu yorum zaten yanıtlanmış.');
        }

        $taslak = $yorum->taslak;
        $metin = trim((string) ($metin ?? $taslak?->metin));
        if ($metin === '') {
            throw new YorumKuralHatasi('Yanıt metni boş olamaz.');
        }
        if (mb_strlen($metin) > self::AZAMI_UZUNLUK) {
            throw new YorumKuralHatasi('Yanıt en fazla '.self::AZAMI_UZUNLUK.' karakter olabilir.');
        }

        if (! $taslak || $taslak->metin !== $metin) {
            $yorum->taslaklar()->where('durum', 'bekliyor')->update(['durum' => 'eskidi']);
            $taslak = $yorum->taslaklar()->create(['metin' => $metin, 'kaynak' => 'elle', 'olusturan_id' => $onaylayan->id]);
            DenetimKaydi::yaz('yanit.duzenlendi', $yorum);
        }

        $taslak->update(['durum' => 'onaylandi', 'onaylayan_id' => $onaylayan->id, 'onaylandi_at' => now(), 'hata' => null]);
        DenetimKaydi::yaz('yanit.onaylandi', $yorum, ayrinti: ['taslak' => $taslak->id]);

        $baglanti = $yorum->team->googleBaglantisi;
        try {
            if (! $baglanti?->hazirMi()) {
                throw new GoogleHatasi('Google profili bağlı değil.');
            }
            $this->google->yanitla($baglanti, $yorum->google_adi, $metin);
        } catch (GoogleHatasi $e) {
            $taslak->update(['hata' => $e->getMessage()]);
            $yorum->update(['durum' => YorumDurumu::YayinHatasi]);
            $baglanti?->hataKaydet($e->getMessage(), $e->yetkiSorunu);
            throw new YorumKuralHatasi('Yanıt onaylandı ama Google’a gönderilemedi: '.$e->getMessage().' Ekibimiz tekrar deneyecek.');
        }

        $taslak->update(['yayinlandi_at' => now()]);
        $yorum->update(['durum' => YorumDurumu::Yanitlandi, 'yanit_metni' => $metin, 'yanit_tarihi' => now()]);
        DenetimKaydi::yaz('yanit.yayinlandi', $yorum);
    }

    public function ekibeBirak(Yorum $yorum, User $kullanici, ?string $not = null): void
    {
        if ($yorum->durum === YorumDurumu::Yanitlandi) {
            throw new YorumKuralHatasi('Bu yorum zaten yanıtlanmış.');
        }
        $yorum->update(['durum' => YorumDurumu::Ekipte]);
        DenetimKaydi::yaz('yanit.ekibe_birakildi', $yorum, ayrinti: array_filter(['not' => $not]));

        Alicilar::ekibe(new EkipBildirimi(
            "Yorum ekibe bırakıldı · {$yorum->team->name}",
            array_filter([
                "{$kullanici->name} bir yorumun yanıtını ekibe bıraktı.",
                "**{$yorum->puan}★ ".($yorum->yazar_adi ?: 'Google kullanıcısı').':** '.($yorum->metin ?: '(yalnızca puan)'),
                $not ? "**Not:** {$not}" : null,
            ]),
            url(config('site.admin_yolu').'/yorumlar/'.$yorum->id),
        ));
    }
}
