<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

class KontrolPaneli extends Dashboard
{
    protected static ?string $title = 'Kontrol paneli';

    protected static ?string $navigationLabel = 'Kontrol paneli';

    public function getSubheading(): ?string
    {
        return 'Bağbot’un bütün işletmelerdeki durumu. Ekipte bekleyen yorum varsa işletmeyi arayıp birlikte onaylayın.';
    }
}
