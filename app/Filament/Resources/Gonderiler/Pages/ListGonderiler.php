<?php

namespace App\Filament\Resources\Gonderiler\Pages;

use App\Filament\Resources\Gonderiler\GonderiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGonderiler extends ListRecords
{
    protected static string $resource = GonderiResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Gönderi hazırla')];
    }
}
