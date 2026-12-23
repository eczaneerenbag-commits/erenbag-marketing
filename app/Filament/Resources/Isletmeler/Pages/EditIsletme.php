<?php

namespace App\Filament\Resources\Isletmeler\Pages;

use App\Filament\Resources\Isletmeler\IsletmeResource;
use App\Models\Team;
use Filament\Resources\Pages\EditRecord;

class EditIsletme extends EditRecord
{
    protected static string $resource = IsletmeResource::class;

    protected function getHeaderActions(): array
    {
        return [IsletmeResource::yorumCekAksiyonu(), IsletmeResource::davetAksiyonu()];
    }

    public function getSubheading(): ?string
    {
        $r = $this->kayit();
        $g = $r->googleBaglantisi;

        return $g?->hazirMi()
            ? "Google: {$g->konum_basligi} ({$g->google_eposta})".($g->son_senkron_at ? ' · son senkron '.$g->son_senkron_at->diffForHumans() : '')
            : 'Google profili henüz bağlanmadı: işletme sahibi panel > Ayarlar’dan bağlar.';
    }

    /** Kayıt bu sayfada her zaman Team'dır; tipini daraltır. */
    private function kayit(): Team
    {
        $kayit = $this->getRecord();
        if (! $kayit instanceof Team) {
            abort(404);
        }

        return $kayit;
    }
}
