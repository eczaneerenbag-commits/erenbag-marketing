<?php

namespace App\Providers;

use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\Istemciler\GercekGoogleIstemcisi;
use App\Moduller\Google\Istemciler\SahteGoogleIstemcisi;
use App\Moduller\Yorum\Contracts\YanitYazari;
use App\Moduller\Yorum\Yazarlar\ClaudeYanitYazari;
use App\Moduller\Yorum\Yazarlar\SablonYanitYazari;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Google sürücüsü: GOOGLE_SURUCU=google | sahte. Sahte sürücü canlıda asla kullanılmaz.
        $this->app->singleton(GoogleIstemcisi::class, fn () => config('services.google.surucu') === 'google' || $this->app->isProduction()
            ? new GercekGoogleIstemcisi
            : new SahteGoogleIstemcisi);

        // Yanıt taslağı: YAPAY_ZEKA_SURUCU=claude (anahtar varsa) | sablon
        $this->app->bind(YanitYazari::class, fn ($app) => config('services.yapay_zeka.surucu') === 'claude' && filled(config('services.yapay_zeka.anthropic_anahtar'))
            ? $app->make(ClaudeYanitYazari::class)
            : $app->make(SablonYanitYazari::class));
    }

    public function boot(): void
    {
        $this->configureDefaults();
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised()
            : null,
        );
    }
}
