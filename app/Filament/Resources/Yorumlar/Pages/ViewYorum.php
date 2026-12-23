<?php

namespace App\Filament\Resources\Yorumlar\Pages;

use App\Filament\Resources\Yorumlar\YorumResource;
use App\Moduller\Yorum\Models\Yorum;
use Filament\Resources\Pages\ViewRecord;

class ViewYorum extends ViewRecord
{
    protected static string $resource = YorumResource::class;

    public function getTitle(): string
    {
        return $this->kayit()->team->name.' · '.$this->kayit()->puan.'★ yorum';
    }

    protected function getHeaderActions(): array
    {
        return [
            YorumResource::onaylaAksiyonu()->after(fn () => $this->refreshFormData(['durum', 'yanit_metni'])),
            YorumResource::yenidenYazAksiyonu(),
        ];
    }

    /** Kayıt bu sayfada her zaman Yorum'dır; tipini daraltır. */
    private function kayit(): Yorum
    {
        $kayit = $this->getRecord();
        if (! $kayit instanceof Yorum) {
            abort(404);
        }

        return $kayit;
    }
}
