<?php

namespace App\Filament\Resources\Kullanicilar\Pages;

use App\Filament\Resources\Kullanicilar\KullaniciResource;
use Filament\Resources\Pages\ListRecords;

class ListKullanicilar extends ListRecords
{
    protected static string $resource = KullaniciResource::class;

    public function getSubheading(): ?string
    {
        return 'İşletme sahiplerini “İşletmeler > Yeni işletme” ile açarsın; çalışanlar panelden davet edilir. Ekip üyesi eklemek için: php artisan ekip:yap eposta';
    }
}
