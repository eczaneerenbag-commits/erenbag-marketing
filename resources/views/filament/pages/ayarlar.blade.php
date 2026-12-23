<x-filament-panels::page>
    <form wire:submit="kaydet" style="display:flex;flex-direction:column;gap:20px">
        {{ $this->form }}
        <div style="display:flex;gap:8px">
            <x-filament::button type="submit">Kaydet</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
