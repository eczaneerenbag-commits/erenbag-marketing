<?php

namespace App\Moduller\Yasal\Models;

use App\Models\User;
use App\Moduller\Site\Models\Ayar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Sürümlü yasal metin. Yayındaki sürüm = slug başına en yüksek sürüm. Sürüm 0 = hukuk onayı bekleyen taslak.
 * Yayınlanan sürüm değiştirilmez; değişiklik yeni sürüm olarak yayınlanır (müşterinin onayladığı sürüm korunur).
 *
 * @property int $id
 * @property string $slug
 * @property string $baslik
 * @property int $surum
 * @property string $icerik
 * @property Carbon $yururluk_tarihi
 * @property int|null $yayinlayan_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $yayinlayan
 */
class YasalMetin extends Model
{
    protected $table = 'yasal_metinler';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['yururluk_tarihi' => 'date'];
    }

    public const SAYFALAR = [
        'kvkk' => 'KVKK Aydınlatma Metni',
        'gizlilik' => 'Gizlilik Politikası',
        'cerez' => 'Çerez Politikası',
        'hizmet-sozlesmesi' => 'Hizmet Sözleşmesi',
        'veri-isleme' => 'Veri İşleme Sözleşmesi',
        'kullanim' => 'Kullanım Koşulları',
    ];

    protected static function booted(): void
    {
        static::updating(function (YasalMetin $m) {
            if ($m->getOriginal('surum') > 0) {
                throw new LogicException('Yayınlanmış yasal metin değiştirilemez; yeni sürüm yayınla.');
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function yayinlayan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'yayinlayan_id');
    }

    public static function guncel(string $slug): ?self
    {
        return static::where('slug', $slug)->orderByDesc('surum')->first();
    }

    /**
     * Slug → güncel sürüm
     *
     * @return Collection<string, static>
     */
    public static function guncelHepsi(): Collection
    {
        return static::query()->orderByDesc('surum')->get()->unique('slug')->keyBy(fn (self $m): string => $m->slug)->toBase();
    }

    public static function surumu(string $slug): ?int
    {
        return static::where('slug', $slug)->max('surum');
    }

    public function taslakMi(): bool
    {
        return $this->surum === 0;
    }

    public static function doldur(string $html): string
    {
        $f = Ayar::al('firma', []);
        $bos = fn ($v) => filled($v) ? e((string) $v) : '<mark>[doldurulacak]</mark>';

        return strtr($html, [
            '{unvan}' => $bos($f['unvan'] ?? null),
            '{adres}' => $bos(trim(($f['adres'] ?? '').' '.($f['ilce'] ?? '').' / '.($f['il'] ?? ''), ' /')),
            '{telefon}' => $bos($f['telefon'] ?? null),
            '{eposta}' => $bos($f['eposta'] ?? null),
            '{mersis}' => $bos($f['mersis'] ?? null),
            '{vkn}' => $bos($f['vkn'] ?? null),
            '{vergi_dairesi}' => $bos($f['vergi_dairesi'] ?? null),
            '{site}' => e(config('app.url')),
        ]);
    }

    /** Panelden gelen HTML'de yalnızca metin biçimlendirme etiketleri kalır. */
    public static function temizle(string $html): string
    {
        $html = strip_tags($html, '<h2><h3><h4><p><br><ul><ol><li><strong><b><em><i><u><a><table><thead><tbody><tr><th><td><blockquote><hr><mark>');

        // Olay öznitelikleri ve javascript: bağlantıları
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        return preg_replace('/href\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', 'href="#"', $html);
    }
}
