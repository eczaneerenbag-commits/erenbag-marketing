<?php

use App\Moduller\Yonlendirme\Models\KisaLink;

test('stand linki taramayı sayar ve hedefe yönlendirir', function () {
    [$isletme] = bagbotIsletme();
    $link = $isletme->kisaLinkler()->create(['etiket' => 'Tezgâh', 'hedef_turu' => 'google_yorum', 'hedef_url' => 'https://g.page/r/ornek/review']);

    $this->get('/r/'.$link->kod.'?k=nfc', ['User-Agent' => 'Mozilla/5.0 (iPhone)'])
        ->assertRedirect('https://g.page/r/ornek/review')
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->get('/r/'.strtoupper($link->kod).'?k=qr')->assertRedirect('https://g.page/r/ornek/review');

    $link->refresh();
    expect($link->tarama_sayisi)->toBe(2)
        ->and($link->taramalar()->where('kanal', 'nfc')->where('cihaz', 'mobil')->count())->toBe(1)
        ->and($link->taramalar()->where('kanal', 'qr')->count())->toBe(1);
});

test('pasif ya da bilinmeyen link ana sayfaya döner', function () {
    [$isletme] = bagbotIsletme();
    $link = $isletme->kisaLinkler()->create(['etiket' => 'Eski', 'hedef_turu' => 'web', 'hedef_url' => 'https://ornek.com', 'aktif' => false]);

    $this->get('/r/'.$link->kod)->assertRedirect(route('home'));
    $this->get('/r/yokboyle')->assertRedirect(route('home'));
    expect($link->fresh()->tarama_sayisi)->toBe(0);
});

test('instagram kullanıcı adı tam bağlantıya çevrilir', function () {
    expect(KisaLink::hedefOlustur('instagram', '@erenbageczanesi'))->toBe('https://instagram.com/erenbageczanesi');
});

test('sahip panelden stand linki ekler ve QR indirir', function () {
    [$isletme, $sahip] = bagbotIsletme();

    $this->actingAs($sahip)->post(route('panel.standlar.ekle'), [
        'etiket' => 'Kasa standı', 'hedef_turu' => 'web', 'hedef' => 'https://ornek.com/menu',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $link = $isletme->kisaLinkler()->sole();
    $this->actingAs($sahip)->get(route('panel.standlar.qr', $link))
        ->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
});

test('http (güvensiz) hedef kabul edilmez', function () {
    [, $sahip] = bagbotIsletme();

    $this->actingAs($sahip)->post(route('panel.standlar.ekle'), [
        'etiket' => 'Güvensiz', 'hedef_turu' => 'web', 'hedef' => 'http://ornek.com',
    ])->assertSessionHasErrors('hedef');
});

test('başka işletmenin stand linki silinemez', function () {
    [$isletme] = bagbotIsletme();
    [, $baskaSahip] = bagbotIsletme(ad: 'Komşu Berber');
    $link = $isletme->kisaLinkler()->create(['etiket' => 'Tezgâh', 'hedef_turu' => 'web', 'hedef_url' => 'https://ornek.com']);

    $this->actingAs($baskaSahip)->delete(route('panel.standlar.sil', $link))->assertNotFound();
    expect($link->fresh())->not->toBeNull();
});
