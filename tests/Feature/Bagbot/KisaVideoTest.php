<?php

use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('kısa video sayfası işletmenin puanını ve iyi yorumlarını verir', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $this->artisan('bagbot:performans-cek')->assertSuccessful();

    $this->actingAs($sahip)->get(route('panel.video'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('panel/KisaVideo')
            ->where('veri.isletme', $isletme->name)
            ->where('veri.yorumSayisi', 10)
            ->where('veri.goruntulenme', fn ($v) => $v > 0)
            ->has('yorumlar', fn (Assert $y) => $y->each(fn (Assert $r) => $r->where('puan', fn ($puan) => $puan >= 4)->etc()))
        );
});

test('kısa video sayfası başka işletmenin verisini göstermez', function () {
    Notification::fake();
    [$isletme] = bagbotIsletme();
    [$baska, $baskaSahip] = bagbotIsletme(ad: 'Komşu Kafe');
    app(YorumSenkronu::class)->senkronla($isletme);

    $this->actingAs($baskaSahip)->get(route('panel.video'))
        ->assertInertia(fn (Assert $p) => $p->where('veri.isletme', 'Komşu Kafe')->where('veri.yorumSayisi', 0)->has('yorumlar', 0));
});
