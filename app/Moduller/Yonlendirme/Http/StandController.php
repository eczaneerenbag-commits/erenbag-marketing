<?php

namespace App\Moduller\Yonlendirme\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Yonlendirme\Models\KisaLink;
use App\Moduller\Yonlendirme\QrKodu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Panel > Standlar: QR / NFC linkleri, tarama sayıları, baskıya hazır QR. */
class StandController extends Controller
{
    public function index(Request $request): Response
    {
        $isletme = IsletmeGerekli::isletme($request);

        return Inertia::render('panel/Standlar', [
            'linkler' => $isletme->kisaLinkler()->latest('id')->get()->map->panel(),
            'turler' => KisaLink::TURLER,
            'oneriler' => [
                'google_yorum' => $isletme->google_yorum_linki,
                'instagram' => $isletme->instagram,
                'web' => $isletme->web_sitesi,
            ],
            'son30' => $isletme->kisaLinkler()->withCount(['taramalar' => fn ($q) => $q->where('created_at', '>=', now()->subDays(30))])
                ->get()->sum('taramalar_count'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isletme = IsletmeGerekli::isletme($request);
        $this->yetki($request);
        $veri = $this->dogrula($request);

        $isletme->kisaLinkler()->create([
            'etiket' => $veri['etiket'],
            'hedef_turu' => $veri['hedef_turu'],
            'hedef_url' => KisaLink::hedefOlustur($veri['hedef_turu'], $veri['hedef']),
        ]);

        return back()->with('basari', 'Stand linki oluşturuldu. QR kodunu indirip baskıya gönderebilirsin.');
    }

    public function update(Request $request, KisaLink $link): RedirectResponse
    {
        $this->sahiplik($request, $link);
        $this->yetki($request);
        $veri = $this->dogrula($request, guncelleme: true);

        $link->update(array_filter([
            'etiket' => $veri['etiket'] ?? null,
            'hedef_turu' => $veri['hedef_turu'] ?? null,
            'hedef_url' => isset($veri['hedef']) ? KisaLink::hedefOlustur($veri['hedef_turu'] ?? $link->hedef_turu, $veri['hedef']) : null,
        ], fn ($v) => $v !== null) + (array_key_exists('aktif', $veri) ? ['aktif' => (bool) $veri['aktif']] : []));

        return back()->with('basari', 'Stand linki güncellendi. Basılı QR aynı kalır.');
    }

    public function destroy(Request $request, KisaLink $link): RedirectResponse
    {
        $this->sahiplik($request, $link);
        $this->yetki($request);
        $link->delete();

        return back()->with('basari', 'Link silindi. Bu linkle basılmış standlar artık ana sayfamıza yönlenir.');
    }

    public function qr(Request $request, KisaLink $link): \Illuminate\Http\Response
    {
        $this->sahiplik($request, $link);

        return response(QrKodu::svg($link->adres($request->query('kanal') === 'nfc' ? 'nfc' : 'qr')), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => ($request->boolean('indir') ? 'attachment' : 'inline').'; filename="qr-'.str($link->etiket)->slug().'.svg"',
        ]);
    }

    /** @return array<string, mixed> */
    private function dogrula(Request $request, bool $guncelleme = false): array
    {
        $g = $guncelleme ? 'sometimes' : 'required';

        return $request->validate([
            'etiket' => [$g, 'string', 'max:80'],
            'hedef_turu' => [$g, Rule::in(array_keys(KisaLink::TURLER))],
            'hedef' => [$g, 'string', 'max:500', function ($a, $v, $hata) use ($request) {
                $url = KisaLink::hedefOlustur($request->input('hedef_turu', 'web'), (string) $v);
                if (! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with($url, 'https://')) {
                    $hata('Geçerli bir https:// bağlantısı ya da Instagram kullanıcı adı gir.');
                }
            }],
            'aktif' => ['sometimes', 'boolean'],
        ]);
    }

    private function sahiplik(Request $request, KisaLink $link): void
    {
        abort_unless($link->team_id === IsletmeGerekli::isletme($request)->id, 404);
    }

    private function yetki(Request $request): void
    {
        abort_unless($request->user()->onaylayabilir(IsletmeGerekli::isletme($request)), 403);
    }
}
