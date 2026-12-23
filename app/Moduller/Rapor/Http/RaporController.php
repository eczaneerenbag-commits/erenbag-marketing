<?php

namespace App\Moduller\Rapor\Http;

use App\Http\Controllers\Controller;
use App\Moduller\Panel\Http\IsletmeGerekli;
use App\Moduller\Rapor\DonemOzeti;
use App\Moduller\Rapor\ProfilSagligi;
use App\Moduller\Rapor\RaporPdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RaporController extends Controller
{
    public const DONEMLER = ['7' => 'Son 7 gün', '28' => 'Son 28 gün', '90' => 'Son 90 gün'];

    public function index(Request $request, DonemOzeti $ozet, ProfilSagligi $saglik): Response
    {
        $isletme = IsletmeGerekli::isletme($request);
        [$bas, $bit, $gun] = $this->donem($request);

        return Inertia::render('panel/Raporlar', [
            'ozet' => $ozet->hesapla($isletme, $bas, $bit),
            'saglik' => $saglik->hesapla($isletme),
            'donem' => $gun,
            'donemler' => self::DONEMLER,
            'puanDagilimi' => collect(range(5, 1))->map(fn ($p) => [
                'puan' => $p, 'adet' => $isletme->yorumlar()->where('puan', $p)->count(),
            ]),
            'standlar' => $isletme->kisaLinkler()->orderByDesc('tarama_sayisi')->limit(5)->get(['etiket', 'tarama_sayisi', 'hedef_turu']),
        ]);
    }

    public function pdf(Request $request, RaporPdf $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $isletme = IsletmeGerekli::isletme($request);
        [$bas, $bit] = $this->donem($request);

        return response($pdf->olustur($isletme, $bas, $bit), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf->dosyaAdi($isletme, $bit).'"',
        ]);
    }

    /**
     * Performans verisi ~2 gün gecikmeli: dönem dünden geriye.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}
     */
    private function donem(Request $request): array
    {
        $gun = array_key_exists((string) $request->query('donem'), self::DONEMLER) ? (string) $request->query('donem') : '28';
        $bit = CarbonImmutable::yesterday();

        return [$bit->subDays((int) $gun - 1), $bit, $gun];
    }
}
