<?php

namespace App\Moduller\Isletme;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Moduller\Bildirim\Bildirimler\HesapDaveti;
use App\Moduller\Denetim\Models\DenetimKaydi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Teklif\Enums\TeklifDurumu;
use App\Moduller\Teklif\Models\TeklifTalebi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Yeni müşteri işletmeyi açar (yalnız ekip, yönetim panelinden): işletme + sahibi + "hesabını kur" e-postası.
 * Sahip e-postası sistemde varsa mevcut hesap işletmeye sahip olarak eklenir.
 */
class IsletmeKurulumu
{
    /**
     * @param  array<string, mixed>  $isletme  Team alanları
     * @param  array{ad: string, eposta: string, telefon?: ?string}  $sahip
     */
    public function olustur(array $isletme, array $sahip, ?TeklifTalebi $teklif = null): Team
    {
        return DB::transaction(function () use ($isletme, $sahip, $teklif) {
            $team = Team::create([...$isletme, 'is_personal' => false, 'durum' => $isletme['durum'] ?? IsletmeDurumu::Kurulum]);

            $kullanici = User::whereRaw('LOWER(email) = ?', [Str::lower($sahip['eposta'])])->first();
            $yeniKullanici = $kullanici === null;
            $kullanici ??= User::forceCreate([
                'name' => $sahip['ad'],
                'email' => Str::lower($sahip['eposta']),
                'telefon' => $sahip['telefon'] ?? null,
                'password' => Str::password(32),
                'email_verified_at' => now(), // bağlantı e-postasına gidiyor; şifre belirlemek doğrulama sayılır
            ]);

            $team->memberships()->create(['user_id' => $kullanici->id, 'role' => TeamRole::Owner]);
            if (! $kullanici->current_team_id || $kullanici->currentTeam?->is_personal) {
                $kullanici->switchTeam($team);
            }

            $teklif?->update(['team_id' => $team->id, 'durum' => TeklifDurumu::Kazanildi]);
            DenetimKaydi::yaz('isletme.olusturuldu', $team, $team->id, ['sahip' => $kullanici->email]);

            DB::afterCommit(function () use ($kullanici, $team, $yeniKullanici) {
                if ($yeniKullanici) {
                    $kullanici->notify(new HesapDaveti($team, Password::broker()->createToken($kullanici)));
                }
            });

            return $team;
        });
    }

    /** Sahibe "hesabını kur" e-postasını yeniden gönderir. */
    public function davetYenile(Team $team): ?User
    {
        $sahip = $team->owner();
        if ($sahip instanceof User) {
            $sahip->notify(new HesapDaveti($team, Password::broker()->createToken($sahip)));
        }

        return $sahip instanceof User ? $sahip : null;
    }
}
