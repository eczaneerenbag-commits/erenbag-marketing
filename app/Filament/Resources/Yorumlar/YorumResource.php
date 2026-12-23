<?php

namespace App\Filament\Resources\Yorumlar;

use App\Filament\Resources\Yorumlar\Pages\ListYorumlar;
use App\Filament\Resources\Yorumlar\Pages\ViewYorum;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use App\Moduller\Yorum\YanitAkisi;
use App\Moduller\Yorum\YorumKuralHatasi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** Onay kuyruğu: tüm işletmelerin yanıt bekleyen yorumları. Ekip, işletme adına yanıtı onaylayıp yayınlayabilir. */
class YorumResource extends Resource
{
    protected static ?string $model = Yorum::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Bağbot';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'yorum';

    protected static ?string $pluralModelLabel = 'Onay kuyruğu';

    protected static ?string $slug = 'yorumlar';

    public static function getNavigationBadge(): ?string
    {
        $n = Yorum::whereIn('durum', [YorumDurumu::Ekipte, YorumDurumu::YayinHatasi])->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Ekibe bırakılan ya da gönderilemeyen yanıtlar';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['team', 'taslak']))
            ->defaultSort('yorum_tarihi', 'desc')
            ->columns([
                TextColumn::make('team.name')->label('İşletme')->searchable()->weight('medium'),
                TextColumn::make('puan')->label('Puan')->formatStateUsing(fn (int $state) => str_repeat('★', $state))->color(fn (int $state) => $state <= 3 ? 'danger' : 'warning')->sortable(),
                TextColumn::make('metin')->label('Yorum')->limit(80)->wrap()->placeholder('(yalnızca puan)')->searchable()
                    ->description(fn (Yorum $r) => ($r->yazar_adi ?: 'Google kullanıcısı').' · '.$r->yorum_tarihi->diffForHumans()),
                TextColumn::make('durum')->label('Durum')->badge()
                    ->formatStateUsing(fn (YorumDurumu $state) => $state->etiket())->color(fn (YorumDurumu $state) => $state->renk()),
            ])
            ->filters([
                SelectFilter::make('durum')->label('Durum')->options(YorumDurumu::secenekler())->multiple()
                    ->default([YorumDurumu::Ekipte->value, YorumDurumu::YayinHatasi->value, YorumDurumu::OnayBekliyor->value]),
                SelectFilter::make('team')->label('İşletme')->relationship('team', 'name', fn ($query) => $query->isletme())->searchable()->preload(),
                SelectFilter::make('puan')->label('Puan')->options(['kotu' => '3★ ve altı', 'iyi' => '4–5★'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'kotu' => $query->where('puan', '<=', 3),
                        'iyi' => $query->where('puan', '>=', 4),
                        default => $query,
                    }),
            ])
            ->recordActions([ViewAction::make()->label('İncele'), static::onaylaAksiyonu()]);
    }

    public static function onaylaAksiyonu(): Action
    {
        return Action::make('onayla')->label('Onayla ve yayınla')->icon(Heroicon::OutlinedPaperAirplane)->color('primary')
            ->visible(fn (Yorum $record) => in_array($record->durum, YorumDurumu::acik(), true) && $record->durum !== YorumDurumu::Yeni)
            ->modalHeading(fn (Yorum $record) => "{$record->team->name} · {$record->puan}★ yorum")
            ->modalDescription(fn (Yorum $record) => new HtmlString('<b>'.e($record->yazar_adi ?: 'Google kullanıcısı').':</b> '.e($record->metin ?: '(yalnızca puan)').'<br><br>Ekip olarak işletme adına onaylıyorsun; mümkünse işletmeyle konuşarak yayınla.'))
            ->fillForm(fn (Yorum $record) => ['metin' => $record->taslak?->metin])
            ->schema([Textarea::make('metin')->label('Yanıt')->required()->rows(6)->maxLength(YanitAkisi::AZAMI_UZUNLUK)])
            ->modalSubmitActionLabel('Google’da yayınla')
            ->action(function (Yorum $record, array $data) {
                try {
                    app(YanitAkisi::class)->onayla($record, auth()->user(), $data['metin']);
                    Notification::make()->title('Yanıt Google’da yayınlandı')->success()->send();
                } catch (YorumKuralHatasi $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function yenidenYazAksiyonu(): Action
    {
        return Action::make('yenidenYaz')->label('Yeni taslak')->icon(Heroicon::OutlinedArrowPath)->color('gray')
            ->visible(fn (Yorum $record) => $record->durum !== YorumDurumu::Yanitlandi)
            ->action(function (Yorum $record) {
                app(YanitAkisi::class)->taslakHazirla($record, auth()->user());
                Notification::make()->title('Yeni taslak hazırlandı')->success()->send();
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Yorum')->columnSpan(2)->schema([
                TextEntry::make('kart')->hiddenLabel()->html()->state(fn (Yorum $r) => new HtmlString(
                    '<div class="bb-yorum"><span class="bb-yildiz">'.str_repeat('★', $r->puan).'</span> <b>'.e($r->yazar_adi ?: 'Google kullanıcısı').'</b> · '.$r->yorum_tarihi->format('d.m.Y H:i')
                    .'<p style="margin-top:8px">'.nl2br(e($r->metin ?: '(yalnızca puan verilmiş)')).'</p></div>'
                )),
                TextEntry::make('yanit_metni')->label('Yayınlanan yanıt')->placeholder('Henüz yanıtlanmadı')->html()
                    ->formatStateUsing(fn ($state) => new HtmlString(nl2br(e($state)))),
                TextEntry::make('taslak.metin')->label('Güncel taslak')->placeholder('Taslak yok')->html()
                    ->formatStateUsing(fn ($state) => new HtmlString(nl2br(e($state))))
                    ->visible(fn (Yorum $r) => $r->durum !== YorumDurumu::Yanitlandi),
                TextEntry::make('taslak.hata')->label('Gönderim hatası')->color('danger')->visible(fn (Yorum $r) => filled($r->taslak?->hata)),
            ]),
            Section::make('Bilgi')->columnSpan(1)->schema([
                TextEntry::make('team.name')->label('İşletme'),
                TextEntry::make('team.telefon')->label('İşletme telefonu')->placeholder('—')->copyable(),
                TextEntry::make('durum')->label('Durum')->badge()->formatStateUsing(fn (YorumDurumu $state) => $state->etiket())->color(fn (YorumDurumu $state) => $state->renk()),
                TextEntry::make('gecmis')->label('Taslak geçmişi')->html()->state(fn (Yorum $r) => new HtmlString(
                    $r->taslaklar->map(fn ($t) => '<div style="padding:4px 0;font-size:12px"><b>'.e($t->kaynak).'</b> · '.e($t->durum).' · '.$t->created_at->format('d.m H:i').($t->onaylayan ? ' · '.e($t->onaylayan->name) : '').'</div>')->implode('') ?: '—'
                )),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYorumlar::route('/'),
            'view' => ViewYorum::route('/{record}'),
        ];
    }
}
