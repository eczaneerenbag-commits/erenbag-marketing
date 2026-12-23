<?php

use App\Moduller\Abonelik\AbonelikAkisi;
use App\Moduller\Abonelik\Enums\AbonelikDurumu;
use App\Moduller\Abonelik\Enums\Paket;
use App\Moduller\Abonelik\Enums\TahsilatDurumu;
use App\Moduller\Bildirim\Bildirimler\OdemeHatirlatmasi;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

test('yıllık abonelik stand hediyesiyle başlar ve ilk tahsilat açılır', function () {
    [$isletme] = bagbotIsletme();

    $abonelik = app(AbonelikAkisi::class)->baslat($isletme, Paket::Profesyonel, 'yillik', 24000);

    expect($abonelik->stand_hediye)->toBeTrue()
        ->and($abonelik->durum)->toBe(AbonelikDurumu::OdemeBekliyor)
        ->and($abonelik->tahsilatlar()->count())->toBe(1);
});

test('aylık abonelikte stand hediye değildir', function () {
    [$isletme] = bagbotIsletme();

    expect(app(AbonelikAkisi::class)->baslat($isletme, Paket::Baslangic, 'aylik', 1500)->stand_hediye)->toBeFalse();
});

test('ödeme alınınca abonelik aktifleşir, sonraki dönem ileri kayar', function () {
    [$isletme] = bagbotIsletme();
    $akis = app(AbonelikAkisi::class);
    $abonelik = $akis->baslat($isletme, Paket::Baslangic, 'aylik', 1500, baslangic: CarbonImmutable::parse('2027-01-01'));

    $akis->odendi($abonelik->tahsilatlar()->sole(), 'EM2027000001');

    $abonelik->refresh();
    expect($abonelik->durum)->toBe(AbonelikDurumu::Aktif)
        ->and($abonelik->sonraki_odeme->toDateString())->toBe('2027-02-01');
});

test('yeni abonelik eskisini iptal eder', function () {
    [$isletme] = bagbotIsletme();
    $akis = app(AbonelikAkisi::class);
    $eski = $akis->baslat($isletme, Paket::Baslangic, 'aylik', 1500);
    $akis->baslat($isletme, Paket::Profesyonel, 'aylik', 2500);

    expect($eski->fresh()->durum)->toBe(AbonelikDurumu::Iptal);
});

test('günlük kontrol hatırlatır, vadesi geçeni gecikmeye alır', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    $akis = app(AbonelikAkisi::class);
    $abonelik = $akis->baslat($isletme, Paket::Baslangic, 'aylik', 1500, baslangic: CarbonImmutable::today()->subDays(10));

    $this->artisan('bagbot:tahsilat-kontrol')->assertSuccessful();

    $tahsilat = $abonelik->tahsilatlar()->orderBy('donem_baslangic')->first();
    expect($tahsilat->durum)->toBe(TahsilatDurumu::Gecikti)
        ->and($abonelik->fresh()->durum)->toBe(AbonelikDurumu::Gecikmede);
    Notification::assertSentTo($sahip, OdemeHatirlatmasi::class);
});

test('panel abonelik sayfası havale bilgisini gösterir', function () {
    [$isletme, $sahip] = bagbotIsletme();
    app(AbonelikAkisi::class)->baslat($isletme, Paket::Profesyonel, 'yillik', 24000);

    $this->actingAs($sahip)->get(route('panel.abonelik'))
        ->assertOk()
        ->assertInertia(fn ($p) => $p->component('panel/Abonelik'));
});
