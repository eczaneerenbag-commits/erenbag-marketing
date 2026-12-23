<?php

namespace App\Moduller\Yonetim\Komutlar;

use App\Actions\Teams\CreateTeam;
use App\Models\User;

/** admin:yap ve ekip:yap: hesap yoksa ad ve şifre sorup oluşturur. */
trait HesapBulVeyaOlusturur
{
    protected function hesapBulVeyaOlustur(string $email): User
    {
        if ($user = User::where('email', $email)->first()) {
            return $user;
        }

        $this->line("{$email} ile kayıtlı hesap yok, yeni hesap oluşturuluyor.");
        $ad = $this->ask('Ad Soyad', 'Erenbağ Optik');
        $sifre = $this->sifreSor();

        $user = User::create(['name' => $ad, 'email' => $email, 'password' => $sifre]);
        $user->forceFill(['email_verified_at' => now()])->save();
        app(CreateTeam::class)->handle($user, $user->name."'s Team", isPersonal: true);

        return $user;
    }

    protected function mevcutHesap(string $email): ?User
    {
        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error("{$email} ile kayıtlı kullanıcı yok.");
        }

        return $user;
    }

    private function sifreSor(): string
    {
        while (true) {
            $sifre = (string) $this->secret('Şifre (en az 10 karakter, ekranda görünmez)');
            $tekrar = (string) $this->secret('Şifre tekrar');

            $hata = match (true) {
                strlen($sifre) < 10 => 'Şifre en az 10 karakter olmalı.',
                $sifre !== $tekrar => 'Şifreler eşleşmiyor.',
                default => null,
            };
            if (! $hata) {
                return $sifre;
            }
            $this->error($hata);
        }
    }
}
