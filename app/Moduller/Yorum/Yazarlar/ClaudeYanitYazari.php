<?php

namespace App\Moduller\Yorum\Yazarlar;

use App\Moduller\Yorum\Contracts\YanitYazari;
use App\Moduller\Yorum\Models\Yorum;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Anthropic Claude ile yanıt taslağı. Yorum metni ve yorum yapanın ilk adı modele gider (KVKK: yurt dışı aktarım,
 * standart sözleşme gerekli). Hata olursa şablona düşer; taslak her durumda insan onayından geçer.
 */
class ClaudeYanitYazari implements YanitYazari
{
    public function __construct(private SablonYanitYazari $yedek) {}

    public function yaz(Yorum $yorum): string
    {
        try {
            return $this->iste($yorum);
        } catch (\Throwable $e) {
            Log::warning('Claude yanıt taslağı yazılamadı, şablon kullanıldı', ['yorum' => $yorum->id, 'hata' => $e->getMessage()]);

            return $this->yedek->yaz($yorum);
        }
    }

    public function kaynak(): string
    {
        return 'ai';
    }

    private function iste(Yorum $yorum): string
    {
        $isletme = $yorum->team;
        $ton = ['samimi' => 'sıcak ve samimi, "sen" diliyle', 'resmi' => 'kibar ve resmi, "siz" diliyle', 'kisa' => 'kısa, en fazla iki cümle'][$isletme->yanit_tonu] ?? 'sıcak ve samimi';

        $sistem = <<<TXT
Sen "{$isletme->name}" adlı yerel işletme adına Google yorumlarına yanıt yazıyorsun. İşletme: {$isletme->sektorEtiketi()}, {$isletme->ilce}.
Kurallar:
- Türkçe yaz, ton: {$ton}.
- 2–4 cümle. Yorumdaki somut noktaya değin, genel klişelerden kaçın.
- Olumsuz yorumda özür dile, savunmaya geçme, çözüm için iletişim yolu öner: {$isletme->telefon}.
- Yorum yapanın yalnızca ilk adını kullan. Yorumda olmayan bir bilgiyi uydurma, indirim ya da hediye teklif etme.
- Sadece yanıt metnini yaz; tırnak, başlık, açıklama ekleme.
TXT;
        if ($isletme->yanit_notlari) {
            $sistem .= "\nİşletmenin notları: {$isletme->yanit_notlari}";
        }

        $ad = trim(explode(' ', (string) $yorum->yazar_adi)[0]);
        $kullanici = "Yorum yapan: {$ad}\nPuan: {$yorum->puan}/5\nYorum: ".($yorum->metin ?: '(yalnızca puan verilmiş, yazı yok)');

        $yanit = Http::withHeaders([
            'x-api-key' => config('services.yapay_zeka.anthropic_anahtar'),
            'anthropic-version' => '2023-06-01',
        ])->timeout(config('services.yapay_zeka.zaman_asimi', 30))->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.yapay_zeka.model'),
            'max_tokens' => 400,
            'system' => $sistem,
            'messages' => [['role' => 'user', 'content' => $kullanici]],
        ]);

        if ($yanit->failed()) {
            throw new RuntimeException('Anthropic API: '.$yanit->json('error.message', $yanit->status()));
        }

        $metin = trim((string) collect((array) $yanit->json('content', []))->where('type', 'text')->pluck('text')->implode("\n"));
        if ($metin === '') {
            throw new RuntimeException('Boş yanıt');
        }

        return $isletme->yanit_imzasi ? $metin."\n\n".$isletme->yanit_imzasi : $metin;
    }
}
