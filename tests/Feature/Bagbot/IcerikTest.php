<?php

use App\Models\User;
use App\Moduller\Icerik\Enums\GonderiTuru;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\IcerikAkisi;
use App\Moduller\Icerik\IcerikKuralHatasi;

test('işletme sahibinin eklediği gönderi onaylı olarak planlanır', function () {
    [$isletme, $sahip] = bagbotIsletme();

    $this->actingAs($sahip)->post(route('panel.icerik.gonderi'), [
        'tur' => GonderiTuru::Guncelleme->value, 'metin' => 'Bu hafta sonu açığız!',
    ])->assertRedirect()->assertSessionHas('basari');

    $gonderi = $isletme->gonderiler()->sole();
    expect($gonderi->durum)->toBe(IcerikDurumu::Planlandi)
        ->and($gonderi->onaylayan_id)->toBe($sahip->id);
});

test('ekibin hazırladığı gönderi işletme onayı bekler, onaysız yayınlanamaz', function () {
    [$isletme, $sahip] = bagbotIsletme();
    $ekip = User::factory()->create(['is_ekip' => true]);
    $akis = app(IcerikAkisi::class);

    $gonderi = $akis->gonderiOlustur($isletme, $ekip, ['tur' => GonderiTuru::Teklif, 'metin' => 'Kış kampanyası']);
    expect($gonderi->durum)->toBe(IcerikDurumu::OnayBekliyor);
    expect(fn () => $akis->yayinla($gonderi))->toThrow(IcerikKuralHatasi::class);

    $this->actingAs($sahip)->post(route('panel.icerik.onayla', ['tur' => 'gonderi', 'id' => $gonderi->id]))->assertRedirect();
    expect($gonderi->fresh()->durum)->toBe(IcerikDurumu::Planlandi);

    expect($akis->yayinla($gonderi->fresh()))->toBeTrue()
        ->and($gonderi->fresh()->durum)->toBe(IcerikDurumu::Yayinlandi);
});

test('reddedilen gönderi yayınlanmaz', function () {
    [$isletme, $sahip] = bagbotIsletme();
    $ekip = User::factory()->create(['is_ekip' => true]);
    $gonderi = app(IcerikAkisi::class)->gonderiOlustur($isletme, $ekip, ['tur' => GonderiTuru::Guncelleme, 'metin' => 'Deneme']);

    $this->actingAs($sahip)->post(route('panel.icerik.reddet', ['tur' => 'gonderi', 'id' => $gonderi->id]))->assertRedirect();

    expect($gonderi->fresh()->durum)->toBe(IcerikDurumu::Reddedildi);
    $this->artisan('bagbot:icerik-yayinla')->assertSuccessful();
    expect($gonderi->fresh()->durum)->toBe(IcerikDurumu::Reddedildi);
});

test('zamanı gelen onaylı içerik zamanlanmış görevle yayınlanır', function () {
    [$isletme, $sahip] = bagbotIsletme();
    $gonderi = app(IcerikAkisi::class)->gonderiOlustur($isletme, $sahip, ['tur' => GonderiTuru::Guncelleme, 'metin' => 'Hemen yayınla']);

    $this->artisan('bagbot:icerik-yayinla')->assertSuccessful();

    expect($gonderi->fresh()->durum)->toBe(IcerikDurumu::Yayinlandi);
});

test('çalışan rolü içerik ekleyemez', function () {
    [$isletme] = bagbotIsletme();
    $calisan = bagbotCalisan($isletme);

    $this->actingAs($calisan)->post(route('panel.icerik.gonderi'), [
        'tur' => GonderiTuru::Guncelleme->value, 'metin' => 'İzinsiz',
    ])->assertForbidden();

    expect($isletme->gonderiler()->count())->toBe(0);
});

test('başka işletmenin içeriği onaylanamaz', function () {
    [$isletme] = bagbotIsletme();
    [, $baskaSahip] = bagbotIsletme(ad: 'Komşu Fırın');
    $ekip = User::factory()->create(['is_ekip' => true]);
    $gonderi = app(IcerikAkisi::class)->gonderiOlustur($isletme, $ekip, ['tur' => GonderiTuru::Guncelleme, 'metin' => 'Gizli']);

    $this->actingAs($baskaSahip)->post(route('panel.icerik.onayla', ['tur' => 'gonderi', 'id' => $gonderi->id]))->assertNotFound();

    expect($gonderi->fresh()->durum)->toBe(IcerikDurumu::OnayBekliyor);
});
