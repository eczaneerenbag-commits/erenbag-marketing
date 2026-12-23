<?php

namespace App\Moduller\Icerik\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Icerik\Enums\FotoKategori;
use App\Moduller\Icerik\Enums\GonderiTuru;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\IcerikAkisi;
use App\Moduller\Icerik\Models\Fotograf;
use App\Moduller\Icerik\Models\Gonderi;
use App\Moduller\Panel\Http\IsletmeGerekli;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IcerikController extends Controller
{
    public function index(Request $request): Response
    {
        $isletme = IsletmeGerekli::isletme($request);

        return Inertia::render('panel/Icerik', [
            'gonderiler' => $isletme->gonderiler()->where('durum', '!=', IcerikDurumu::Reddedildi)
                ->orderByRaw("CASE durum WHEN 'onay_bekliyor' THEN 0 WHEN 'hata' THEN 1 WHEN 'planlandi' THEN 2 ELSE 3 END")
                ->latest('id')->limit(30)->get()->map->panel(),
            'fotograflar' => $isletme->fotograflar()->where('durum', '!=', IcerikDurumu::Reddedildi)
                ->orderByRaw("CASE durum WHEN 'onay_bekliyor' THEN 0 WHEN 'hata' THEN 1 WHEN 'planlandi' THEN 2 ELSE 3 END")
                ->latest('id')->limit(48)->get()->map->panel(),
            'turler' => GonderiTuru::secenekler(),
            'eylemler' => GonderiTuru::eylemler(),
            'kategoriler' => FotoKategori::secenekler(),
            'onaylayabilir' => $request->user()->onaylayabilir($isletme),
        ]);
    }

    public function gonderiEkle(Request $request, IcerikAkisi $akis): RedirectResponse
    {
        $isletme = IsletmeGerekli::isletme($request);
        $veri = $request->validate([
            'tur' => ['required', Rule::enum(GonderiTuru::class)],
            'baslik' => ['nullable', 'string', 'max:58'],
            'metin' => ['required', 'string', 'max:'.Gonderi::AZAMI_UZUNLUK],
            'eylem' => ['nullable', Rule::in(array_keys(GonderiTuru::eylemler()))],
            'eylem_linki' => ['nullable', 'url', 'max:255', 'required_unless:eylem,null,CALL'],
            'planlanan_at' => ['nullable', 'date', 'after:now'],
            'gorsel' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=400,min_height=300'],
        ]);
        $this->yetki($request);

        $akis->gonderiOlustur($isletme, $request->user(), [
            'tur' => (string) $veri['tur'],
            'baslik' => $veri['baslik'] ?? null,
            'metin' => (string) $veri['metin'],
            'eylem' => $veri['eylem'] ?? null,
            'eylem_linki' => $veri['eylem_linki'] ?? null,
            'planlanan_at' => $veri['planlanan_at'] ?? null,
        ], $request->file('gorsel'));

        return back()->with('basari', empty($veri['planlanan_at']) ? 'Gönderi birkaç dakika içinde Google’da yayınlanacak.' : 'Gönderi planlandı.');
    }

    public function fotografEkle(Request $request, IcerikAkisi $akis): RedirectResponse
    {
        $isletme = IsletmeGerekli::isletme($request);
        $veri = $request->validate([
            'dosyalar' => ['required', 'array', 'max:10'],
            'dosyalar.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=720,min_height=720'],
            'kategori' => ['required', Rule::enum(FotoKategori::class)],
            'aciklama' => ['nullable', 'string', 'max:200'],
        ], [
            'dosyalar.*.dimensions' => 'Google en az 720×720 piksel fotoğraf kabul ediyor.',
        ]);
        $this->yetki($request);

        foreach ($request->file('dosyalar') as $i => $dosya) {
            // Aynı anda gelen fotoğraflar günlere yayılır: Google profili doğal görünür
            $akis->fotografEkle($isletme, $request->user(), $dosya, $veri['kategori'], $veri['aciklama'] ?? null, $i === 0 ? null : now()->addDays($i));
        }

        return back()->with('basari', count($request->file('dosyalar')).' fotoğraf eklendi; günlere yayılarak yüklenecek.');
    }

    public function onayla(Request $request, string $tur, int $id, IcerikAkisi $akis): RedirectResponse
    {
        $akis->onayla($this->bul($request, $tur, $id), $request->user());

        return back()->with('basari', 'Onaylandı; planlanan saatte Google’da yayınlanacak.');
    }

    public function reddet(Request $request, string $tur, int $id, IcerikAkisi $akis): RedirectResponse
    {
        $akis->reddet($this->bul($request, $tur, $id), $request->user());

        return back()->with('basari', 'İçerik yayınlanmayacak.');
    }

    private function bul(Request $request, string $tur, int $id): Gonderi|Fotograf
    {
        $model = $tur === 'gonderi' ? Gonderi::class : Fotograf::class;

        return $model::where('team_id', IsletmeGerekli::isletme($request)->id)->findOrFail($id);
    }

    private function yetki(Request $request): void
    {
        abort_unless($request->user()->onaylayabilir(IsletmeGerekli::isletme($request)), 403, 'İçerik eklemek için işletme sahibi veya yöneticisi olmalısın.');
    }
}
