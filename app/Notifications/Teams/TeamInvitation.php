<?php

namespace App\Notifications\Teams;

use App\Models\TeamInvitation as TeamInvitationModel;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeamInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public TeamInvitationModel $invitation)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $team = $this->invitation->team;
        $inviter = $this->invitation->inviter;

        return (new MailMessage)
            ->subject("{$team->name} seni Bağbot paneline davet etti")
            ->greeting('Merhaba,')
            ->line("**{$inviter->name}**, seni **{$team->name}** işletmesinin Bağbot paneline davet etti. Panelde Google yorumlarını görebilir ve yetkine göre yanıtları onaylayabilirsin.")
            // Hesabı olan giriş yapar, olmayan davet bağlantısıyla kayıt olur
            ->action('Daveti kabul et', User::whereRaw('LOWER(email) = ?', [mb_strtolower($this->invitation->email)])->exists()
                ? route('login', ['invitation' => $this->invitation->code])
                : route('register', ['invitation' => $this->invitation->code]))
            ->line('Davet 7 gün geçerlidir. Bu daveti beklemiyorsan e-postayı dikkate alma.')
            ->salutation('Bağbot · Erenbağ Marketing');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invitation_id' => $this->invitation->id,
            'team_id' => $this->invitation->team_id,
            'team_name' => $this->invitation->team->name,
            'role' => $this->invitation->role->value,
        ];
    }
}
