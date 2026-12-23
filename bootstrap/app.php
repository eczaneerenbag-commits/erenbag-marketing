<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetTeamUrlDefaults;
use App\Moduller\Icerik\IcerikKuralHatasi;
use App\Moduller\Site\Http\GuvenlikBasliklari;
use App\Moduller\Yorum\YorumKuralHatasi;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Modül komutları: app/Moduller/<Modül>/Komutlar
    ->withCommands(glob(__DIR__.'/../app/Moduller/*/Komutlar', GLOB_ONLYDIR) ?: [])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Güvenlik başlıkları; HSTS yalnızca HTTPS'te
        $middleware->append(GuvenlikBasliklari::class);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // İş kuralı hataları: panelde bildirim olarak gösterilir
        $exceptions->render(function (YorumKuralHatasi|IcerikKuralHatasi $e, Request $request) {
            if (class_exists(Notification::class) && $request->hasHeader('X-Livewire')) {
                Notification::make()->title($e->getMessage())->danger()->send();

                return null;
            }

            return back()->with('hata', $e->getMessage());
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Hata sayfalarını site tasarımıyla göster (vitrin/Hata.vue).
        // Yerelde 500 hatalarında Laravel'in ayrıntılı hata ekranı görünmeye devam eder.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $durum = $response->getStatusCode();
            $herZaman = [404, 419];
            $canlida = [403, 429, 500, 503];

            if ($request->expectsJson() || $request->is('api/*')) {
                return $response;
            }

            if (in_array($durum, $herZaman, true) || (! app()->environment(['local', 'testing']) && in_array($durum, $canlida, true))) {
                return Inertia::render('vitrin/Hata', ['durum' => $durum])
                    ->toResponse($request)
                    ->setStatusCode($durum);
            }

            return $response;
        });
    })->create();
