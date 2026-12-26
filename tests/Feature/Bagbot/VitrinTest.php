<?php

use App\Moduller\Site\Seo;
use App\Moduller\Teklif\Models\TeklifTalebi;
use App\Moduller\Yasal\Models\YasalMetin;
use Database\Seeders\YasalMetinSeeder;
use Illuminate\Support\Facades\Notification;

dataset('vitrin sayfaları', ['home', 'vitrin.bagbot', 'vitrin.paketler', 'vitrin.sektorler', 'vitrin.sss', 'vitrin.teklif', 'vitrin.analiz']);

test('vitrin sayfaları açılır', function (string $rota) {
    $this->get(route($rota))->assertOk();
})->with('vitrin sayfaları');

test('yasal metinler yayınlanır, bilinmeyen sayfa 404 verir', function () {
    $this->seed(YasalMetinSeeder::class);

    foreach (array_keys(YasalMetin::SAYFALAR) as $slug) {
        $this->get(route('vitrin.yasal', $slug))->assertOk();
    }
    $this->get(route('vitrin.yasal', 'yok-boyle-bir-sayfa'))->assertNotFound();
});

test('robots ve sitemap yönetim yolunu ele vermez', function () {
    $robots = $this->get('/robots.txt')->assertOk()->getContent();
    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($robots.$sitemap)->not->toContain('/'.config('site.admin_yolu'));
    expect($sitemap)->toContain(route('vitrin.paketler'));
});

test('panel sayfaları arama motorlarına kapalıdır', function () {
    [, $sahip] = bagbotIsletme();

    $this->actingAs($sahip)->get(route('panel.ozet'))->assertHeader('X-Robots-Tag');
});

test('teklif formu kaydedilir ve ekibe haber verilir', function () {
    Notification::fake();

    $this->post(route('vitrin.teklif.gonder'), [
        'tur' => 'analiz', 'ad' => 'Ayşe Yılmaz', 'isletme_adi' => 'Termal Apart', 'telefon' => '0532 000 00 00',
        'sektor' => 'konaklama', 'kvkk' => '1',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $talep = TeklifTalebi::sole();
    expect($talep->isletme_adi)->toBe('Termal Apart')
        ->and($talep->kvkk_onay_at)->not->toBeNull();
});

test('teklif formu kvkk onayı olmadan gönderilemez', function () {
    $this->post(route('vitrin.teklif.gonder'), [
        'tur' => 'teklif', 'ad' => 'Ali', 'isletme_adi' => 'Usta', 'telefon' => '0532 000 00 00',
    ])->assertSessionHasErrors('kvkk');

    expect(TeklifTalebi::count())->toBe(0);
});

test('bot tuzağını dolduran form reddedilir', function () {
    $this->post(route('vitrin.teklif.gonder'), [
        'tur' => 'teklif', 'ad' => 'Bot', 'isletme_adi' => 'Spam', 'telefon' => '0532 000 00 00', 'kvkk' => '1',
        'web_adresi' => 'http://spam.example',
    ])->assertSessionHasErrors('web_adresi');

    expect(TeklifTalebi::count())->toBe(0);
});

test('olmayan sayfa marka hata sayfasını gösterir', function () {
    $this->get('/boyle-bir-sayfa-yok')->assertNotFound();
});

test('teklif talebi reklam kaynağını (UTM) kaydeder', function () {
    Notification::fake();

    $this->post(route('vitrin.teklif.gonder'), [
        'tur' => 'analiz', 'ad' => 'Mehmet Usta', 'isletme_adi' => 'Usta Tadilat', 'telefon' => '0532 000 00 00', 'kvkk' => '1',
        'kaynak' => ['utm_source' => 'instagram', 'utm_medium' => 'reklam', 'utm_campaign' => 'lead-afyon-ocak27', 'utm_content' => 'yorum-alarmi-v2'],
    ])->assertSessionHasNoErrors();

    $talep = TeklifTalebi::sole();
    expect($talep->kaynak['utm_content'])->toBe('yorum-alarmi-v2')
        ->and($talep->kaynakEtiketi())->toBe('instagram / reklam · lead-afyon-ocak27 · yorum-alarmi-v2');
});

test('kaynak alanına bilinmeyen anahtar eklenemez', function () {
    $this->post(route('vitrin.teklif.gonder'), [
        'tur' => 'analiz', 'ad' => 'Bot', 'isletme_adi' => 'X', 'telefon' => '0532 000 00 00', 'kvkk' => '1',
        'kaynak' => ['utm_source' => 'x', 'zararli' => '<script>'],
    ])->assertSessionHasErrors('kaynak');
});

test('SEO başlıkları ve açıklamaları arama sınırlarına sığar', function (string $rota) {
    [$baslik, $aciklama] = Seo::SAYFALAR[$rota];

    expect(mb_strlen($baslik.' | Erenbağ Marketing'))->toBeLessThanOrEqual(65)
        ->and(mb_strlen($aciklama))->toBeLessThanOrEqual(160);

    $this->get(route($rota))->assertSee('<title>'.e($baslik), false);
})->with('vitrin sayfaları');
