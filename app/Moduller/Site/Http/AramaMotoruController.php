<?php

namespace App\Moduller\Site\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Site\Seo;
use App\Moduller\Yasal\Models\YasalMetin;
use Illuminate\Http\Response;

/** robots.txt ve sitemap.xml */
class AramaMotoruController extends Controller
{
    public function robots(): Response
    {
        // Canlı dışı ortamlar dizine girmez
        $satirlar = ! app()->isProduction() ? ['User-agent: *', 'Disallow: /'] : [
            'User-agent: *',
            'Disallow: /panel',
            'Disallow: /r/',
            'Disallow: /login',
            'Disallow: /'.config('site.admin_yolu'),
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $satirlar)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $adresler = collect(array_keys(Seo::SAYFALAR))->map(fn (string $rota) => route($rota))
            ->merge(collect(YasalMetin::SAYFALAR)->keys()->map(fn (string $s) => route('vitrin.yasal', $s)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($adresler as $adres) {
            $xml .= '<url><loc>'.e($adres).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
