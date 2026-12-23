<?php

namespace App\Moduller\Site\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP güvenlik başlıkları . İçerik Güvenlik Politikası (CSP) Vite/Livewire ile
 * test edilmeden zorunlu yapılmadı; sunucu (Nginx) tarafında eklenmesi listede.
 */
class GuvenlikBasliklari
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);

        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $r->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $r->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $r->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Müşteri paneli, stand linkleri ve yönetim paneli arama motoruna girmez
        if ($request->is('panel*', 'r/*', config('site.admin_yolu').'*')) {
            $r->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $r;
    }
}
