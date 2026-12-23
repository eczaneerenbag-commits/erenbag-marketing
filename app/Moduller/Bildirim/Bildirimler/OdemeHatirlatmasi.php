<?php

namespace App\Moduller\Bildirim\Bildirimler;

use App\Moduller\Abonelik\Models\Tahsilat;
use App\Moduller\Site\Models\Ayar;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Yaklaşan ya da geciken abonelik ödemesi (havale bilgisiyle). */
class OdemeHatirlatmasi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Tahsilat $tahsilat, public bool $gecikti = false) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->tahsilat->loadMissing('team', 'abonelik');
        $h = Ayar::havaleHesabi();
        $tutar = number_format((float) $t->tutar, 2, ',', '.').' ₺';

        $m = (new MailMessage)
            ->subject(($this->gecikti ? 'Ödemen gecikti' : 'Ödeme hatırlatması')." · {$t->team->name}")
            ->greeting($this->gecikti ? 'Ödemeni henüz alamadık' : 'Yaklaşan ödemen')
            ->line("**{$t->abonelik->paket->etiket()}** paketinin {$t->donem_baslangic->format('d.m.Y')} – {$t->donem_bitis->format('d.m.Y')} dönemi: **{$tutar}**")
            ->line('Son ödeme tarihi: **'.$t->son_odeme_tarihi->format('d.m.Y').'**');

        if ($h['iban']) {
            $m->line("Havale / EFT: **{$h['alici']}** · {$h['banka']}")->line("IBAN: **{$h['iban']}**")->line("Açıklama: **{$t->team->name}**");
        }

        return $m->action('Abonelik sayfası', route('panel.abonelik'))
            ->line('Ödemeyi yaptıysan bu e-postayı dikkate alma; kayıt birkaç saat içinde güncellenir.')
            ->salutation('Erenbağ Marketing');
    }
}
