<?php

namespace App\Filament\Resources\YasalMetinler;

use App\Filament\Concerns\YalnizYonetici;
use App\Filament\Resources\YasalMetinler\Pages\ListYasalMetinler;
use App\Filament\Resources\YasalMetinler\Pages\ViewYasalMetin;
use App\Moduller\Yasal\Models\YasalMetin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use UnitEnum;

class YasalMetinResource extends Resource
{
    use YalnizYonetici;

    protected static ?string $model = YasalMetin::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 8;

    protected static ?string $modelLabel = 'yasal metin';

    protected static ?string $pluralModelLabel = 'Yasal Metinler';

    protected static ?string $slug = 'yasal-metinler';

    public static function getNavigationBadge(): ?string
    {
        $taslak = YasalMetin::guncelHepsi()->filter->taslakMi()->count();

        return $taslak ? (string) $taslak : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Hukuk onayı bekleyen taslak';
    }

    /** Listede her metnin yalnızca güncel sürümü */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('id', YasalMetin::guncelHepsi()->pluck('id'));
    }

    public static function yeniSurumAksiyonu(): Action
    {
        return Action::make('yeniSurum')
            ->label(fn (YasalMetin $record) => $record->taslakMi() ? 'Hukuk onaylı metni yayınla' : 'Yeni sürüm yayınla')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('primary')
            ->modalWidth('5xl')
            ->modalHeading(fn (YasalMetin $record) => $record->baslik.' · yeni sürüm')
            ->modalDescription('Yayınlanan sürüm değiştirilemez; müşterinin onayladığı sürüm kayıtlarda korunur. {unvan}, {adres}, {mersis}, {vkn}, {vergi_dairesi}, {eposta}, {telefon}, {site} yer tutucuları Ayarlar\'dan doldurulur.')
            ->fillForm(fn (YasalMetin $record) => ['icerik' => $record->icerik, 'yururluk_tarihi' => today()])
            ->schema([
                DatePicker::make('yururluk_tarihi')->label('Yürürlük tarihi')->required()->native(false)->displayFormat('d.m.Y'),
                RichEditor::make('icerik')->label('Metin')->required()
                    ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList', 'blockquote', 'table'], ['undo', 'redo']]),
            ])
            ->action(function (YasalMetin $record, array $data) {
                $yeni = YasalMetin::create([
                    'slug' => $record->slug,
                    'baslik' => $record->baslik,
                    'surum' => (YasalMetin::surumu($record->slug) ?? 0) + 1,
                    'icerik' => YasalMetin::temizle($data['icerik']),
                    'yururluk_tarihi' => $data['yururluk_tarihi'],
                    'yayinlayan_id' => auth()->id(),
                ]);
                Notification::make()->title("{$yeni->baslik} sürüm {$yeni->surum} yayınlandı")->success()->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('slug')
            ->paginated(false)
            ->columns([
                TextColumn::make('baslik')->label('Metin')->weight('medium')->description(fn (YasalMetin $r) => '/yasal/'.$r->slug),
                TextColumn::make('surum')->label('Sürüm')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Sürüm '.$state : 'Taslak')
                    ->color(fn ($state) => $state ? 'success' : 'warning'),
                TextColumn::make('yururluk_tarihi')->label('Yürürlük')->date('d.m.Y'),
                TextColumn::make('yayinlayan.name')->label('Yayınlayan')->placeholder('—'),
            ])
            ->recordActions([ViewAction::make()->label('Görüntüle'), static::yeniSurumAksiyonu()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Metin')->columnSpan(2)->schema([
                TextEntry::make('icerik')->hiddenLabel()->html()
                    ->formatStateUsing(fn ($state) => new HtmlString(YasalMetin::doldur(YasalMetin::temizle($state)))),
            ]),
            Section::make('Sürüm geçmişi')->columnSpan(1)->schema([
                TextEntry::make('gecmis')->hiddenLabel()->html()->state(fn (YasalMetin $r) => new HtmlString(
                    YasalMetin::where('slug', $r->slug)->orderByDesc('surum')->get()
                        ->map(fn ($v) => '<div style="padding:6px 0;border-bottom:1px solid #f3f4f6"><strong>'.($v->surum ? 'Sürüm '.$v->surum : 'Taslak').'</strong> · '.$v->yururluk_tarihi->format('d.m.Y').'<br><span style="color:#6b7280;font-size:12px">'.e($v->yayinlayan->name ?? 'Sistem').' · '.$v->created_at->format('d.m.Y H:i').'</span></div>')
                        ->implode('')
                )),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYasalMetinler::route('/'),
            'view' => ViewYasalMetin::route('/{record}'),
        ];
    }
}
