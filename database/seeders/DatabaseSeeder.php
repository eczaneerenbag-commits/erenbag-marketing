<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Canlıda: php artisan db:seed --force  → yalnızca yasal metin taslakları.
     * Yerelde örnek işletme ve kullanıcılar için: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call([YasalMetinSeeder::class]);
    }
}
