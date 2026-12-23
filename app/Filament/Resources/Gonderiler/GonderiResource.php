<?php

namespace App\Filament\Resources\Gonderiler;

use App\Filament\Resources\Gonderiler\Pages\CreateGonderi;
use App\Filament\Resources\Gonderiler\Pages\ListGonderiler;
use App\Models\Team;
use App\Moduller\Icerik\Enums\GonderiTuru;
use App\Moduller\Icerik\Enums\IcerikDurumu;
use App\Moduller\Icerik\IcerikAkisi;
use App\Moduller\Icerik\Models\Gonderi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Ekibin hazırladığı Google gönderileri. Ekip hazırlar → işletme panelden onaylar → planlanan saatte yayınlanır. */
class GonderiResource extends Resource
{
    protected static ?string $model = Gonderi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Bağbot';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'gönderi';

    protected static ?string $pluralModelLabel = 'Gönderiler';

    protected static ?string $slug = 'gonderiler';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('team_id')->label('İşletme')->options(fn () => Team::isletme()->orderBy('name')->pluck('name', 'id'))->searchable()->required()->live(),
                Select::make('tur')->label('Tür')->options(GonderiTuru::secenekler())->default('guncelleme')->required(),
                TextInput::make('baslik')->label('Başlık')->maxLength(58),
                DateTimePicker::make('planlanan_at')->label('Yayın zamanı')->native(false)->seconds(false)->minDate(now())
                    ->helperText('İşletme onayladıktan sonra bu saatte yayınlanır. Boşsa onay anında.'),
                Textarea::make('metin')->label('Metin')->required()->rows(6)->maxLength(Gonderi::AZAMI_UZUNLUK)->columnSpanFull(),
                Select::make('eylem')->label('Düğme')->options(GonderiTuru::eylemler())->live(),
                TextInput::make('eylem_linki')->label('Düğme bağlantısı')->url()->maxLength(255)
                    ->visible(fn (Get $get) => filled($get('eylem')) && $get('eylem') !== 'CALL')->required(fn (Get $get) => filled($get('eylem')) && $get('eylem') !== 'CALL'),
                FileUpload::make('gorsel_yolu')->label('Görsel')->image()->disk('public')->directory(fn (Get $get) => 'icerik/'.($get('team_id') ?: 'genel'))
                    ->maxSize(5120)->imageEditor()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('team'))
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('gorsel_yolu')->label('')->disk('public')->square()->size(48),
                TextColumn::make('team.name')->label('İşletme')->searchable()->weight('medium'),
                TextColumn::make('metin')->label('Gönderi')->limit(70)->wrap()->description(fn (Gonderi $r) => $r->tur->etiket().($r->baslik ? ' · '.$r->baslik : '')),
                TextColumn::make('planlanan_at')->label('Plan')->dateTime('d.m.Y H:i')->placeholder('İlk fırsat'),
                TextColumn::make('durum')->label('Durum')->badge()->formatStateUsing(fn (IcerikDurumu $state) => $state->etiket())->color(fn (IcerikDurumu $state) => $state->renk())
                    ->description(fn (Gonderi $r) => $r->hata),
            ])
            ->filters([
                SelectFilter::make('durum')->label('Durum')->options(IcerikDurumu::secenekler()),
                SelectFilter::make('team')->label('İşletme')->relationship('team', 'name', fn ($query) => $query->isletme())->searchable()->preload(),
            ])
            ->recordActions([
                Action::make('tekrarDene')->label('Tekrar dene')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->visible(fn (Gonderi $r) => $r->durum === IcerikDurumu::Hata)
                    ->action(fn (Gonderi $r) => Notification::make()->title(app(IcerikAkisi::class)->yayinla($r) ? 'Yayınlandı' : 'Yine gönderilemedi: '.$r->fresh()->hata)->send()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGonderiler::route('/'),
            'create' => CreateGonderi::route('/yeni'),
        ];
    }
}
