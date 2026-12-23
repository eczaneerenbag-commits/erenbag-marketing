<?php

namespace Database\Seeders;

use App\Models\User;
use App\Moduller\Abonelik\AbonelikAkisi;
use App\Moduller\Abonelik\Enums\Paket;
use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Icerik\Enums\GonderiTuru;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Isletme\IsletmeKurulumu;
use App\Moduller\Rapor\PerformansSenkronu;
use App\Moduller\Teklif\Models\TeklifTalebi;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Yerel demo verisi (GOOGLE_SURUCU=sahte): yönetici, ekip, örnek işletme + sahibi, yorumlar, içerik, stand, abonelik.
 * Giriş: sahip@ornek.test / parola · yonetici@ornek.test / parola
 */
class DemoSeeder extends Seeder
{
    public function run(IsletmeKurulumu $kurulum, YorumSenkronu $yorumlar, PerformansSenkronu $performans, AbonelikAkisi $abonelik): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder canlıda çalıştırılmaz.');
        }
        $this->call(YasalMetinSeeder::class);

        User::forceCreate(['name' => 'Yönetici', 'email' => 'yonetici@ornek.test', 'password' => Hash::make('parola'), 'email_verified_at' => now(), 'is_admin' => true]);
        User::forceCreate(['name' => 'Ekip Üyesi', 'email' => 'ekip@ornek.test', 'password' => Hash::make('parola'), 'email_verified_at' => now(), 'is_ekip' => true]);

        $isletme = $kurulum->olustur([
            'name' => 'Erenbağ Eczanesi', 'sektor' => 'saglik', 'durum' => IsletmeDurumu::Aktif,
            'telefon' => '0272 000 00 00', 'adres' => 'Hükümet Cd. No: 1', 'ilce' => 'Sandıklı', 'il' => 'Afyonkarahisar',
            'instagram' => 'erenbageczanesi', 'yanit_imzasi' => 'Erenbağ Eczanesi ekibi',
        ], ['ad' => 'Demo Sahip', 'eposta' => 'sahip@ornek.test']);
        User::where('email', 'sahip@ornek.test')->update(['password' => Hash::make('parola')]);

        $ikinci = $kurulum->olustur(['name' => 'Erenbağ Optik', 'sektor' => 'saglik', 'durum' => IsletmeDurumu::Kurulum, 'ilce' => 'Sandıklı'], ['ad' => 'Demo Sahip', 'eposta' => 'sahip@ornek.test']);

        foreach ([$isletme, $ikinci] as $i) {
            GoogleBaglantisi::create([
                'team_id' => $i->id, 'google_eposta' => 'ornek@isletme.com', 'access_token' => 'sahte', 'refresh_token' => 'sahte',
                'token_bitis_at' => now()->addYear(), 'hesap_adi' => 'accounts/100'.$i->id, 'konum_adi' => 'locations/200'.$i->id,
                'konum_basligi' => $i->name, 'durum' => 'bagli',
            ]);
            $i->update(['google_yorum_linki' => 'https://g.page/r/ornek-'.$i->id.'/review']);
            $yorumlar->senkronla($i->fresh());
            $performans->senkronla($i->fresh(), 90);
        }

        $sahip = User::where('email', 'sahip@ornek.test')->first();
        $isletme->gonderiler()->create([
            'tur' => GonderiTuru::Teklif, 'baslik' => 'Kış vitamin haftası', 'metin' => 'Bu hafta tüm vitamin ve takviyelerde danışmanlık bizden. Bağışıklığını güçlendirmek için uğra!',
            'durum' => IcerikDurumu::OnayBekliyor, 'planlanan_at' => now()->addDays(2)->setTime(10, 0),
        ]);
        $isletme->gonderiler()->create([
            'tur' => GonderiTuru::Guncelleme, 'metin' => 'Nöbetçi olduğumuz günleri Google profilimizden takip edebilirsiniz.',
            'durum' => IcerikDurumu::Yayinlandi, 'onaylayan_id' => $sahip->id, 'onaylandi_at' => now()->subDays(3), 'yayinlandi_at' => now()->subDays(3),
        ]);
        $isletme->kisaLinkler()->create(['etiket' => 'Tezgâh standı', 'hedef_turu' => 'google_yorum', 'hedef_url' => $isletme->fresh()->google_yorum_linki]);
        $isletme->kisaLinkler()->create(['etiket' => 'Instagram standı', 'hedef_turu' => 'instagram', 'hedef_url' => 'https://instagram.com/erenbageczanesi']);

        $abonelik->baslat($isletme, Paket::Profesyonel, 'yillik', 24000, 'havale', now()->subMonth()->toImmutable());

        TeklifTalebi::create(['tur' => 'analiz', 'ad' => 'Ayşe Yılmaz', 'isletme_adi' => 'Hüdai Termal Apart', 'telefon' => '0532 000 00 00', 'sektor' => 'konaklama', 'ilce' => 'Sandıklı', 'kvkk_onay_at' => now()]);
    }
}
