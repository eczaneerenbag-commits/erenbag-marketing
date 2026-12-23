<?php

namespace App\Filament\Resources\Yorumlar\Pages;

use App\Filament\Resources\Yorumlar\YorumResource;
use Filament\Resources\Pages\ListRecords;

class ListYorumlar extends ListRecords
{
    protected static string $resource = YorumResource::class;

    public function getSubheading(): ?string
    {
        return 'Varsayılan filtre: ekibe bırakılan, gönderilemeyen ve onay bekleyen yorumlar. İşletmenin onayı esastır; ekip yalnızca işletme ekibe bıraktığında ya da süre dolduğunda yayınlar.';
    }
}
