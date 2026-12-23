<?php

namespace App\Filament\Resources\TeklifTalepleri\Pages;

use App\Filament\Resources\TeklifTalepleri\TeklifTalebiResource;
use App\Moduller\Teklif\Models\TeklifTalebi;
use Filament\Resources\Pages\EditRecord;

class EditTeklifTalebi extends EditRecord
{
    protected static string $resource = TeklifTalebiResource::class;

    public function getTitle(): string
    {
        return $this->kayit()->isletme_adi;
    }

    protected function getHeaderActions(): array
    {
        return [TeklifTalebiResource::musteriYapAksiyonu()];
    }

    /** Kayıt bu sayfada her zaman TeklifTalebi'dır; tipini daraltır. */
    private function kayit(): TeklifTalebi
    {
        $kayit = $this->getRecord();
        if (! $kayit instanceof TeklifTalebi) {
            abort(404);
        }

        return $kayit;
    }
}
