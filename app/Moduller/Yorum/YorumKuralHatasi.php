<?php

namespace App\Moduller\Yorum;

use RuntimeException;

/** Yorum/yanıt kuralı ihlali (yetkisiz onay, boş yanıt, zaten yanıtlanmış). Mesaj kullanıcıya gösterilir. */
class YorumKuralHatasi extends RuntimeException {}
