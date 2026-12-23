<?php

namespace App\Moduller\Rapor\Komutlar;

use App\Models\Team;
use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\GunlukOzet;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Yonlendirme\Models\LinkTaramasi;
use App\Moduller\Yorum\Enums\YorumDurumu;
use Illuminate\Console\Command;

/** 08:30 günlük özet. Bildirecek bir şey yoksa (yorum, bekleyen, planlı içerik yok) e-posta atılmaz. */
class GunlukOzetGonder extends Command
{
    protected $signature = 'bagbot:gunluk-ozet';

    protected $description = 'İşletmelere günlük özet e-postası gönderir';

    public function handle(): int
    {
        $dun = [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()];

        Team::isletme()->whereIn('durum', [IsletmeDurumu::Kurulum, IsletmeDurumu::Aktif])->each(function (Team $i) use ($dun) {
            $yeni = array_values($i->yorumlar()->whereBetween('yorum_tarihi', $dun)->latest('yorum_tarihi')->get()
                ->map(fn ($y) => ['yazar' => $y->yazar_adi ?: 'Google kullanıcısı', 'puan' => $y->puan, 'metin' => $y->metin])->all());
            $bekleyen = $i->yorumlar()->where('durum', YorumDurumu::OnayBekliyor)->count()
                + $i->gonderiler()->where('durum', IcerikDurumu::OnayBekliyor)->count()
                + $i->fotograflar()->where('durum', IcerikDurumu::OnayBekliyor)->count();
            $planli = $i->gonderiler()->where('durum', IcerikDurumu::Planlandi)->whereDate('planlanan_at', today())->count()
                + $i->fotograflar()->where('durum', IcerikDurumu::Planlandi)->whereDate('planlanan_at', today())->count();

            if ($yeni === [] && $bekleyen === 0 && $planli === 0) {
                return;
            }

            $gitti = Alicilar::isletmeye($i, new GunlukOzet($i, [
                'yeni' => $yeni,
                'bekleyen' => $bekleyen,
                'planli' => $planli,
                'tarama' => LinkTaramasi::whereHas('link', fn ($q) => $q->where('team_id', $i->id))->whereBetween('created_at', $dun)->count(),
                'puan' => round((float) $i->yorumlar()->avg('puan'), 1),
            ]), 'gunluk');

            if ($gitti) {
                $this->line("{$i->name}: gönderildi");
            }
        });

        return self::SUCCESS;
    }
}
