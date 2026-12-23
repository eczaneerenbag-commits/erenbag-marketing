<?php

// Modül sınırları: iş kuralları app/Moduller'da, panel (Filament) ve HTTP katmanı onları kullanır, tersi değil.

arch('modüller panel katmanına bağımlı değildir')
    ->expect('App\Moduller')
    ->not->toUse('App\Filament');

arch('modül controller\'ları veritabanına doğrudan sorgu yazmaz')
    ->expect('App\Moduller\*\Http')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('modül komutları Artisan komutudur')
    ->expect('App\Moduller\*\Komutlar')
    ->classes()
    ->toExtend('Illuminate\Console\Command');

arch('hata ayıklama kalıntısı yok')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
