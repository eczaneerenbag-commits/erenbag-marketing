<?php

namespace App\Actions\Fortify;

use App\Actions\Teams\CreateTeam;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Kayıt yalnızca davetle: e-postaya gönderilmiş, süresi geçmemiş bir işletme daveti olmalı.
 * İşletme sahiplerinin hesabını ekip açar (IsletmeKurulumu).
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private CreateTeam $createTeam) {}

    /** @param array<string, string> $input */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'kvkk' => ['accepted'],
        ], ['kvkk.accepted' => 'Devam etmek için KVKK aydınlatma metnini onaylamalısın.'])->validate();

        $davetVar = TeamInvitation::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($input['email'])])
            ->whereNull('accepted_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->exists();

        if (! $davetVar) {
            throw ValidationException::withMessages(['email' => 'Bu e-posta için bir işletme daveti bulunamadı. Daveti aldığın e-posta adresini kullan.']);
        }

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'kvkk_onay_at' => now(),
            ]);

            $this->createTeam->handle($user, $user->name, isPersonal: true);

            return $user;
        });
    }
}
