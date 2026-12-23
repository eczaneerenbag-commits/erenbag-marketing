<?php

namespace App\Moduller\Yonetim\Komutlar;

use Illuminate\Console\Command;

/** php artisan ekip:yap ornek@eposta.com   (--geri yetkiyi alır). Ekip: onay kuyruğu, işletmeler; ayarlar hariç. */
class EkipYap extends Command
{
    use HesapBulVeyaOlusturur;

    protected $signature = 'ekip:yap {email} {--geri : Yetkiyi geri al}';

    protected $description = 'Ajans ekibi yetkisi verir (yönetim paneline girer, ayarları değiştiremez)';

    public function handle(): int
    {
        $email = $this->argument('email');

        if ($this->option('geri')) {
            $user = $this->mevcutHesap($email);
            if (! $user) {
                return self::FAILURE;
            }
            $user->forceFill(['is_ekip' => false])->save();
            $this->info("{$email} artık ekipte değil.");

            return self::SUCCESS;
        }

        $this->hesapBulVeyaOlustur($email)->forceFill(['is_ekip' => true])->save();
        $this->info("{$email} ekipte. Giriş: ".url((string) config('site.admin_yolu')).'/login');

        return self::SUCCESS;
    }
}
