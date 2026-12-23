<?php

namespace App\Moduller\Rapor;

use App\Models\Team;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Rapor\Models\PerformansKaydi;
use App\Moduller\Yonlendirme\Models\LinkTaramasi;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use Carbon\CarbonInterface;

/**
 * Bir dönemin özeti (haftalık rapor, raporlar sayfası, günlük özet): performans, yorumlar, içerik, stand taramaları.
 * Önceki eşit uzunluktaki dönemle karşılaştırır.
 */
class DonemOzeti
{
    /** @return array<string, mixed> */
    public function hesapla(Team $isletme, CarbonInterface $baslangic, CarbonInterface $bitis): array
    {
        $gun = (int) $baslangic->diffInDays($bitis) + 1;
        $onceBas = $baslangic->subDays($gun);
        $onceBit = $baslangic->subDay();

        $simdi = $this->performans($isletme, $baslangic, $bitis);
        $once = $this->performans($isletme, $onceBas, $onceBit);

        $yorumlar = Yorum::where('team_id', $isletme->id)->whereBetween('yorum_tarihi', [$baslangic->startOfDay(), $bitis->endOfDay()]);
        $tumYorumlar = Yorum::where('team_id', $isletme->id);

        return [
            'donem' => ['baslangic' => $baslangic->translatedFormat('d M'), 'bitis' => $bitis->translatedFormat('d M Y'), 'gun' => $gun],
            'performans' => collect($simdi)->map(fn ($v, $k) => ['deger' => $v, 'degisim' => $this->degisim($v, $once[$k] ?? 0)])->all(),
            'gunluk' => PerformansKaydi::where('team_id', $isletme->id)->whereBetween('tarih', [$baslangic->toDateString(), $bitis->toDateString()])
                ->orderBy('tarih')->get()->map(fn (PerformansKaydi $p) => [
                    'tarih' => $p->tarih->translatedFormat('d M'),
                    'goruntulenme' => $p->goruntulenme(),
                    'etkilesim' => $p->web_tiklama + $p->arama_tiklama + $p->yol_tarifi,
                ])->all(),
            'yorum' => [
                'yeni' => (clone $yorumlar)->count(),
                'ortalama' => round((float) (clone $yorumlar)->avg('puan'), 1),
                'kotu' => (clone $yorumlar)->where('puan', '<=', 3)->count(),
                'yanitlanan' => (clone $yorumlar)->where('durum', YorumDurumu::Yanitlandi)->count(),
                'genel_puan' => round((float) (clone $tumYorumlar)->avg('puan'), 1),
                'toplam' => (clone $tumYorumlar)->count(),
                'yanit_orani' => $this->oran((clone $tumYorumlar)->where('durum', YorumDurumu::Yanitlandi)->count(), (clone $tumYorumlar)->count()),
            ],
            'icerik' => [
                'gonderi' => $isletme->gonderiler()->where('durum', IcerikDurumu::Yayinlandi)->whereBetween('yayinlandi_at', [$baslangic->startOfDay(), $bitis->endOfDay()])->count(),
                'fotograf' => $isletme->fotograflar()->where('durum', IcerikDurumu::Yayinlandi)->whereBetween('yayinlandi_at', [$baslangic->startOfDay(), $bitis->endOfDay()])->count(),
            ],
            'stand' => LinkTaramasi::whereHas('link', fn ($q) => $q->where('team_id', $isletme->id))
                ->whereBetween('created_at', [$baslangic->startOfDay(), $bitis->endOfDay()])->count(),
        ];
    }

    /** @return array<string, int> */
    private function performans(Team $isletme, CarbonInterface $bas, CarbonInterface $bit): array
    {
        $t = PerformansKaydi::where('team_id', $isletme->id)
            ->whereBetween('tarih', [$bas->toDateString(), $bit->toDateString()])
            ->selectRaw('COALESCE(SUM(arama_goruntulenme + harita_goruntulenme),0) g, COALESCE(SUM(web_tiklama),0) w, COALESCE(SUM(arama_tiklama),0) a, COALESCE(SUM(yol_tarifi),0) y')
            ->toBase()
            ->first();

        return ['goruntulenme' => (int) ($t->g ?? 0), 'web' => (int) ($t->w ?? 0), 'arama' => (int) ($t->a ?? 0), 'yol' => (int) ($t->y ?? 0)];
    }

    private function degisim(int $simdi, int $once): ?int
    {
        return $once > 0 ? (int) round(($simdi - $once) / $once * 100) : null;
    }

    private function oran(int $pay, int $payda): int
    {
        return $payda > 0 ? (int) round($pay / $payda * 100) : 0;
    }
}
