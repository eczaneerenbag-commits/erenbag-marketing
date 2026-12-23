<?php

namespace App\Filament\Resources\Abonelikler\Pages;

use App\Filament\Resources\Abonelikler\AbonelikResource;
use Filament\Resources\Pages\ListRecords;

class ListAbonelikler extends ListRecords
{
    protected static string $resource = AbonelikResource::class;

    protected function getHeaderActions(): array
    {
        return [AbonelikResource::yeniAksiyonu()];
    }
}
