<?php

namespace App\Moduller\Bildirim\Bildirimler;

use App\Models\Team;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Onay bekleyen yanıt taslakları için hatırlatma. */
class TaslakHatirlatmasi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Team $isletme, public int $adet) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("✍️ {$this->adet} yanıt taslağı onayını bekliyor · {$this->isletme->name}")
            ->greeting('Onay bekleyen yanıtlar var')
            ->line("Bağbot **{$this->adet}** yoruma yanıt taslağı hazırladı. Yorum yapanlar yanıt bekliyor; hızlı yanıt Google’da güven verir.")
            ->action('Taslakları gör', route('panel.yorumlar', ['durum' => 'onay_bekliyor']))
            ->line('İstersen “Ekibe bırak” diyerek yanıtı bize bırakabilirsin.')
            ->salutation('Bağbot · Erenbağ Marketing');
    }
}
