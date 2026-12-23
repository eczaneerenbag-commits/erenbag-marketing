<?php

use App\Models\User;
use App\Moduller\Bildirim\Bildirimler\HesapDaveti;
use App\Moduller\Isletme\IsletmeKurulumu;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

dataset('panel sayfaları', [
    ['panel.ozet', 'panel/Ozet'],
    ['panel.yorumlar', 'panel/Yorumlar'],
    ['panel.icerik', 'panel/Icerik'],
    ['panel.raporlar', 'panel/Raporlar'],
    ['panel.standlar', 'panel/Standlar'],
    ['panel.ayarlar', 'panel/Ayarlar'],
    ['panel.abonelik', 'panel/Abonelik'],
]);

test('işletme sahibi tüm panel sayfalarını açar', function (string $rota, string $bilesen) {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $this->artisan('bagbot:performans-cek')->assertSuccessful();

    $this->actingAs($sahip)->get(route($rota))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component($bilesen)->where('isletme.id', $isletme->id));
})->with('panel sayfaları');

test('misafir panele giremez', function () {
    $this->get(route('panel.ozet'))->assertRedirect(route('login'));
});

test('işletmesi olmayan kullanıcı davet bekleme ekranını görür', function () {
    $this->actingAs(User::factory()->create())->get(route('panel.ozet'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('panel/IsletmeYok'));
});

test('ajans ekibi işletmesizse yönetim paneline yönlenir', function () {
    $this->actingAs(User::factory()->create(['is_ekip' => true]))->get(route('panel.ozet'))
        ->assertRedirect('/'.config('site.admin_yolu'));
});

test('haftalık rapor PDF olarak indirilir', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $this->artisan('bagbot:performans-cek')->assertSuccessful();

    $yanit = $this->actingAs($sahip)->get(route('panel.raporlar.pdf', ['gun' => 7]))->assertOk();

    expect($yanit->headers->get('Content-Type'))->toBe('application/pdf')
        ->and(substr($yanit->getContent(), 0, 4))->toBe('%PDF');
});

test('işletme ayarları güncellenir, çalışan rolü güncelleyemez', function () {
    [$isletme, $sahip] = bagbotIsletme();

    $this->actingAs($sahip)->patch(route('panel.ayarlar.yanit'), [
        'yanit_tonu' => 'resmi', 'yanit_imzasi' => 'Kafe ekibi', 'yanit_notlari' => 'Kampanya sorulursa telefon numarası ver.',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($isletme->fresh()->yanit_tonu)->toBe('resmi');

    $this->actingAs(bagbotCalisan($isletme))->patch(route('panel.ayarlar.yanit'), ['yanit_tonu' => 'kisa'])->assertForbidden();
    expect($isletme->fresh()->yanit_tonu)->toBe('resmi');
});

test('işletme kurulumu sahibe davet e-postası gönderir', function () {
    Notification::fake();

    $isletme = app(IsletmeKurulumu::class)->olustur(['name' => 'Yeni Usta', 'sektor' => 'insaat'], ['ad' => 'Usta Bey', 'eposta' => 'usta@ornek.test']);

    $sahip = User::where('email', 'usta@ornek.test')->sole();
    expect($sahip->belongsToTeam($isletme))->toBeTrue();
    Notification::assertSentTo($sahip, HesapDaveti::class);
});
