<?php

use App\Http\Controllers\Teams\TeamInvitationController;
use App\Moduller\Abonelik\Http\AbonelikController;
use App\Moduller\Google\Http\GoogleBaglantiController;
use App\Moduller\Icerik\Http\IcerikController;
use App\Moduller\Icerik\Http\KisaVideoController;
use App\Moduller\Isletme\Http\IsletmeAyarController;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Panel\Http\OzetController;
use App\Moduller\Rapor\Http\RaporController;
use App\Moduller\Site\Http\AramaMotoruController;
use App\Moduller\Teklif\Http\TeklifController;
use App\Moduller\Yasal\Http\YasalController;
use App\Moduller\Yasal\Models\YasalMetin;
use App\Moduller\Yonlendirme\Http\StandController;
use App\Moduller\Yonlendirme\Http\YonlendirmeController;
use App\Moduller\Yorum\Http\YorumController;
use Illuminate\Support\Facades\Route;

// ——— Vitrin ———
Route::inertia('/', 'vitrin/AnaSayfa')->name('home');
Route::inertia('bagbot', 'vitrin/Bagbot')->name('vitrin.bagbot');
Route::inertia('paketler', 'vitrin/Paketler')->name('vitrin.paketler');
Route::inertia('sektorler', 'vitrin/Sektorler')->name('vitrin.sektorler');
Route::inertia('sss', 'vitrin/SSS')->name('vitrin.sss');
Route::get('teklif-al', [TeklifController::class, 'form'])->defaults('tur', 'teklif')->name('vitrin.teklif');
Route::get('ucretsiz-analiz', [TeklifController::class, 'form'])->defaults('tur', 'analiz')->name('vitrin.analiz');
Route::post('teklif', [TeklifController::class, 'store'])->middleware('throttle:5,1')->name('vitrin.teklif.gonder');
Route::get('yasal/{slug}', [YasalController::class, 'goster'])
    ->where('slug', implode('|', array_keys(YasalMetin::SAYFALAR)))->name('vitrin.yasal');

// ——— QR / NFC stand linkleri ———
Route::get('r/{kod}', YonlendirmeController::class)->where('kod', '[A-Za-z0-9]{4,16}')
    ->middleware('throttle:120,1')->name('yonlendir');

// ——— Arama motorları ———
Route::get('robots.txt', [AramaMotoruController::class, 'robots']);
Route::get('sitemap.xml', [AramaMotoruController::class, 'sitemap']);

// ——— Müşteri paneli ———
Route::middleware(['auth', 'verified', IsletmeGerekli::class])->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', OzetController::class)->name('ozet');

    Route::controller(YorumController::class)->prefix('yorumlar')->group(function () {
        Route::get('/', 'index')->name('yorumlar');
        Route::post('{yorum}/onayla', 'onayla')->middleware('throttle:30,1')->name('yorumlar.onayla');
        Route::post('{yorum}/ekibe', 'ekibe')->name('yorumlar.ekibe');
        Route::post('{yorum}/yeniden-yaz', 'yenidenYaz')->middleware('throttle:20,1')->name('yorumlar.yeniden');
        Route::post('senkronla', 'senkronla')->middleware('throttle:6,1')->name('yorumlar.senkronla');
    });

    Route::controller(IcerikController::class)->prefix('icerik')->group(function () {
        Route::get('/', 'index')->name('icerik');
        Route::post('gonderi', 'gonderiEkle')->name('icerik.gonderi');
        Route::post('fotograf', 'fotografEkle')->middleware('throttle:30,1')->name('icerik.fotograf');
        Route::post('{tur}/{id}/onayla', 'onayla')->where('tur', 'gonderi|fotograf')->name('icerik.onayla');
        Route::post('{tur}/{id}/reddet', 'reddet')->where('tur', 'gonderi|fotograf')->name('icerik.reddet');
    });

    Route::get('kisa-video', KisaVideoController::class)->name('video');

    Route::get('raporlar', [RaporController::class, 'index'])->name('raporlar');
    Route::get('raporlar/pdf', [RaporController::class, 'pdf'])->name('raporlar.pdf');

    Route::controller(StandController::class)->prefix('standlar')->group(function () {
        Route::get('/', 'index')->name('standlar');
        Route::post('/', 'store')->name('standlar.ekle');
        Route::patch('{link}', 'update')->name('standlar.guncelle');
        Route::delete('{link}', 'destroy')->name('standlar.sil');
        Route::get('{link}/qr.svg', 'qr')->name('standlar.qr');
    });

    Route::controller(IsletmeAyarController::class)->prefix('ayarlar')->group(function () {
        Route::get('/', 'index')->name('ayarlar');
        Route::patch('isletme', 'isletme')->name('ayarlar.isletme');
        Route::patch('yanit', 'yanit')->name('ayarlar.yanit');
        Route::patch('bildirim', 'bildirim')->name('ayarlar.bildirim');
    });

    Route::controller(GoogleBaglantiController::class)->prefix('google')->group(function () {
        Route::get('baglan', 'yonlendir')->name('google.baglan');
        Route::get('donus', 'donus')->name('google.donus');
        Route::post('konum', 'konumSec')->name('google.konum');
        Route::delete('/', 'kes')->name('google.kes');
    });

    Route::get('abonelik', [AbonelikController::class, 'index'])->name('abonelik');
});

// Başlangıç kiti: eski /dashboard adresi panele gider
Route::middleware('auth')->get('{current_team}/dashboard', fn () => redirect()->route('panel.ozet'))->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
