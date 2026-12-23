<?php

namespace App\Moduller\Bildirim\Bildirimler;

use App\Moduller\Yorum\Models\Yorum;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 3★ ve altı yeni yorumda anlık uyarı e-postası (yanıt taslağıyla birlikte). */
class KotuYorumUyarisi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Yorum $yorum) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $y = $this->yorum->loadMissing('team', 'taslak');
        $yildiz = str_repeat('★', $y->puan).str_repeat('☆', 5 - $y->puan);

        $m = (new MailMessage)
            ->subject("⚠️ Yeni {$y->puan}★ yorum · {$y->team->name}")
            ->greeting('Yeni bir olumsuz yorum geldi')
            ->line("**{$y->team->name}** profiline **".($y->yazar_adi ?: 'bir müşteri')."** {$yildiz} verdi:")
            ->line($y->metin ? '“'.str_replace("\n", ' ', $y->metin).'”' : '(Yalnızca puan verilmiş.)');

        if ($y->taslak) {
            $m->line('**Bağbot’un yanıt taslağı:**')->line('“'.str_replace("\n", ' ', $y->taslak->metin).'”');
        }

        return $m->action('Taslağı incele ve onayla', route('panel.yorumlar', ['yorum' => $y->id]))
            ->line('Onayın olmadan hiçbir şey yayınlanmaz. 24 saat içinde yanıtlanmazsa ekibimiz seni arar.')
            ->salutation('Bağbot · Erenbağ Marketing');
    }
}
