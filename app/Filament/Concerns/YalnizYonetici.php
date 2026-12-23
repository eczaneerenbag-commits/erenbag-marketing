<?php

namespace App\Filament\Concerns;

/** Bu bölümü yalnızca yönetici (is_admin) görür; ekip (is_ekip) göremez. */
trait YalnizYonetici
{
    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }
}
