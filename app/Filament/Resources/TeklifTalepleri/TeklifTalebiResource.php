<?php

namespace App\Filament\Resources\TeklifTalepleri;

use App\Filament\Resources\Isletmeler\IsletmeResource;
use App\Filament\Resources\TeklifTalepleri\Pages\EditTeklifTalebi;
use App\Filament\Resources\TeklifTalepleri\Pages\ListTeklifTalepleri;
use App\Moduller\Teklif\Enums\TeklifDurumu;
use App\Moduller\Teklif\Models\TeklifTalebi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Vitrinden gelen teklif ve ücretsiz analiz talepleri: ara → teklif ver → müşteri yap. */
class TeklifTalebiResource extends Resource
{
    protected static ?string $model = TeklifTalebi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Satış ve tahsilat';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'talep';

    protected static ?string $pluralModelLabel = 'Teklif talepleri';

    protected static ?string $slug = 'teklif-talepleri';

    public static function getNavigationBadge(): ?string
    {
        $n = TeklifTalebi::where('durum', TeklifDurumu::Yeni)->count();

        return $n ? (string) $n : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Talep')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('tur')->label('Tür')->formatStateUsing(fn ($state) => $state === 'analiz' ? 'Ücretsiz profil analizi' : 'Teklif'),
                TextEntry::make('created_at')->label('Geldi')->dateTime('d.m.Y H:i'),
                TextEntry::make('ad')->label('Ad soyad'),
                TextEntry::make('isletme_adi')->label('İşletme'),
                TextEntry::make('telefon')->label('Telefon')->copyable()->url(fn (TeklifTalebi $r) => 'tel:'.preg_replace('/\s+/', '', $r->telefon)),
                TextEntry::make('eposta')->label('E-posta')->placeholder('—')->copyable(),
                TextEntry::make('sektor')->label('Sektör')->formatStateUsing(fn ($state) => config('site.sektorler')[$state] ?? $state)->placeholder('—'),
                TextEntry::make('ilce')->label('İlçe')->placeholder('—'),
                TextEntry::make('kaynak')->label('Kaynak (UTM)')->state(fn (TeklifTalebi $r) => $r->kaynakEtiketi())->columnSpanFull(),
                TextEntry::make('paket')->label('Paket')->formatStateUsing(fn ($state) => config('site.paketler')[$state] ?? $state)->placeholder('Belirtmedi'),
                TextEntry::make('google_linki')->label('Google profili')->placeholder('—')->url(fn ($state) => $state, shouldOpenInNewTab: true),
                TextEntry::make('mesaj')->label('Mesaj')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Takip')->columnSpan(1)->schema([
                Select::make('durum')->label('Durum')->options(TeklifDurumu::secenekler())->required(),
                Textarea::make('notlar')->label('Notlar')->rows(8),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('isletme_adi')->label('İşletme')->searchable()->weight('medium')->description(fn (TeklifTalebi $r) => $r->ad),
                TextColumn::make('tur')->label('Tür')->badge()->formatStateUsing(fn ($state) => $state === 'analiz' ? 'Analiz' : 'Teklif')->color(fn ($state) => $state === 'analiz' ? 'info' : 'primary'),
                TextColumn::make('telefon')->label('Telefon')->searchable()->copyable(),
                TextColumn::make('kaynak')->label('Kaynak')->state(fn (TeklifTalebi $r) => $r->kaynakEtiketi())->toggleable()->wrap(),
                TextColumn::make('sektor')->label('Sektör')->formatStateUsing(fn ($state) => config('site.sektorler')[$state] ?? $state)->toggleable(),
                TextColumn::make('durum')->label('Durum')->badge()->formatStateUsing(fn (TeklifDurumu $state) => $state->etiket())->color(fn (TeklifDurumu $state) => $state->renk()),
                TextColumn::make('created_at')->label('Geldi')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('durum')->label('Durum')->options(TeklifDurumu::secenekler())])
            ->recordActions([EditAction::make()->label('Aç'), static::musteriYapAksiyonu()]);
    }

    public static function musteriYapAksiyonu(): Action
    {
        return Action::make('musteriYap')->label('İşletme aç')->icon(Heroicon::OutlinedUserPlus)->color('success')
            ->visible(fn (TeklifTalebi $r) => $r->team_id === null)
            ->url(fn (TeklifTalebi $r) => IsletmeResource::getUrl('create', ['teklif' => $r->id]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeklifTalepleri::route('/'),
            'edit' => EditTeklifTalebi::route('/{record}'),
        ];
    }
}
