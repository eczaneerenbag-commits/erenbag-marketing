<?php

namespace App\Filament\Resources\Tahsilatlar;

use App\Filament\Resources\Tahsilatlar\Pages\ListTahsilatlar;
use App\Moduller\Abonelik\AbonelikAkisi;
use App\Moduller\Abonelik\Enums\TahsilatDurumu;
use App\Moduller\Abonelik\Models\Tahsilat;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Dönem ödemeleri. Havale geldiğinde "Ödendi" ile işaretlenir (fatura no ile). */
class TahsilatResource extends Resource
{
    protected static ?string $model = Tahsilat::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Satış ve tahsilat';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'tahsilat';

    protected static ?string $pluralModelLabel = 'Tahsilatlar';

    protected static ?string $slug = 'tahsilatlar';

    public static function getNavigationBadge(): ?string
    {
        $n = Tahsilat::where('durum', TahsilatDurumu::Gecikti)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['team', 'abonelik']))
            ->defaultSort('son_odeme_tarihi')
            ->columns([
                TextColumn::make('team.name')->label('İşletme')->searchable()->weight('medium'),
                TextColumn::make('donem_baslangic')->label('Dönem')->formatStateUsing(fn (Tahsilat $r) => $r->donem_baslangic->format('d.m.Y').' – '.$r->donem_bitis->format('d.m.Y')),
                TextColumn::make('tutar')->label('Tutar')->money('TRY', locale: 'tr')->summarize(Sum::make()->money('TRY', locale: 'tr')->label('Toplam')),
                TextColumn::make('son_odeme_tarihi')->label('Son ödeme')->date('d.m.Y')->sortable()
                    ->color(fn (Tahsilat $r) => $r->durum === TahsilatDurumu::Gecikti ? 'danger' : null),
                TextColumn::make('durum')->label('Durum')->badge()->formatStateUsing(fn (TahsilatDurumu $state) => $state->etiket())->color(fn (TahsilatDurumu $state) => $state->renk()),
                TextColumn::make('fatura_no')->label('Fatura')->placeholder('—'),
                TextColumn::make('odendi_at')->label('Ödendi')->date('d.m.Y')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('durum')->label('Durum')->options(TahsilatDurumu::secenekler())->default(null),
            ])
            ->recordActions([
                Action::make('odendi')->label('Ödendi')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Tahsilat $r) => in_array($r->durum, [TahsilatDurumu::Bekliyor, TahsilatDurumu::Gecikti], true))
                    ->schema([
                        TextInput::make('fatura_no')->label('Fatura / e-arşiv no')->maxLength(40),
                        Select::make('yontem')->label('Yöntem')->options(['havale' => 'Havale / EFT', 'kart' => 'Kart', 'nakit' => 'Nakit'])->default(fn (Tahsilat $r) => $r->yontem ?? 'havale')->required(),
                    ])
                    ->action(function (Tahsilat $r, array $data) {
                        app(AbonelikAkisi::class)->odendi($r, $data['fatura_no'] ?? null, $data['yontem']);
                        Notification::make()->title('Ödeme işlendi')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTahsilatlar::route('/')];
    }
}
