<?php

namespace App\Filament\Resources\YasalMetinler\Pages;

use App\Filament\Resources\YasalMetinler\YasalMetinResource;
use App\Moduller\Yasal\Models\YasalMetin;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewYasalMetin extends ViewRecord
{
    protected static string $resource = YasalMetinResource::class;

    public function getTitle(): string
    {
        return $this->kayit()->baslik;
    }

    protected function getHeaderActions(): array
    {
        return [
            YasalMetinResource::yeniSurumAksiyonu()->record($this->getRecord())
                ->after(fn () => $this->redirect(YasalMetinResource::getUrl('index'))),
            Action::make('sitede')->label('Sitede gör')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => url('/yasal/'.$this->kayit()->slug), shouldOpenInNewTab: true),
        ];
    }

    /** Kayıt bu sayfada her zaman YasalMetin'dır; tipini daraltır. */
    private function kayit(): YasalMetin
    {
        $kayit = $this->getRecord();
        if (! $kayit instanceof YasalMetin) {
            abort(404);
        }

        return $kayit;
    }
}
