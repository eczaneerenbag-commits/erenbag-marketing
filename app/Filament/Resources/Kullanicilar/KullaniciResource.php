<?php

namespace App\Filament\Resources\Kullanicilar;

use App\Filament\Concerns\YalnizYonetici;
use App\Filament\Resources\Kullanicilar\Pages\EditKullanici;
use App\Filament\Resources\Kullanicilar\Pages\ListKullanicilar;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Tüm kullanıcılar: işletme sahip/çalışanları ve ajans ekibi. Yetki bayraklarını yalnız yönetici değiştirir. */
class KullaniciResource extends Resource
{
    use YalnizYonetici;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'kullanıcı';

    protected static ?string $pluralModelLabel = 'Kullanıcılar';

    protected static ?string $slug = 'kullanicilar';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label('Ad soyad')->required()->maxLength(80),
                TextInput::make('email')->label('E-posta')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('telefon')->label('Telefon')->tel()->maxLength(20),
                Toggle::make('is_ekip')->label('Ajans ekibi')->helperText('Yönetim paneline girer; ayarlar, kullanıcılar ve yasal metinler hariç.'),
                Toggle::make('is_admin')->label('Yönetici')->helperText('Tam yetki.')
                    ->disabled(fn (User $record) => $record->is(auth()->user())),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['teams' => fn ($q) => $q->where('is_personal', false)]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Ad')->searchable()->weight('medium')->description(fn (User $r) => $r->email),
                TextColumn::make('isletmeler')->label('İşletmeler')->state(fn (User $r) => $r->teams->map(fn ($t) => $t->name.' ('.$r->teamRole($t)?->label().')')->implode(', '))->placeholder('—')->wrap(),
                IconColumn::make('is_ekip')->label('Ekip')->boolean()->alignCenter(),
                IconColumn::make('is_admin')->label('Yönetici')->boolean()->alignCenter(),
                IconColumn::make('two_factor_confirmed_at')->label('2FA')->boolean()->state(fn (User $r) => $r->two_factor_confirmed_at !== null)->alignCenter(),
                TextColumn::make('created_at')->label('Kayıt')->date('d.m.Y')->sortable(),
            ])
            ->filters([TernaryFilter::make('is_ekip')->label('Ajans ekibi'), TernaryFilter::make('is_admin')->label('Yönetici')])
            ->recordActions([EditAction::make()->label('Düzenle')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKullanicilar::route('/'),
            'edit' => EditKullanici::route('/{record}/duzenle'),
        ];
    }
}
