<?php

namespace App\Moduller\Isletme\Http;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Panel\Http\IsletmeGerekli;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Panel > Ayarlar: işletme bilgileri, Google bağlantısı, yanıt tonu, e-posta bildirimleri. */
class IsletmeAyarController extends Controller
{
    public function index(Request $request): Response
    {
        $isletme = IsletmeGerekli::isletme($request);

        return Inertia::render('panel/Ayarlar', [
            'bilgiler' => $isletme->only(['name', 'sektor', 'telefon', 'eposta', 'adres', 'ilce', 'il', 'web_sitesi', 'instagram', 'google_yorum_linki',
                'yanit_tonu', 'yanit_imzasi', 'yanit_notlari']) + [
                    'bildirim_alicilari' => $isletme->bildirim_alicilari ?? [],
                    'bildirim_tercihleri' => collect(Alicilar::TURLER)->mapWithKeys(fn ($e, $t) => [$t => $isletme->bildirimAcik($t)]),
                ],
            'sektorler' => config('site.sektorler'),
            'bildirimTurleri' => Alicilar::TURLER,
            'google' => $isletme->googleBaglantisi?->ozet(),
            'googleKonumlari' => $isletme->googleBaglantisi?->durum === 'konum_secilmedi' ? session('google_konumlari', []) : [],
            'duzenleyebilir' => $request->user()->onaylayabilir($isletme),
        ]);
    }

    public function isletme(Request $request): RedirectResponse
    {
        $isletme = $this->yetkili($request);
        $veri = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sektor' => ['nullable', Rule::in(array_keys(config('site.sektorler')))],
            'telefon' => ['nullable', 'string', 'max:20'],
            'eposta' => ['nullable', 'email', 'max:255'],
            'adres' => ['nullable', 'string', 'max:255'],
            'ilce' => ['nullable', 'string', 'max:60'],
            'il' => ['nullable', 'string', 'max:60'],
            'web_sitesi' => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
        ]);
        $veri['instagram'] = isset($veri['instagram']) ? ltrim($veri['instagram'], '@') : null;
        $isletme->update($veri);
        DenetimKaydi::yaz('ayar.guncellendi', $isletme, $isletme->id, ['bolum' => 'isletme']);

        return back()->with('basari', 'İşletme bilgileri kaydedildi.');
    }

    public function yanit(Request $request): RedirectResponse
    {
        $isletme = $this->yetkili($request);
        $isletme->update($request->validate([
            'yanit_tonu' => ['required', Rule::in(['samimi', 'resmi', 'kisa'])],
            'yanit_imzasi' => ['nullable', 'string', 'max:120'],
            'yanit_notlari' => ['nullable', 'string', 'max:1000'],
        ]));
        DenetimKaydi::yaz('ayar.guncellendi', $isletme, $isletme->id, ['bolum' => 'yanit']);

        return back()->with('basari', 'Yanıt tercihlerin kaydedildi. Yeni taslaklar bu tonla yazılacak.');
    }

    public function bildirim(Request $request): RedirectResponse
    {
        $isletme = $this->yetkili($request);
        $veri = $request->validate([
            'tercihler' => ['required', 'array'],
            'tercihler.*' => ['boolean'],
            'alicilar' => ['nullable', 'array', 'max:5'],
            'alicilar.*' => ['email', 'max:255'],
        ]);
        $isletme->update([
            'bildirim_tercihleri' => collect(Alicilar::TURLER)->mapWithKeys(fn ($e, $t) => [$t => (bool) ($veri['tercihler'][$t] ?? false)])->all(),
            'bildirim_alicilari' => collect((array) ($veri['alicilar'] ?? []))->map(fn (string $e) => strtolower(trim($e)))->unique()->values()->all(),
        ]);

        return back()->with('basari', 'Bildirim tercihlerin kaydedildi.');
    }

    private function yetkili(Request $request): Team
    {
        $isletme = IsletmeGerekli::isletme($request);
        abort_unless($request->user()->onaylayabilir($isletme), 403, 'Ayarları yalnızca işletme sahibi veya yöneticisi değiştirebilir.');

        return $isletme;
    }
}
