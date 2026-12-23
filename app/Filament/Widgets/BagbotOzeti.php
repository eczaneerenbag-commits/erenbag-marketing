<?php

namespace App\Filament\Widgets;

use App\Models\Team;
use App\Moduller\Abonelik\Enums\TahsilatDurumu;
use App\Moduller\Abonelik\Models\Tahsilat;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\Models\Gonderi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Teklif\Enums\TeklifDurumu;
use App\Moduller\Teklif\Models\TeklifTalebi;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BagbotOzeti extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $ekipte = Yorum::whereIn('durum', [YorumDurumu::Ekipte, YorumDurumu::YayinHatasi])->count();
        $kotu24 = Yorum::where('puan', '<=', 3)->where('yorum_tarihi', '>=', now()->subDay())->count();

        return [
            Stat::make('Aktif işletme', Team::isletme()->where('durum', IsletmeDurumu::Aktif)->count())
                ->description(Team::isletme()->where('durum', IsletmeDurumu::Kurulum)->count().' kurulumda'),
            Stat::make('Ekipte bekleyen yorum', $ekipte)->color($ekipte ? 'danger' : 'success')
                ->description(Yorum::where('durum', YorumDurumu::OnayBekliyor)->count().' yorum işletme onayında'),
            Stat::make('Son 24 saatte kötü yorum', $kotu24)->color($kotu24 ? 'warning' : 'success')->description('3★ ve altı'),
            Stat::make('Yeni teklif talebi', TeklifTalebi::where('durum', TeklifDurumu::Yeni)->count())
                ->description(Gonderi::where('durum', IcerikDurumu::OnayBekliyor)->count().' gönderi işletme onayında'),
            Stat::make('Geciken ödeme', Tahsilat::where('durum', TahsilatDurumu::Gecikti)->count())
                ->color(Tahsilat::where('durum', TahsilatDurumu::Gecikti)->exists() ? 'danger' : 'success')
                ->description(number_format((float) Tahsilat::whereIn('durum', [TahsilatDurumu::Bekliyor, TahsilatDurumu::Gecikti])->sum('tutar'), 0, ',', '.').' ₺ açık alacak'),
        ];
    }
}
