<?php

namespace App\Filament\Resources\Fotograflar\Pages;

use App\Filament\Resources\Fotograflar\FotografResource;
use Filament\Resources\Pages\ListRecords;

class ListFotograflar extends ListRecords
{
    protected static string $resource = FotografResource::class;

    protected function getHeaderActions(): array
    {
        return [FotografResource::topluYukleAksiyonu()];
    }
}
