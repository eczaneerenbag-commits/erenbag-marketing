<?php

namespace App\Moduller\Yorum\Komutlar;

use App\Moduller\Bildirim\Alicilar;
use App\Moduller\Bildirim\Bildirimler\EkipBildirimi;
use App\Moduller\Bildirim\Bildirimler\TaslakHatirlatmasi;
use App\Moduller\Site\Models\Ayar;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use Illuminate\Console\Command;

/**
 * Saatte bir:
 * 1) Süresini geçen onaysız taslaklar için işletmeye tek hatırlatma (işletme başına toplu).
 * 2) Süresinde yanıtlanmayan kötü yorumlar ekibe düşer; ekip arar.
 */
class TaslakHatirlat extends Command
{
    protected $signature = 'bagbot:taslak-hatirlat';

    protected $description = 'Onay bekleyen taslakları hatırlatır, yanıtsız kötü yorumları ekibe aktarır';

    public function handle(): int
    {
        $saat = (int) Ayar::al('bagbot.hatirlatma_saat', 24);
        $sinir = now()->subHours($saat);

        $bekleyenler = Yorum::with('team')
            ->where('durum', YorumDurumu::OnayBekliyor)
            ->whereNull('hatirlatma_at')
            ->whereHas('taslaklar', fn ($q) => $q->where('durum', 'bekliyor')->where('created_at', '<=', $sinir))
            ->get();

        foreach ($bekleyenler->groupBy('team_id') as $grup) {
            $isletme = $grup->first()->team;
            Alicilar::isletmeye($isletme, new TaslakHatirlatmasi($isletme, $grup->count()), 'hatirlatma');
            Yorum::whereKey($grup->modelKeys())->update(['hatirlatma_at' => now()]);
            $this->line("{$isletme->name}: {$grup->count()} taslak hatırlatıldı");
        }

        // Kötü yorum süresinde yanıtlanmadı → ekip devralır
        $kotuler = $bekleyenler->filter(fn (Yorum $y) => $y->kotuMu());
        foreach ($kotuler as $y) {
            $y->update(['durum' => YorumDurumu::Ekipte]);
            Alicilar::ekibe(new EkipBildirimi(
                "{$saat} saattir yanıtsız {$y->puan}★ yorum · {$y->team->name}",
                ['İşletmeyi arayıp yanıtı birlikte onaylayın.', '**'.($y->yazar_adi ?: 'Google kullanıcısı').':** '.($y->metin ?: '(yalnızca puan)'), 'İşletme telefonu: '.($y->team->telefon ?: '—')],
                url(config('site.admin_yolu').'/yorumlar/'.$y->id),
            ));
        }

        return self::SUCCESS;
    }
}
