<?php

namespace App\Moduller\Bildirim\Bildirimler;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ajans ekibine iç bildirim: yeni teklif, ekibe bırakılan yorum, geciken ödeme, Google bağlantı hatası. */
class EkipBildirimi extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $satirlar */
    public function __construct(public string $baslik, public array $satirlar, public ?string $link = null, public string $dugme = 'Panelde aç') {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = (new MailMessage)->subject('[Ekip] '.$this->baslik)->greeting($this->baslik);
        foreach ($this->satirlar as $s) {
            $m->line($s);
        }
        if ($this->link) {
            $m->action($this->dugme, $this->link);
        }

        return $m->salutation('Bağbot');
    }
}
