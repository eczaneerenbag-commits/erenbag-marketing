<!DOCTYPE html>
<html lang="tr" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Sistem koyu tema tercihini ilk boyamadan önce uygula (yanıp sönmesin) --}}
        <script>
            (function () {
                var tercih = '{{ $appearance ?? 'system' }}';
                if (tercih === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>
        <style>
            html { background-color: #f7f6fb; }
            html.dark { background-color: #0f0e22; }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @php($seo = \App\Moduller\Site\Seo::icin(request()))
        <x-inertia::head>
            <title>{{ $seo['baslik'] }}</title>
        </x-inertia::head>
        <meta name="description" content="{{ $seo['aciklama'] }}">
        <link rel="canonical" href="{{ $seo['canonical'] }}">
        @if ($seo['noindex'])<meta name="robots" content="noindex, nofollow">@endif
        <meta property="og:site_name" content="{{ \App\Moduller\Site\Models\Ayar::al('firma.unvan', 'Erenbağ Marketing') }}">
        <meta property="og:locale" content="tr_TR">
        <meta property="og:type" content="{{ $seo['tur'] }}">
        <meta property="og:title" content="{{ $seo['baslik'] }}">
        <meta property="og:description" content="{{ $seo['aciklama'] }}">
        <meta property="og:url" content="{{ $seo['canonical'] }}">
        <meta property="og:image" content="{{ $seo['gorsel'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="theme-color" content="#16142e">
        @foreach ($seo['jsonld'] as $j)
            <script type="application/ld+json">{!! json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endforeach
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
