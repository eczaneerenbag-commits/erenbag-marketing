<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex">
<title>{{ $f->no ?: 'Fatura taslağı' }} · {{ $satici['unvan'] }}</title>
<style>
    @page { size: A4; margin: 16mm 14mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Jost, 'Segoe UI', system-ui, sans-serif; color: #111827; font-size: 12px; background: #f3f4f6; }
    .sayfa { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 16mm 14mm; position: relative; }
    .ust { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #005049; padding-bottom: 14px; }
    h1 { margin: 0; font-size: 20px; color: #005049; letter-spacing: .02em; }
    .kutu { border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; }
    .etiket { color: #6b7280; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th { background: #f9fafb; text-align: left; font-weight: 600; padding: 7px 8px; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
    td { padding: 7px 8px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
    .s { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .toplam td { border: 0; padding: 4px 8px; }
    .filigran { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
    .filigran span { transform: rotate(-30deg); font-size: 64px; font-weight: 700; color: rgba(185, 28, 28, .10); text-align: center; line-height: 1.1; }
    .arac { width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
    .arac button { height: 36px; padding: 0 14px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; font: inherit; font-weight: 600; cursor: pointer; }
    .arac .bp { background: #005049; color: #fff; border-color: #005049; }
    @media print { body { background: #fff; } .sayfa { margin: 0; padding: 0; width: auto; min-height: 0; } .arac { display: none; } }
</style>
</head>
<body>
<div class="arac"><button type="button" onclick="window.close()">Kapat</button><button type="button" class="bp" onclick="window.print()">Yazdır</button></div>
<main class="sayfa">
    @if ($f->durum !== 'kesildi')
        <div class="filigran" aria-hidden="true"><span>{{ $f->durum === 'iptal' ? 'İPTAL' : 'TASLAK' }}<br><small style="font-size:22px">resmi fatura değildir</small></span></div>
    @endif

    <div class="ust">
        <div>
            <img src="{{ asset('images/logo.svg') }}" alt="{{ $satici['unvan'] }}" style="height:34px">
            <div style="margin-top:8px;line-height:1.5">
                <strong>{{ $satici['unvan'] }}</strong><br>
                {{ $satici['adres'] }}<br>
                @if ($satici['vergi_dairesi'] || $satici['vkn']) {{ $satici['vergi_dairesi'] }} V.D. · VKN {{ $satici['vkn'] }}<br> @endif
                @if ($satici['mersis']) Mersis No {{ $satici['mersis'] }} @endif
            </div>
        </div>
        <div style="text-align:right">
            <h1>{{ $f->turYazi() }} Faturası</h1>
            <div style="margin-top:8px;line-height:1.7">
                <span class="etiket">Fatura no</span> <strong>{{ $f->no ?: '— (taslak)' }}</strong><br>
                <span class="etiket">Tarih</span> {{ ($f->kesildi_at ?? $f->created_at)->format('d.m.Y H:i') }}<br>
                @if ($f->ettn) <span class="etiket">ETTN</span> {{ $f->ettn }}<br> @endif
                @if ($f->order) <span class="etiket">Sipariş</span> {{ $f->order->no }} @endif
            </div>
        </div>
    </div>

    <div class="kutu" style="margin-top:14px;line-height:1.6">
        <div class="etiket">SAYIN</div>
        <strong>{{ $f->alici['unvan'] ?? '' }}</strong><br>
        {{ $f->alici['adres'] ?? '' }}<br>
        @if (! empty($f->alici['vergi_dairesi'])) {{ $f->alici['vergi_dairesi'] }} V.D. · @endif
        {{ ($f->alici['tur'] ?? '') === 'kurumsal' ? 'VKN' : 'TCKN' }} {{ $f->alici['vkn_tckn'] ?? '' }}
        @if (! empty($f->alici['eposta'])) · {{ $f->alici['eposta'] }} @endif
    </div>

    <table>
        <thead><tr><th>#</th><th>Mal / hizmet</th><th class="s">Miktar</th><th class="s">Birim fiyat</th><th class="s">KDV %</th><th class="s">KDV tutarı</th><th class="s">Tutar (KDV hariç)</th></tr></thead>
        <tbody>
        @foreach ($f->satirlar as $i => $s)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $s['ad'] }}</td>
                <td class="s">{{ $s['adet'] }} {{ $s['birim'] }}</td>
                <td class="s">{{ number_format($s['matrah'] / max(1, $s['adet']), 2, ',', '.') }} ₺</td>
                <td class="s">%{{ $s['kdv_orani'] }}</td>
                <td class="s">{{ number_format($s['kdv'], 2, ',', '.') }} ₺</td>
                <td class="s">{{ number_format($s['matrah'], 2, ',', '.') }} ₺</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="toplam" style="width:280px;margin-left:auto">
        <tr><td>Mal / hizmet toplamı</td><td class="s">{{ number_format($f->matrah, 2, ',', '.') }} ₺</td></tr>
        @foreach (collect($f->satirlar)->groupBy('kdv_orani') as $oran => $grup)
            <tr><td>Hesaplanan KDV (%{{ $oran }})</td><td class="s">{{ number_format($grup->sum('kdv'), 2, ',', '.') }} ₺</td></tr>
        @endforeach
        <tr><td style="font-weight:700;border-top:1px solid #111827;padding-top:6px">Ödenecek tutar</td><td class="s" style="font-weight:700;border-top:1px solid #111827;padding-top:6px;font-size:14px">{{ number_format($f->toplam, 2, ',', '.') }} ₺</td></tr>
    </table>

    <p style="margin-top:28px;color:#6b7280;font-size:11px;line-height:1.5">
        @if ($f->durum === 'kesildi')
            Bu belge, entegratörde kesilen {{ $f->turYazi() }} faturasının bilgi amaçlı çıktısıdır. Resmi belge ETTN ile doğrulanır.
        @else
            Bu belge taslaktır ve resmi fatura yerine geçmez. Resmi fatura GİB yetkili entegratörü üzerinden kesilir.
        @endif
    </p>
</main>
</body>
</html>
