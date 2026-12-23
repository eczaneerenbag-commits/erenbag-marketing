<?php

namespace App\Moduller\Yonetim\Komutlar;

use Illuminate\Console\Command;

/** php artisan admin:yap ornek@eposta.com   (--geri yetkiyi alır) */
class AdminYap extends Command
{
    use HesapBulVeyaOlusturur;

    protected $signature = 'admin:yap {email} {--geri : Yetkiyi geri al}';

    protected $description = 'Yönetim paneli yetkisi verir (hesap yoksa oluşturur)';

    public function handle(): int
    {
        $email = $this->argument('email');

        if ($this->option('geri')) {
            $user = $this->mevcutHesap($email);
            if (! $user) {
                return self::FAILURE;
            }
            $user->forceFill(['is_admin' => false])->save();
            $this->info("{$email} artık yönetici değil.");

            return self::SUCCESS;
        }

        $this->hesapBulVeyaOlustur($email)->forceFill(['is_admin' => true])->save();
        $this->info("{$email} yönetici. Giriş: ".url((string) config('site.admin_yolu')).'/login');

        return self::SUCCESS;
    }
}
