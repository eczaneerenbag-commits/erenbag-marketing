<?php

namespace App\Moduller\Bildirim\Bildirimler;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Her sabah 08:30: dünkü yorumlar, onay bekleyenler, bugünkü paylaşımlar. */
class GunlukOzet extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array{yeni: list<array{yazar: string, puan: int, metin: ?string}>, bekleyen: int, planli: int, tarama: int, puan: float} $veri */
    public function __construct(public Team $isletme, public array $veri) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $v = $this->veri;
        $m = (new MailMessage)
            ->subject("☀️ Günaydın! Dün profilinde neler oldu? · {$this->isletme->name}")
            ->greeting('Günaydın!')
            ->line('**'.count($v['yeni']).' yeni yorum**'.($v['puan'] ? " · genel puan {$v['puan']} ★" : ''));

        foreach (array_slice($v['yeni'], 0, 5) as $y) {
            $m->line(str_repeat('★', $y['puan']).' **'.$y['yazar'].'**'.($y['metin'] ? ': '.str($y['metin'])->limit(140) : ''));
        }

        $m->line("✍️ **{$v['bekleyen']}** taslak onayını bekliyor")
            ->line("📷 Bugün **{$v['planli']}** paylaşım planlı")
            ->line("📍 Dün standın **{$v['tarama']}** kez okutuldu");

        return $m->action('Panele git', route('panel.ozet'))
            ->line('Bu e-postayı panel > Ayarlar > Bildirimler’den kapatabilirsin.')
            ->salutation('Bağbot · Erenbağ Marketing');
    }
}
