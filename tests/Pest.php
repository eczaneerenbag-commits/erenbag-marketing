<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Isletme\IsletmeKurulumu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Bağbot test yardımcıları
|--------------------------------------------------------------------------
*/

/**
 * Sahibi ve (istenirse) sahte Google bağlantısı olan aktif bir işletme kurar.
 *
 * @return array{0: Team, 1: User}
 */
function bagbotIsletme(bool $google = true, string $ad = 'Deneme Kafe'): array
{
    $isletme = app(IsletmeKurulumu::class)->olustur(
        ['name' => $ad, 'sektor' => 'yeme_icme', 'durum' => IsletmeDurumu::Aktif, 'ilce' => 'Sandıklı'],
        ['ad' => 'İşletme Sahibi', 'eposta' => Str::slug($ad).'-sahip@ornek.test'],
    );

    if ($google) {
        GoogleBaglantisi::create([
            'team_id' => $isletme->id, 'google_eposta' => 'g@ornek.test', 'access_token' => 'sahte', 'refresh_token' => 'sahte',
            'token_bitis_at' => now()->addYear(), 'hesap_adi' => 'accounts/100'.$isletme->id, 'konum_adi' => 'locations/200'.$isletme->id,
            'konum_basligi' => $ad, 'durum' => 'bagli',
        ]);
    }

    $sahip = $isletme->members()->wherePivot('role', TeamRole::Owner->value)->first();

    return [$isletme->fresh(), $sahip];
}

function bagbotCalisan(Team $isletme): User
{
    $calisan = User::factory()->create();
    $isletme->members()->attach($calisan, ['role' => TeamRole::Member->value]);

    return $calisan;
}
