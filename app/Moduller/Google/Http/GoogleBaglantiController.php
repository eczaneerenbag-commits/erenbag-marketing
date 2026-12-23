<?php

namespace App\Moduller\Google\Http;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Google\Contracts\GoogleIstemcisi;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Google\Istemciler\SahteGoogleIstemcisi;
use App\Moduller\Google\Models\GoogleBaglantisi;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Rapor\PerformansSenkronu;
use App\Moduller\Yorum\YorumSenkronu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as OAuthKullanici;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * Google İşletme Profili bağlantısı (OAuth 2.0, kapsam: business.manage).
 * Şifre hiçbir zaman istenmez; refresh token şifreli saklanır. Sahte sürücüde Google'a gidilmeden bağlanır.
 */
class GoogleBaglantiController extends Controller
{
    private const KAPSAM = 'https://www.googleapis.com/auth/business.manage';

    public function __construct(private GoogleIstemcisi $google) {}

    public function yonlendir(Request $request): RedirectResponse|SymfonyRedirect
    {
        $this->yetki($request);

        if ($this->google instanceof SahteGoogleIstemcisi) {
            return $this->kaydet($request, 'ornek@isletme.com', 'sahte-erisim', 'sahte-yenileme', 3600);
        }

        return $this->surucu()
            ->scopes([self::KAPSAM])
            ->with(['access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true'])
            ->redirect();
    }

    /** Google sürücüsü OAuth2 (token, refreshToken, scopes) tiplerini döndürür. */
    private function surucu(): GoogleProvider
    {
        $surucu = Socialite::driver('google');
        if (! $surucu instanceof GoogleProvider) {
            throw new GoogleHatasi('Google OAuth sürücüsü yapılandırılmamış.');
        }

        return $surucu;
    }

    public function donus(Request $request): RedirectResponse
    {
        $this->yetki($request);
        if ($request->has('error')) {
            return redirect()->route('panel.ayarlar')->with('hata', 'Google bağlantısı iptal edildi.');
        }

        try {
            $g = $this->surucu()->user();
        } catch (\Throwable) {
            return redirect()->route('panel.ayarlar')->with('hata', 'Google’dan yanıt alınamadı, lütfen tekrar dene.');
        }

        if (! $g instanceof OAuthKullanici || ! in_array(self::KAPSAM, $g->approvedScopes ?: [self::KAPSAM], true)) {
            return redirect()->route('panel.ayarlar')->with('hata', 'İşletme profilini yönetme izni verilmedi. Bağlanırken izin kutusunu işaretlemelisin.');
        }

        return $this->kaydet($request, $g->getEmail(), $g->token, $g->refreshToken, (int) $g->expiresIn);
    }

    public function konumSec(Request $request, YorumSenkronu $yorumlar, PerformansSenkronu $performans): RedirectResponse
    {
        $isletme = $this->yetki($request);
        $veri = $request->validate(['konum' => ['required', 'string']]);
        $baglanti = $isletme->googleBaglantisi ?? abort(404);

        $secilen = collect((array) session('google_konumlari', []))->firstWhere('konumAdi', $veri['konum']);
        abort_unless($secilen, 422, 'Konum bulunamadı, bağlantıyı yenile.');

        $baglanti->update([
            'hesap_adi' => $secilen['hesapAdi'], 'konum_adi' => $secilen['konumAdi'], 'konum_basligi' => $secilen['baslik'],
            'durum' => 'bagli', 'son_hata' => null,
        ]);
        if ($secilen['yorumLinki'] && ! $isletme->google_yorum_linki) {
            $isletme->update(['google_yorum_linki' => $secilen['yorumLinki']]);
        }
        session()->forget('google_konumlari');
        DenetimKaydi::yaz('google.konum_secildi', $baglanti, ayrinti: ['konum' => $secilen['baslik']]);

        try {
            $s = $yorumlar->senkronla($isletme->fresh());
            $performans->senkronla($isletme, 30);
        } catch (GoogleHatasi $e) {
            return redirect()->route('panel.ayarlar')->with('hata', 'Konum kaydedildi ama yorumlar çekilemedi: '.$e->getMessage());
        }

        return redirect()->route('panel.yorumlar')->with('basari', "Google profili bağlandı. {$s['yeni']} yorum alındı; Bağbot taslakları hazırlıyor.");
    }

    public function kes(Request $request): RedirectResponse
    {
        $isletme = $this->yetki($request);
        if ($b = $isletme->googleBaglantisi) {
            DenetimKaydi::yaz('google.kesildi', $b);
            $b->delete();
        }

        return back()->with('basari', 'Google bağlantısı kesildi. İzni Google hesabının güvenlik ayarlarından da kaldırabilirsin.');
    }

    private function kaydet(Request $request, ?string $eposta, string $token, ?string $yenileme, int $sure): RedirectResponse
    {
        $isletme = IsletmeGerekli::isletme($request);
        $mevcut = $isletme->googleBaglantisi;

        $baglanti = GoogleBaglantisi::updateOrCreate(['team_id' => $isletme->id], [
            'baglayan_id' => $request->user()->id,
            'google_eposta' => $eposta,
            'access_token' => $token,
            // Google refresh token'ı yalnızca ilk onayda verir; yoksa eskisi korunur
            'refresh_token' => $yenileme ?: $mevcut?->refresh_token,
            'token_bitis_at' => now()->addSeconds($sure ?: 3600),
            'durum' => 'konum_secilmedi',
            'son_hata' => null,
        ]);
        DenetimKaydi::yaz('google.baglandi', $baglanti, ayrinti: ['eposta' => $eposta]);

        try {
            $konumlar = $this->google->konumlar($baglanti->setRelation('team', $isletme));
        } catch (GoogleHatasi $e) {
            $baglanti->hataKaydet($e->getMessage(), $e->yetkiSorunu);

            return redirect()->route('panel.ayarlar')->with('hata', $e->getMessage());
        }

        if ($konumlar === []) {
            return redirect()->route('panel.ayarlar')->with('hata', 'Bu Google hesabında yönettiğin bir işletme profili bulunamadı. Profilin sahibi ya da yöneticisi olan hesapla bağlan.');
        }

        session()->put('google_konumlari', array_map(fn ($k) => $k->dizi(), $konumlar));

        return redirect()->route('panel.ayarlar')->with('basari', 'Google hesabı bağlandı. Şimdi işletmeni seç.');
    }

    private function yetki(Request $request): Team
    {
        $isletme = IsletmeGerekli::isletme($request);
        abort_unless($request->user()->onaylayabilir($isletme), 403, 'Google bağlantısını yalnızca işletme sahibi veya yöneticisi yapabilir.');

        return $isletme;
    }
}
