<?php

namespace App\Moduller\Site\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * İşletme ayarları (yönetim paneli > Ayarlar). Kayıt yoksa config/site.php 'varsayilan' değerleri geçerlidir.
 * Okuma önbellekten; kaydedince önbellek temizlenir.
 *
 * @property string $anahtar
 * @property array<array-key, mixed>|null $deger
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Ayar extends Model
{
    protected $table = 'ayarlar';

    protected $primaryKey = 'anahtar';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['deger' => 'json'];
    }

    private const ONBELLEK = 'site:ayarlar:v1';

    /** @return array<string, mixed> Tüm ayarlar (varsayılanlarla birleşik, noktalı anahtarlar) */
    public static function hepsi(): array
    {
        $varsayilan = static::duzlestir(config('site.varsayilan', []));

        try {
            $kayitli = Cache::rememberForever(self::ONBELLEK, fn () => Schema::hasTable('ayarlar')
                ? static::query()->pluck('deger', 'anahtar')->all()
                : []);
        } catch (\Throwable) {
            $kayitli = [];
        }

        return array_merge($varsayilan, $kayitli);
    }

    /**
     * Arr::dot gibi ama listeleri (saatler, taksitler) bölmez.
     *
     * @param  array<array-key, mixed>  $dizi
     * @return array<string, mixed>
     */
    public static function duzlestir(array $dizi, string $onek = ''): array
    {
        $sonuc = [];
        foreach ($dizi as $k => $v) {
            if (is_array($v) && $v !== [] && ! array_is_list($v)) {
                $sonuc += static::duzlestir($v, $onek.$k.'.');
            } else {
                $sonuc[$onek.$k] = $v;
            }
        }

        return $sonuc;
    }

    public static function al(string $anahtar, mixed $varsayilan = null): mixed
    {
        $h = static::hepsi();
        if (array_key_exists($anahtar, $h)) {
            return $h[$anahtar] ?? $varsayilan;
        }

        // Grup istendi (ör. "isletme") → alt anahtarlar dizi olarak
        $grup = [];
        foreach ($h as $k => $v) {
            if (str_starts_with($k, $anahtar.'.')) {
                Arr::set($grup, substr($k, strlen($anahtar) + 1), $v);
            }
        }

        return $grup ?: $varsayilan;
    }

    /** @param array<string, mixed> $degerler noktalı anahtar → değer */
    public static function kaydet(array $degerler): void
    {
        foreach ($degerler as $anahtar => $deger) {
            static::query()->updateOrCreate(['anahtar' => $anahtar], ['deger' => $deger]);
        }
        Cache::forget(self::ONBELLEK);
    }

    /**
     * Havale hesabı, IBAN dörtlü gruplanmış.
     *
     * @return array{banka: string, alici: string, iban: string, vade: int}
     */
    public static function havaleHesabi(): array
    {
        return [
            'banka' => (string) static::al('odeme.banka'),
            'alici' => (string) static::al('odeme.hesap_sahibi'),
            'iban' => trim(chunk_split(str_replace(' ', '', (string) static::al('odeme.iban')), 4, ' ')),
            'vade' => (int) static::al('odeme.vade_gun', 7),
        ];
    }

    /**
     * Ön yüze gidecek, gizli olmayan ayarlar.
     *
     * @return array<string, mixed>
     */
    public static function vitrin(): array
    {
        return [
            'firma' => Arr::only(static::al('firma', []), ['unvan', 'adres', 'ilce', 'il', 'telefon', 'eposta', 'instagram', 'calisma_saatleri']),
        ];
    }
}
