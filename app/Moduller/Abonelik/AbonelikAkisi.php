<?php

namespace App\Moduller\Abonelik;

use App\Models\Team;
use App\Moduller\Abonelik\Enums\AbonelikDurumu;
use App\Moduller\Abonelik\Enums\Paket;
use App\Moduller\Abonelik\Enums\TahsilatDurumu;
use App\Moduller\Abonelik\Models\Abonelik;
use App\Moduller\Abonelik\Models\Tahsilat;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\EkipBildirimi;
use App\Moduller\Bildirim\Bildirimler\OdemeHatirlatmasi;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Site\Models\Ayar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Abonelik ve tahsilat akışı (havale öncelikli; kart sürücüsü sonra eklenecek).
 * - Yeni abonelik → ilk dönemin tahsilatı (ödeme bekliyor).
 * - Ödeme işaretlenince abonelik aktif, sonraki ödeme tarihi ilerler.
 * - Günlük kontrol: yaklaşan dönemlere tahsilat açar, 3 gün kala ve gecikince hatırlatır.
 */
class AbonelikAkisi
{
    public function baslat(Team $isletme, Paket $paket, string $donem, float $tutar, string $yontem = 'havale', ?CarbonImmutable $baslangic = null, ?string $not = null): Abonelik
    {
        $baslangic ??= CarbonImmutable::today();

        return DB::transaction(function () use ($isletme, $paket, $donem, $tutar, $yontem, $baslangic, $not) {
            $isletme->abonelik()->where('durum', '!=', AbonelikDurumu::Iptal)
                ->update(['durum' => AbonelikDurumu::Iptal, 'iptal_at' => now()]);

            $abonelik = Abonelik::create([
                'team_id' => $isletme->id,
                'paket' => $paket,
                'donem' => $donem,
                'tutar' => $tutar,
                'odeme_yontemi' => $yontem,
                'baslangic' => $baslangic,
                'sonraki_odeme' => $baslangic,
                'durum' => AbonelikDurumu::OdemeBekliyor,
                // Yıllık peşin ödemede Google + Instagram stant seti hediye
                'stand_hediye' => $donem === 'yillik',
                'notlar' => $not,
            ]);
            $this->tahsilatAc($abonelik, $baslangic);

            return $abonelik;
        });
    }

    public function tahsilatAc(Abonelik $abonelik, CarbonImmutable $donemBaslangic): Tahsilat
    {
        $bitis = ($abonelik->donem === 'yillik' ? $donemBaslangic->addYear() : $donemBaslangic->addMonth())->subDay();

        return Tahsilat::firstOrCreate(
            ['abonelik_id' => $abonelik->id, 'donem_baslangic' => $donemBaslangic->toDateString()],
            [
                'team_id' => $abonelik->team_id,
                'donem_bitis' => $bitis,
                'tutar' => $abonelik->tutar,
                'son_odeme_tarihi' => $donemBaslangic->addDays((int) Ayar::al('odeme.vade_gun', 7)),
                'durum' => TahsilatDurumu::Bekliyor,
                'yontem' => $abonelik->odeme_yontemi,
            ],
        );
    }

    public function odendi(Tahsilat $tahsilat, ?string $faturaNo = null, ?string $yontem = null): void
    {
        DB::transaction(function () use ($tahsilat, $faturaNo, $yontem) {
            $tahsilat->update([
                'durum' => TahsilatDurumu::Odendi,
                'odendi_at' => now(),
                'fatura_no' => $faturaNo ?? $tahsilat->fatura_no,
                'yontem' => $yontem ?? $tahsilat->yontem,
            ]);

            $abonelik = $tahsilat->abonelik;
            $acik = $abonelik->tahsilatlar()->whereIn('durum', [TahsilatDurumu::Bekliyor, TahsilatDurumu::Gecikti])->exists();
            $abonelik->update([
                'durum' => $acik ? AbonelikDurumu::OdemeBekliyor : AbonelikDurumu::Aktif,
                'sonraki_odeme' => max($abonelik->sonraki_odeme?->toDateString(), $tahsilat->donem_bitis->addDay()->toDateString()),
            ]);
            DenetimKaydi::yaz('tahsilat.odendi', $tahsilat, ayrinti: ['tutar' => (float) $tahsilat->tutar, 'fatura' => $faturaNo]);
        });
    }

    public function iptal(Abonelik $abonelik): void
    {
        $abonelik->update(['durum' => AbonelikDurumu::Iptal, 'iptal_at' => now()]);
        $abonelik->tahsilatlar()->where('durum', TahsilatDurumu::Bekliyor)->update(['durum' => TahsilatDurumu::Iptal]);
    }

    /**
     * Günlük kontrol.
     *
     * @return array{acilan: int, hatirlatilan: int, geciken: int}
     */
    public function gunlukKontrol(): array
    {
        $sayac = ['acilan' => 0, 'hatirlatilan' => 0, 'geciken' => 0];
        $bugun = CarbonImmutable::today();

        // 1) 7 gün içinde yeni dönemi başlayacak aboneliklere tahsilat aç
        Abonelik::whereIn('durum', [AbonelikDurumu::Aktif, AbonelikDurumu::OdemeBekliyor])
            ->whereNotNull('sonraki_odeme')->whereDate('sonraki_odeme', '<=', $bugun->addDays(7))
            ->each(function (Abonelik $a) use (&$sayac) {
                $t = $this->tahsilatAc($a, CarbonImmutable::parse($a->sonraki_odeme));
                $sayac['acilan'] += (int) $t->wasRecentlyCreated;
            });

        // 2) Son ödeme tarihine 3 gün kala hatırlatma (bir kez)
        Tahsilat::with('team')->where('durum', TahsilatDurumu::Bekliyor)->whereNull('hatirlatma_at')
            ->whereDate('son_odeme_tarihi', '<=', $bugun->addDays(3))
            ->each(function (Tahsilat $t) use (&$sayac) {
                Notification::send(Alicilar::isletme($t->team), new OdemeHatirlatmasi($t));
                $t->update(['hatirlatma_at' => now()]);
                $sayac['hatirlatilan']++;
            });

        // 3) Vadesi geçenler: gecikti + ekibe bildir + işletmeye ikinci hatırlatma
        Tahsilat::with(['team', 'abonelik'])->where('durum', TahsilatDurumu::Bekliyor)
            ->whereDate('son_odeme_tarihi', '<', $bugun)
            ->each(function (Tahsilat $t) use (&$sayac) {
                $t->update(['durum' => TahsilatDurumu::Gecikti]);
                $t->abonelik->update(['durum' => AbonelikDurumu::Gecikmede]);
                Notification::send(Alicilar::isletme($t->team), new OdemeHatirlatmasi($t, gecikti: true));
                Alicilar::ekibe(new EkipBildirimi(
                    "Ödeme gecikti · {$t->team->name}",
                    ['**Tutar:** '.number_format((float) $t->tutar, 2, ',', '.').' ₺', '**Son ödeme:** '.$t->son_odeme_tarihi->format('d.m.Y'), 'İşletme telefonu: '.($t->team->telefon ?: '—')],
                    url(config('site.admin_yolu').'/tahsilatlar'),
                ));
                $sayac['geciken']++;
            });

        return $sayac;
    }
}
