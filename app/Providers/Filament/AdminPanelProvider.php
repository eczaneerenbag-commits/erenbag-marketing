<?php

namespace App\Providers\Filament;

use App\Filament\Pages\KontrolPaneli;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Ajans ekibinin yönetim paneli. Adres .env ADMIN_YOLU; siteden link verilmez. */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('site.admin_yolu'))
            ->login()
            ->brandName('Bağbot · Yönetim')
            ->brandLogo(asset('images/logo.svg'))
            ->darkModeBrandLogo(asset('images/logo-koyu.svg'))
            ->brandLogoHeight('2.1rem')
            ->favicon(asset('favicon.svg'))
            ->font('Inter')
            ->colors([
                // Bağbot menekşesi #6C5CFF; düğmelerde (600) koyu ton #4B3FD6 (kontrast için)
                'primary' => [
                    50 => '#f3f1ff', 100 => '#e7e4ff', 200 => '#d1ccff', 300 => '#b2a9ff', 400 => '#8f82ff',
                    500 => '#6c5cff', 600 => '#4b3fd6', 700 => '#3f34b5', 800 => '#342b92', 900 => '#2a2373', 950 => '#16142e',
                ],
                'danger' => Color::Red,
                'warning' => Color::Amber,
                'success' => Color::Emerald,
                'info' => Color::Sky,
                'gray' => Color::Slate,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->navigationGroups([
                NavigationGroup::make('Bağbot')->collapsible(false),
                NavigationGroup::make('Müşteriler')->collapsible(false),
                NavigationGroup::make('Satış ve tahsilat')->collapsible(false),
                NavigationGroup::make('Yönetim')->collapsible(false),
            ])
            ->globalSearch()
            ->globalSearchFieldKeyBindingSuffix()
            ->databaseNotifications(false)
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => Blade::render(
                '<a href="{{ url(\'/\') }}" target="_blank" rel="noopener" class="fi-btn fi-size-md fi-color-gray fi-btn-outlined" style="display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border-radius:999px;font-size:13px;font-weight:600">Site ↗</a>'
            ))
            ->maxContentWidth(Width::Full)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([KontrolPaneli::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
