<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Yorumlar\YorumResource;
use App\Moduller\Yorum\Enums\YorumDurumu;
use App\Moduller\Yorum\Models\Yorum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class EkiptekiYorumlar extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Ekipte bekleyen ve gönderilemeyen yorumlar';

    public function table(Table $table): Table
    {
        return $table
            ->query(Yorum::query()->with('team')->whereIn('durum', [YorumDurumu::Ekipte, YorumDurumu::YayinHatasi])->orderBy('puan')->latest('yorum_tarihi'))
            ->paginated([5])
            ->emptyStateHeading('Bekleyen yok')
            ->columns([
                TextColumn::make('team.name')->label('İşletme')->weight('medium'),
                TextColumn::make('puan')->label('Puan')->formatStateUsing(fn (int $state) => str_repeat('★', $state))->color('warning'),
                TextColumn::make('metin')->label('Yorum')->limit(90)->placeholder('(yalnızca puan)'),
                TextColumn::make('yorum_tarihi')->label('Geldi')->since(),
                TextColumn::make('durum')->label('Durum')->badge()->formatStateUsing(fn (YorumDurumu $state) => $state->etiket())->color(fn (YorumDurumu $state) => $state->renk()),
            ])
            ->recordUrl(fn (Yorum $r) => YorumResource::getUrl('view', ['record' => $r]));
    }
}
