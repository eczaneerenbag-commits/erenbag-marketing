<?php

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

// Komut sınıfları: app/Moduller/*/Komutlar (bootstrap/app.php'de yüklenir).
// Sunucuda cron: * * * * * cd /var/www/erenbag-marketing/guncel && php artisan schedule:run >> /dev/null 2>&1

Schedule::command('bagbot:yorumlari-cek')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
Schedule::command('bagbot:icerik-yayinla')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('bagbot:taslak-hatirlat')->hourly()->withoutOverlapping();
Schedule::command('bagbot:performans-cek')->dailyAt('06:00');
Schedule::command('bagbot:gunluk-ozet')->dailyAt('08:30');
Schedule::command('bagbot:haftalik-rapor')->weeklyOn(1, '07:00');
Schedule::command('bagbot:tahsilat-kontrol')->dailyAt('09:00');
Schedule::command('queue:prune-failed --hours=720')->daily();

Schedule::call(fn () => TeamInvitation::query()->whereNotNull('expires_at')->where('expires_at', '<', now())->delete())
    ->daily()->description('Süresi geçen davetleri sil');
