<?php

namespace App\Filament\Resources\Isletmeler\Pages;

use App\Filament\Resources\Isletmeler\IsletmeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIsletmeler extends ListRecords
{
    protected static string $resource = IsletmeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Yeni işletme')];
    }
}
