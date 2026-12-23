<?php

use App\Models\User;

beforeEach(fn () => $this->yol = '/'.config('site.admin_yolu'));

test('yönetim paneli misafiri giriş sayfasına yollar', function () {
    $this->get($this->yol)->assertRedirect();
});

test('müşteri yönetim paneline giremez', function () {
    [, $sahip] = bagbotIsletme();

    $this->actingAs($sahip)->get($this->yol)->assertForbidden();
});

dataset('yönetim sayfaları', ['', '/isletmeler', '/yorumlar', '/gonderiler', '/fotograflar', '/teklif-talepleri', '/abonelikler', '/tahsilatlar', '/ayarlar']);

test('ajans ekibi yönetim sayfalarını açar', function (string $sayfa) {
    bagbotIsletme();

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($this->yol.$sayfa)->assertOk();
})->with('yönetim sayfaları');

test('kullanıcı yönetimi yalnız tam yöneticiye açıktır', function () {
    $this->actingAs(User::factory()->create(['is_ekip' => true]))->get($this->yol.'/kullanicilar')->assertForbidden();
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get($this->yol.'/kullanicilar')->assertOk();
});
