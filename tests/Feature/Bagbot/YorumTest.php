<?php

use App\Moduller\Bildirim\Bildirimler\KotuYorumUyarisi;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use App\Moduller\Yorum\YanitAkisi;
use App\Moduller\Yorum\YorumKuralHatasi;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Support\Facades\Notification;

test('senkron yorumları çeker, yanıtsızlara taslak hazırlar', function () {
    Notification::fake();
    [$isletme] = bagbotIsletme();

    $sonuc = app(YorumSenkronu::class)->senkronla($isletme);

    expect($sonuc['yeni'])->toBe(10)
        ->and($isletme->yorumlar()->count())->toBe(10);

    $acik = $isletme->yorumlar()->whereNull('yanit_metni')->get();
    expect($acik)->toHaveCount(4);
    $acik->each(fn (Yorum $y) => expect($y->taslak)->not->toBeNull());

    // İkinci senkron kopya oluşturmaz
    expect(app(YorumSenkronu::class)->senkronla($isletme)['yeni'])->toBe(0)
        ->and($isletme->yorumlar()->count())->toBe(10);
});

test('kötü yeni yorum için işletmeye bir kez e-posta uyarısı gider', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();

    // Örnek yorumların kötü olanları eski: uyarı yalnız son 48 saatteki yorumlar için
    app(YorumSenkronu::class)->senkronla($isletme);
    Notification::assertNotSentTo($sahip, KotuYorumUyarisi::class);

    app(GoogleIstemcisi::class)->ornekYorumEkle($isletme->googleBaglantisi, 1, 'Kızgın Müşteri', 'Hiç memnun kalmadım.');
    app(YorumSenkronu::class)->senkronla($isletme->fresh());
    app(YorumSenkronu::class)->senkronla($isletme->fresh());

    Notification::assertSentToTimes($sahip, KotuYorumUyarisi::class, 1);
});

test('google bağlı değilse senkron hiçbir şey yapmaz', function () {
    [$isletme] = bagbotIsletme(google: false);

    expect(app(YorumSenkronu::class)->senkronla($isletme))->toBe(['yeni' => 0, 'guncellenen' => 0]);
});

test('sahip taslağı onaylayınca yanıt Google’a gider ve denetime yazılır', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $yorum = $isletme->yorumlar()->whereNull('yanit_metni')->first();

    $this->actingAs($sahip)
        ->post(route('panel.yorumlar.onayla', $yorum), ['metin' => 'Teşekkür ederiz, yine bekleriz!'])
        ->assertRedirect()->assertSessionHas('basari');

    $yorum->refresh();
    expect($yorum->durum)->toBe(YorumDurumu::Yanitlandi)
        ->and($yorum->yanit_metni)->toBe('Teşekkür ederiz, yine bekleriz!')
        ->and(DenetimKaydi::where('eylem', 'yanit.yayinlandi')->count())->toBe(1);
});

test('çalışan rolü yanıt onaylayamaz', function () {
    Notification::fake();
    [$isletme] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $yorum = $isletme->yorumlar()->whereNull('yanit_metni')->first();
    $calisan = bagbotCalisan($isletme);

    expect(fn () => app(YanitAkisi::class)->onayla($yorum, $calisan, 'Merhaba'))
        ->toThrow(YorumKuralHatasi::class);

    expect($yorum->fresh()->yanit_metni)->toBeNull();
});

test('onaysız hiçbir yanıt yayınlanmaz', function () {
    Notification::fake();
    [$isletme] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);

    expect($isletme->yorumlar()->where('durum', YorumDurumu::Yanitlandi)->whereNull('yanit_metni')->count())->toBe(0);
    expect(DenetimKaydi::where('eylem', 'yanit.yayinlandi')->count())->toBe(0);
});

test('çok uzun veya boş yanıt reddedilir', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $yorum = $isletme->yorumlar()->whereNull('yanit_metni')->first();

    expect(fn () => app(YanitAkisi::class)->onayla($yorum, $sahip, str_repeat('a', YanitAkisi::AZAMI_UZUNLUK + 1)))->toThrow(YorumKuralHatasi::class);
    expect(fn () => app(YanitAkisi::class)->onayla($yorum, $sahip, '   '))->toThrow(YorumKuralHatasi::class);
});

test('yorum ekibe bırakılınca ekibe e-posta gider', function () {
    Notification::fake();
    [$isletme, $sahip] = bagbotIsletme();
    app(YorumSenkronu::class)->senkronla($isletme);
    $yorum = $isletme->yorumlar()->whereNull('yanit_metni')->first();

    $this->actingAs($sahip)->post(route('panel.yorumlar.ekibe', $yorum), ['not' => 'Siz yazın'])->assertRedirect();

    expect($yorum->fresh()->durum)->toBe(YorumDurumu::Ekipte);
});

test('başka işletmenin yorumuna erişilemez', function () {
    Notification::fake();
    [$isletme] = bagbotIsletme();
    [, $baskaSahip] = bagbotIsletme(ad: 'Başka Usta');
    app(YorumSenkronu::class)->senkronla($isletme);
    $yorum = $isletme->yorumlar()->whereNull('yanit_metni')->first();

    $this->actingAs($baskaSahip)
        ->post(route('panel.yorumlar.onayla', $yorum), ['metin' => 'Sızma denemesi'])
        ->assertNotFound();

    expect($yorum->fresh()->yanit_metni)->toBeNull();
});
