<?php

namespace App\Filament\Resources\Isletmeler\Pages;

use App\Filament\Resources\Isletmeler\IsletmeResource;
use App\Moduller\Isletme\IsletmeKurulumu;
use App\Moduller\Teklif\Models\TeklifTalebi;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;

/** Yeni işletme + sahibi. ?teklif={id} ile teklif talebinden ön doldurulur. */
class CreateIsletme extends CreateRecord
{
    protected static string $resource = IsletmeResource::class;

    #[Url]
    public ?int $teklif = null;

    protected function fillForm(): void
    {
        parent::fillForm();
        if ($this->teklif && ($t = TeklifTalebi::find($this->teklif))) {
            $mevcut = $this->form->getRawState();
            $this->form->fill([
                ...($mevcut instanceof Arrayable ? $mevcut->toArray() : $mevcut),
                'name' => $t->isletme_adi, 'sektor' => $t->sektor, 'telefon' => $t->telefon, 'ilce' => $t->ilce ?: 'Sandıklı',
                'sahip_ad' => $t->ad, 'sahip_eposta' => $t->eposta, 'sahip_telefon' => $t->telefon,
            ]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $sahip = ['ad' => $data['sahip_ad'], 'eposta' => $data['sahip_eposta'], 'telefon' => $data['sahip_telefon'] ?? null];
        unset($data['sahip_ad'], $data['sahip_eposta'], $data['sahip_telefon']);

        return app(IsletmeKurulumu::class)->olustur($data, $sahip, $this->teklif ? TeklifTalebi::find($this->teklif) : null);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'İşletme açıldı; sahibine hesap e-postası gönderildi.';
    }
}
