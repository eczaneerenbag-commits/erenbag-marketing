<?php

namespace App\Filament\Resources\Kullanicilar\Pages;

use App\Filament\Resources\Kullanicilar\KullaniciResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditKullanici extends EditRecord
{
    protected static string $resource = KullaniciResource::class;

    /** is_admin / is_ekip $fillable'da değil: yalnız burada, yönetici tarafından atanır */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->forceFill($data)->save();

        return $record;
    }
}
