<?php

namespace App\Filament\Resources\Isletmeler;

use App\Filament\Resources\Isletmeler\Pages\CreateIsletme;
use App\Filament\Resources\Isletmeler\Pages\EditIsletme;
use App\Filament\Resources\Isletmeler\Pages\ListIsletmeler;
use App\Models\Team;
use App\Moduller\Google\GoogleHatasi;
use App\Moduller\Isletme\Enums\IsletmeDurumu;
use App\Moduller\Isletme\IsletmeKurulumu;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\YorumSenkronu;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Müşteri işletmeler (başlangıç kitindeki "team", kişisel ekipler hariç). */
class IsletmeResource extends Resource
{
    protected static ?string $model = Team::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Müşteriler';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'işletme';

    protected static ?string $pluralModelLabel = 'İşletmeler';

    protected static ?string $slug = 'isletmeler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_personal', false)->with(['googleBaglantisi', 'abonelik'])
            ->withCount(['yorumlar as acik_yorum' => fn ($q) => $q->whereIn('durum', YorumDurumu::acik())]);
    }

    /** @return list<Component> */
    public static function isletmeAlanlari(): array
    {
        return [
            Section::make('İşletme')->columns(2)->schema([
                TextInput::make('name')->label('İşletme adı')->required()->maxLength(120),
                Select::make('sektor')->label('Sektör')->options(config('site.sektorler')),
                Select::make('durum')->label('Durum')->options(IsletmeDurumu::secenekler())->default(IsletmeDurumu::Kurulum->value)->required()
                    ->helperText('Bağbot yalnızca “Kurulumda” ve “Aktif” işletmelerde çalışır ve e-posta gönderir.'),
                TextInput::make('telefon')->label('Telefon')->tel()->maxLength(20),
                TextInput::make('eposta')->label('E-posta')->email()->maxLength(255),
                TextInput::make('web_sitesi')->label('Web sitesi')->url()->maxLength(255),
                TextInput::make('adres')->label('Adres')->maxLength(255)->columnSpanFull(),
                TextInput::make('ilce')->label('İlçe')->maxLength(60)->default('Sandıklı'),
                TextInput::make('il')->label('İl')->maxLength(60)->default('Afyonkarahisar'),
                TextInput::make('instagram')->label('Instagram')->prefix('@')->maxLength(60),
                TextInput::make('google_yorum_linki')->label('Google yorum linki')->url()->maxLength(255)
                    ->helperText('Google bağlantısı kurulunca otomatik gelir.'),
            ]),
            Section::make('Bağbot')->columns(2)->collapsed(fn (string $operation) => $operation === 'create')->schema([
                Select::make('yanit_tonu')->label('Yanıt tonu')->options(['samimi' => 'Samimi', 'resmi' => 'Resmi', 'kisa' => 'Kısa'])->default('samimi')->required(),
                TextInput::make('yanit_imzasi')->label('Yanıt imzası')->maxLength(120),
                Textarea::make('yanit_notlari')->label('Yanıt notları (yapay zekâya)')->rows(3)->maxLength(1000)->columnSpanFull(),
                TagsInput::make('bildirim_alicilari')->label('Ek bildirim alıcıları')->placeholder('e-posta ekle')->nestedRecursiveRules(['email'])->columnSpanFull(),
                Textarea::make('ekip_notlari')->label('Ekip notları (müşteri görmez)')->rows(3)->columnSpanFull(),
            ]),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...static::isletmeAlanlari(),
            Section::make('İşletme sahibi')->description('Sahibe “hesabını kur” e-postası gider; şifresini kendisi belirler.')->columns(3)
                ->visibleOn('create')->schema([
                    TextInput::make('sahip_ad')->label('Ad soyad')->required()->maxLength(80),
                    TextInput::make('sahip_eposta')->label('E-posta')->email()->required()->maxLength(255),
                    TextInput::make('sahip_telefon')->label('Telefon')->tel()->maxLength(20),
                ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('İşletme')->searchable()->weight('medium')
                    ->description(fn (Team $r) => trim(($r->sektorEtiketi() ?? '').($r->ilce ? ' · '.$r->ilce : ''), ' ·')),
                TextColumn::make('durum')->label('Durum')->badge()
                    ->formatStateUsing(fn (IsletmeDurumu $state) => $state->etiket())->color(fn (IsletmeDurumu $state) => $state->renk()),
                TextColumn::make('googleBaglantisi.durum')->label('Google')->badge()->placeholder('Bağlı değil')
                    ->formatStateUsing(fn ($state) => ['bagli' => 'Bağlı', 'konum_secilmedi' => 'Konum seçilmedi', 'hata' => 'Hata', 'kesildi' => 'Kesildi'][$state] ?? $state)
                    ->color(fn ($state) => $state === 'bagli' ? 'success' : ($state === 'hata' ? 'danger' : 'warning')),
                TextColumn::make('acik_yorum')->label('Yanıt bekleyen')->numeric()->alignCenter()->color(fn ($state) => $state ? 'warning' : 'gray'),
                TextColumn::make('abonelik.paket')->label('Paket')->placeholder('—')->formatStateUsing(fn ($state) => $state?->etiket()),
                TextColumn::make('telefon')->label('Telefon')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Eklendi')->date('d.m.Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('durum')->label('Durum')->options(IsletmeDurumu::secenekler()),
                SelectFilter::make('sektor')->label('Sektör')->options(config('site.sektorler')),
            ])
            ->recordActions([EditAction::make()->label('Düzenle'), static::yorumCekAksiyonu()]);
    }

    public static function yorumCekAksiyonu(): Action
    {
        return Action::make('yorumCek')->label('Yorumları çek')->icon(Heroicon::OutlinedArrowPath)->color('gray')
            ->visible(fn (Team $record) => (bool) $record->googleBaglantisi?->hazirMi())
            ->action(function (Team $record) {
                try {
                    $s = app(YorumSenkronu::class)->senkronla($record);
                    Notification::make()->title("{$s['yeni']} yeni, {$s['guncellenen']} güncel yorum")->success()->send();
                } catch (GoogleHatasi $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function davetAksiyonu(): Action
    {
        return Action::make('davet')->label('Hesap e-postasını yeniden gönder')->icon(Heroicon::OutlinedEnvelope)->color('gray')
            ->requiresConfirmation()
            ->action(function (Team $record) {
                $sahip = app(IsletmeKurulumu::class)->davetYenile($record);
                Notification::make()->title($sahip ? "{$sahip->email} adresine gönderildi" : 'İşletmenin sahibi yok')->{$sahip ? 'success' : 'danger'}()->send();
            });
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'telefon', 'ilce'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIsletmeler::route('/'),
            'create' => CreateIsletme::route('/yeni'),
            'edit' => EditIsletme::route('/{record}/duzenle'),
        ];
    }
}
