<?php

namespace App\Filament\Resources\DenetimKayitlari;

use App\Filament\Concerns\YalnizYonetici;
use App\Filament\Resources\DenetimKayitlari\Pages\ListDenetimKayitlari;
use App\Moduller\Denetim\Models\DenetimKaydi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Salt okunur denetim kaydı. */
class DenetimKaydiResource extends Resource
{
    use YalnizYonetici;

    protected static ?string $model = DenetimKaydi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'kayıt';

    protected static ?string $pluralModelLabel = 'Denetim kaydı';

    protected static ?string $slug = 'denetim';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'team']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Zaman')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('eylem')->label('Eylem')->formatStateUsing(fn (DenetimKaydi $r) => $r->etiket())->badge()->color('gray'),
                TextColumn::make('team.name')->label('İşletme')->placeholder('—')->searchable(),
                TextColumn::make('user.name')->label('Kim')->placeholder('Bağbot')->searchable(),
                TextColumn::make('ayrinti')->label('Ayrıntı')->state(fn (DenetimKaydi $r) => $r->ayrinti ? json_encode($r->ayrinti, JSON_UNESCAPED_UNICODE) : null)->placeholder('—')->limit(60)->toggleable(),
                TextColumn::make('ip')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('eylem')->label('Eylem')->options(DenetimKaydi::ETIKETLER),
                SelectFilter::make('team')->label('İşletme')->relationship('team', 'name')->searchable()->preload(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDenetimKayitlari::route('/')];
    }
}
