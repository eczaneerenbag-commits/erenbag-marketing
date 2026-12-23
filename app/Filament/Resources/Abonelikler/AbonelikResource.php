<?php

namespace App\Filament\Resources\Abonelikler;

use App\Filament\Resources\Abonelikler\Pages\ListAbonelikler;
use App\Models\Team;
use App\Moduller\Abonelik\AbonelikAkisi;
use App\Moduller\Abonelik\Enums\AbonelikDurumu;
use App\Moduller\Abonelik\Enums\Paket;
use App\Moduller\Abonelik\Models\Abonelik;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AbonelikResource extends Resource
{
    protected static ?string $model = Abonelik::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Satış ve tahsilat';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'abonelik';

    protected static ?string $pluralModelLabel = 'Abonelikler';

    protected static ?string $slug = 'abonelikler';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function yeniAksiyonu(): Action
    {
        return Action::make('yeni')->label('Abonelik başlat')->icon(Heroicon::OutlinedPlus)
            ->schema([
                Select::make('team_id')->label('İşletme')->options(fn () => Team::isletme()->orderBy('name')->pluck('name', 'id'))->searchable()->required(),
                Select::make('paket')->label('Paket')->options(Paket::secenekler())->required(),
                Select::make('donem')->label('Dönem')->options(['aylik' => 'Aylık', 'yillik' => 'Yıllık (peşin, stant seti hediye)'])->default('aylik')->required(),
                TextInput::make('tutar')->label('Dönem tutarı (KDV dahil)')->numeric()->minValue(1)->suffix('₺')->required(),
                Select::make('odeme_yontemi')->label('Ödeme')->options(['havale' => 'Havale / EFT', 'kart' => 'Kart'])->default('havale')->required(),
                DatePicker::make('baslangic')->label('Başlangıç')->default(today())->native(false)->displayFormat('d.m.Y')->required(),
                Textarea::make('notlar')->label('Not')->rows(2),
            ])
            ->action(function (array $data) {
                $a = app(AbonelikAkisi::class)->baslat(
                    Team::isletme()->whereKey($data['team_id'])->firstOrFail(), Paket::from($data['paket']), $data['donem'], (float) $data['tutar'],
                    $data['odeme_yontemi'], CarbonImmutable::parse($data['baslangic']), $data['notlar'] ?? null,
                );
                Notification::make()->title("{$a->team->name}: abonelik başladı, ilk tahsilat açıldı")->success()->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('team'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('team.name')->label('İşletme')->searchable()->weight('medium'),
                TextColumn::make('paket')->label('Paket')->formatStateUsing(fn (Paket $state) => $state->etiket()),
                TextColumn::make('donem')->label('Dönem')->formatStateUsing(fn ($state) => $state === 'yillik' ? 'Yıllık' : 'Aylık'),
                TextColumn::make('tutar')->label('Tutar')->money('TRY', locale: 'tr'),
                TextColumn::make('sonraki_odeme')->label('Sonraki ödeme')->date('d.m.Y'),
                TextColumn::make('durum')->label('Durum')->badge()->formatStateUsing(fn (AbonelikDurumu $state) => $state->etiket())->color(fn (AbonelikDurumu $state) => $state->renk()),
                IconColumn::make('stand_hediye')->label('Stant')->boolean()->alignCenter()
                    ->tooltip(fn (Abonelik $r) => $r->stand_hediye ? ($r->stand_teslim_at ? 'Teslim edildi '.$r->stand_teslim_at->format('d.m.Y') : 'Hediye stant teslim edilmedi') : null),
            ])
            ->filters([SelectFilter::make('durum')->label('Durum')->options(AbonelikDurumu::secenekler())])
            ->recordActions([
                Action::make('standTeslim')->label('Stant teslim edildi')->icon(Heroicon::OutlinedGift)->color('gray')
                    ->visible(fn (Abonelik $r) => $r->stand_hediye && ! $r->stand_teslim_at)->requiresConfirmation()
                    ->action(fn (Abonelik $r) => $r->update(['stand_teslim_at' => now()])),
                Action::make('iptal')->label('İptal')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Abonelik $r) => $r->durum !== AbonelikDurumu::Iptal)->requiresConfirmation()
                    ->modalDescription('Bekleyen tahsilatlar iptal edilir. İşletmenin durumunu ayrıca güncellemeyi unutma.')
                    ->action(fn (Abonelik $r) => app(AbonelikAkisi::class)->iptal($r)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAbonelikler::route('/')];
    }
}
