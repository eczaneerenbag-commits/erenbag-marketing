<?php

namespace App\Moduller\Yorum\Contracts;

use App\Moduller\Yorum\Models\Yorum;

/** Yoruma yanıt taslağı yazan sürücü (.env YAPAY_ZEKA_SURUCU=claude | sablon). */
interface YanitYazari
{
    public function yaz(Yorum $yorum): string;

    /** Taslağın kaynağı: ai | sablon */
    public function kaynak(): string;
}
