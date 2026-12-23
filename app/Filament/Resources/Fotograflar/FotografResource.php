<?php

namespace App\Filament\Resources\Fotograflar;

use App\Filament\Resources\Fotograflar\Pages\ListFotograflar;
use App\Models\Team;
use App\Moduller\Icerik\Enums\FotoKategori;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\IcerikAkisi;
use App\Moduller\Icerik\Models\Fotograf;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Ekibin çektiği / düzenlediği fotoğraflar: toplu yükle → işletme onaylar → günlere yayılarak Google'a gider. */
class FotografResource extends Resource
{
    protected static ?string $model = Fotograf::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Bağbot';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'fotoğraf';

    protected static ?string $pluralModelLabel = 'Fotoğraflar';

    protected static ?string $slug = 'fotograflar';

    public static function topluYukleAksiyonu(): Action
    {
        return Action::make('yukle')->label('Fotoğraf yükle')->icon(Heroicon::OutlinedArrowUpTray)
            ->schema([
                Select::make('team_id')->label('İşletme')->options(fn () => Team::isletme()->orderBy('name')->pluck('name', 'id'))->searchable()->required()->live(),
                Select::make('kategori')->label('Kategori')->options(FotoKategori::secenekler())->default('ic_mekan')->required(),
                TextInput::make('aciklama')->label('Açıklama')->maxLength(200),
                FileUpload::make('dosyalar')->label('Fotoğraflar')->multiple()->maxFiles(20)->image()->disk('public')
                    ->directory(fn (Get $get) => 'icerik/'.($get('team_id') ?: 'genel'))->maxSize(5120)->required()
                    ->helperText('Google en az 720×720 piksel kabul eder. Fotoğraflar günde bir tane olacak şekilde planlanır.'),
            ])
            ->action(function (array $data) {
                $isletme = Team::isletme()->whereKey($data['team_id'])->firstOrFail();
                foreach (array_values($data['dosyalar']) as $i => $yol) {
                    app(IcerikAkisi::class)->fotografEkle($isletme, auth()->user(), $yol, $data['kategori'], $data['aciklama'] ?? null, now()->addDays($i)->setTime(11, 0));
                }
                Notification::make()->title(count($data['dosyalar']).' fotoğraf işletmenin onayına sunuldu')->success()->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('team'))
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('yol')->label('')->disk('public')->square()->size(64),
                TextColumn::make('team.name')->label('İşletme')->searchable()->weight('medium'),
                TextColumn::make('kategori')->label('Kategori')->formatStateUsing(fn (FotoKategori $state) => $state->etiket()),
                TextColumn::make('planlanan_at')->label('Plan')->dateTime('d.m.Y H:i')->placeholder('İlk fırsat'),
                TextColumn::make('durum')->label('Durum')->badge()->formatStateUsing(fn (IcerikDurumu $state) => $state->etiket())->color(fn (IcerikDurumu $state) => $state->renk())
                    ->description(fn (Fotograf $r) => $r->hata),
            ])
            ->filters([
                SelectFilter::make('durum')->label('Durum')->options(IcerikDurumu::secenekler()),
                SelectFilter::make('team')->label('İşletme')->relationship('team', 'name', fn ($query) => $query->isletme())->searchable()->preload(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListFotograflar::route('/')];
    }
}
