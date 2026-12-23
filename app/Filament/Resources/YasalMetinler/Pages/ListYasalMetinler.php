<?php

namespace App\Filament\Resources\YasalMetinler\Pages;

use App\Filament\Resources\YasalMetinler\YasalMetinResource;
use Filament\Resources\Pages\ListRecords;

class ListYasalMetinler extends ListRecords
{
    protected static string $resource = YasalMetinResource::class;

    public function getSubheading(): ?string
    {
        return 'Taslaklar hukukçu onayıyla "yayınla" denince sürüm 1 olur. Sitede her zaman en yüksek sürüm görünür.';
    }
}
