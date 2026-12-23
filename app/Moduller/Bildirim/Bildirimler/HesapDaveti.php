<?php

namespace App\Moduller\Bildirim\Bildirimler;

use App\Models\Team;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ekip işletmeyi açınca sahibine giden "hesabını kur" e-postası (şifre belirleme bağlantısıyla). */
class HesapDaveti extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Team $isletme, public string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $link = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject("Bağbot paneline hoş geldin · {$this->isletme->name}")
            ->greeting("Merhaba {$notifiable->name},")
            ->line("**{$this->isletme->name}** için Bağbot panelin hazır. Buradan yorumları görebilir, yanıt taslaklarını onaylayabilir ve haftalık raporlarını izleyebilirsin.")
            ->action('Şifreni belirle ve giriş yap', $link)
            ->line('Bağlantı 60 dakika geçerlidir. Süresi dolarsa giriş ekranındaki “Şifremi unuttum” ile yenisini alabilirsin.')
            ->line('Google şifreni hiçbir zaman istemeyiz.')
            ->salutation('Erenbağ Marketing');
    }
}
