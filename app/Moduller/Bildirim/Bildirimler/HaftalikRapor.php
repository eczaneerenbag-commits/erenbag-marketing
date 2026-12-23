<?php

namespace App\Moduller\Bildirim\Bildirimler;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Pazartesi sabahı: geçen haftanın özeti + PDF rapor eki. */
class HaftalikRapor extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<string, mixed> $ozet DonemOzeti::hesapla() */
    public function __construct(public Team $isletme, public array $ozet, public string $pdfYolu, public string $dosyaAdi) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->ozet['performans'];
        $y = $this->ozet['yorum'];
        $d = fn (?int $x) => $x === null ? '' : ($x >= 0 ? " (▲ %{$x})" : ' (▼ %'.abs($x).')');

        return (new MailMessage)
            ->subject("📊 Haftalık rapor · {$this->isletme->name} · {$this->ozet['donem']['baslangic']} – {$this->ozet['donem']['bitis']}")
            ->greeting('Geçen hafta profilin')
            ->line("👀 **{$p['goruntulenme']['deger']}** kez görüntülendi".$d($p['goruntulenme']['degisim']))
            ->line("📞 **{$p['arama']['deger']}** arama · 🧭 **{$p['yol']['deger']}** yol tarifi · 🌐 **{$p['web']['deger']}** web tıklaması")
            ->line("⭐ **{$y['yeni']}** yeni yorum".($y['yeni'] ? " · ortalama {$y['ortalama']} ★" : '')." · yanıt oranı %{$y['yanit_orani']}")
            ->line("📍 Stant taraması: **{$this->ozet['stand']}**")
            ->line('Ayrıntılı rapor ekte (PDF).')
            ->action('Raporlar sayfası', route('panel.raporlar'))
            ->attach($this->pdfYolu, ['as' => $this->dosyaAdi, 'mime' => 'application/pdf'])
            ->salutation('Bağbot · Erenbağ Marketing');
    }
}
