<?php

namespace App\Moduller\Teklif\Http\Istekler;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeklifIstegi extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tur' => ['required', Rule::in(['teklif', 'analiz'])],
            'ad' => ['required', 'string', 'max:80'],
            'isletme_adi' => ['required', 'string', 'max:120'],
            'telefon' => ['required', 'string', 'max:20', 'regex:/^[0-9 +()\-]{10,20}$/'],
            'eposta' => ['nullable', 'email', 'max:255'],
            'sektor' => ['nullable', Rule::in(array_keys(config('site.sektorler')))],
            'ilce' => ['nullable', 'string', 'max:60'],
            'google_linki' => ['nullable', 'string', 'max:500'],
            'paket' => ['nullable', Rule::in(array_keys(config('site.paketler')))],
            'mesaj' => ['nullable', 'string', 'max:2000'],
            'kvkk' => ['accepted'],
            'web_adresi' => ['prohibited'], // bot tuzağı: görünmez alan
            'kaynak' => ['nullable', 'array:utm_source,utm_medium,utm_campaign,utm_content'],
            'kaynak.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kvkk.accepted' => 'Devam etmek için KVKK aydınlatma metnini okuduğunu onaylamalısın.',
            'telefon.regex' => 'Telefon numarasını 0 5xx xxx xx xx biçiminde yaz.',
            'web_adresi.prohibited' => 'Form gönderilemedi.',
        ];
    }
}
