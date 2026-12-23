<?php

namespace App\Filament\Resources\Gonderiler\Pages;

use App\Filament\Resources\Gonderiler\GonderiResource;
use App\Models\Team;
use App\Moduller\Icerik\IcerikAkisi;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGonderi extends CreateRecord
{
    protected static string $resource = GonderiResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $isletme = Team::isletme()->whereKey($data['team_id'])->firstOrFail();
        $gorsel = $data['gorsel_yolu'] ?? null;

        return app(IcerikAkisi::class)->gonderiOlustur($isletme, auth()->user(), [
            'tur' => (string) $data['tur'],
            'baslik' => $data['baslik'] ?? null,
            'metin' => (string) $data['metin'],
            'eylem' => $data['eylem'] ?? null,
            'eylem_linki' => $data['eylem_linki'] ?? null,
            'planlanan_at' => $data['planlanan_at'] ?? null,
        ], $gorsel);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Gönderi hazırlandı; işletmenin onayına sunuldu.';
    }

    protected function getRedirectUrl(): string
    {
        return GonderiResource::getUrl('index');
    }
}
