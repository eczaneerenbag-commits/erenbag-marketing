@php
    $kpi = [
        'goruntulenme' => ['Profil görüntülenme', 'Arama + Haritalar'],
        'arama' => ['Telefon araması', 'Profilden tıklanan'],
        'yol' => ['Yol tarifi', 'Haritalarda istenen'],
        'web' => ['Web sitesi tıklaması', 'Profilden siteye'],
    ];
    $gunluk = collect($ozet['gunluk']);
    $enYuksek = max(1, (int) $gunluk->max('goruntulenme'));
    $eksikler = collect($saglik['maddeler'])->where('tamam', false)->values();
    $firma = \App\Moduller\Site\Models\Ayar::vitrin()['firma'];
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<title>Bağbot haftalık rapor · {{ $isletme->name }}</title>
<style>
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #16142E; line-height: 1.45; }
    .sayfa { padding: 34px 40px 0; position: relative; height: 1040px; }
    .kir { page-break-after: always; }
    .ust { background: #16142E; color: #fff; padding: 26px 40px 24px; margin: -34px -40px 0; }
    .ust table { width: 100%; border-collapse: collapse; }
    .marka { font-size: 13pt; font-weight: bold; letter-spacing: .2px; }
    .marka span { color: #FF7759; }
    .etiket { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.2px; color: #A99FFF; }
    h1 { font-size: 19pt; margin: 6px 0 2px; font-weight: bold; }
    h2 { font-size: 12pt; margin: 22px 0 8px; }
    .soluk { color: #6B6890; }
    .beyaz-soluk { color: #C9C5EE; }
    .kartlar { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 18px -8px 0; }
    .kart { background: #F7F6FB; border: 1px solid #E4E1F2; border-radius: 8px; padding: 12px 12px 10px; vertical-align: top; width: 25%; }
    .kart .deger { font-size: 18pt; font-weight: bold; margin: 2px 0; }
    .kart .alt { font-size: 7.5pt; color: #6B6890; }
    .artis { color: #1F7A4D; font-weight: bold; font-size: 8pt; }
    .dusus { color: #C2432A; font-weight: bold; font-size: 8pt; }
    .grafik { width: 100%; table-layout: fixed; border-collapse: collapse; height: 120px; margin-top: 6px; }
    .grafik td { vertical-align: bottom; padding: 0 1px; text-align: center; }
    .cubuk { background: #6C5CFF; border-radius: 3px 3px 0 0; }
    .gun { font-size: 6.5pt; color: #6B6890; padding-top: 3px !important; white-space: nowrap; text-align: left !important; }
    .iki { width: 100%; border-collapse: separate; border-spacing: 12px 0; margin: 0 -12px; }
    .iki > tbody > tr > td { width: 50%; vertical-align: top; }
    .kutu { border: 1px solid #E4E1F2; border-radius: 8px; padding: 12px 14px; }
    .satir { width: 100%; border-collapse: collapse; }
    .satir td { padding: 5px 0; border-bottom: 1px solid #EFEDF7; }
    .satir tr:last-child td { border-bottom: 0; }
    .satir .sag { text-align: right; font-weight: bold; }
    .yildiz { color: #F2A316; letter-spacing: 1px; }
    .yorum { border-left: 3px solid #E4E1F2; padding: 4px 0 4px 10px; margin: 0 0 10px; }
    .yorum.kotu { border-left-color: #FF7759; }
    .rozet { display: inline-block; font-size: 7pt; padding: 1px 6px; border-radius: 8px; background: #EFEDF7; color: #4B3FD6; }
    .rozet.yesil { background: #E3F5EC; color: #1F7A4D; }
    .rozet.mercan { background: #FFE9E3; color: #C2432A; }
    .saglik { font-size: 30pt; font-weight: bold; color: #6C5CFF; }
    .madde td { padding: 4px 0; }
    .tik { color: #1F7A4D; font-weight: bold; }
    .carpi { color: #C2432A; font-weight: bold; }
    .oneri { background: #F7F6FB; border-radius: 8px; padding: 12px 14px; margin-bottom: 8px; }
    .oneri b { color: #4B3FD6; }
    .alt-bilgi { position: absolute; left: 40px; right: 40px; top: 1000px; font-size: 7pt; color: #8B88AA; border-top: 1px solid #EFEDF7; padding-top: 8px; }
    .alt-bilgi table { width: 100%; }
</style>
</head>
<body>

{{-- 1. sayfa: özet --}}
<div class="sayfa">
<div class="ust">
    <table><tr>
        <td><div class="marka">Bağbot<span>.</span></div><div class="beyaz-soluk" style="font-size:7.5pt">Erenbağ Marketing</div></td>
        <td style="text-align:right"><div class="etiket">Haftalık rapor</div><div style="font-size:9pt">{{ $ozet['donem']['baslangic'] }} – {{ $ozet['donem']['bitis'] }}</div></td>
    </tr></table>
    <h1>{{ $isletme->name }}</h1>
    <div class="beyaz-soluk">Google İşletme Profili · son {{ $ozet['donem']['gun'] }} gün, önceki {{ $ozet['donem']['gun'] }} günle karşılaştırmalı</div>
</div>

    <table class="kartlar"><tr>
        @foreach ($kpi as $anahtar => [$baslik, $alt])
            @php $p = $ozet['performans'][$anahtar] ?? ['deger' => 0, 'degisim' => null]; @endphp
            <td class="kart">
                <div class="alt">{{ $baslik }}</div>
                <div class="deger">{{ number_format($p['deger'], 0, ',', '.') }}</div>
                @if ($p['degisim'] === null)
                    <span class="alt">ilk dönem</span>
                @elseif ($p['degisim'] >= 0)
                    <span class="artis">▲ %{{ number_format(abs($p['degisim']), 0, ',', '.') }}</span> <span class="alt">{{ $alt }}</span>
                @else
                    <span class="dusus">▼ %{{ number_format(abs($p['degisim']), 0, ',', '.') }}</span> <span class="alt">{{ $alt }}</span>
                @endif
            </td>
        @endforeach
    </tr></table>

    <h2>Günlük görüntülenme</h2>
    @if ($gunluk->isEmpty())
        <p class="soluk">Bu dönem için Google'dan henüz performans verisi gelmedi. Veriler Google tarafında 2–3 gün gecikmeli yayınlanır.</p>
    @else
        <table class="grafik"><tr>
            @foreach ($gunluk as $g)
                <td><div class="cubuk" style="height: {{ max(2, round($g['goruntulenme'] / $enYuksek * 110)) }}px"></div></td>
            @endforeach
        </tr><tr>
            @foreach ($gunluk as $i => $g)
                <td class="gun">{{ $gunluk->count() <= 14 || $i % 7 === 0 ? $g['tarih'] : '' }}</td>
            @endforeach
        </tr></table>
    @endif

    <table class="iki" style="margin-top: 18px"><tr>
        <td>
            <div class="kutu">
                <div class="etiket" style="color:#4B3FD6">Yorumlar</div>
                <table class="satir">
                    <tr><td>Bu dönem gelen yorum</td><td class="sag">{{ $ozet['yorum']['yeni'] }}</td></tr>
                    <tr><td>Bu dönemin ortalaması</td><td class="sag">{{ $ozet['yorum']['yeni'] ? number_format($ozet['yorum']['ortalama'], 1, ',', '') : '—' }} <span class="yildiz">★</span></td></tr>
                    <tr><td>3 yıldız ve altı</td><td class="sag">{{ $ozet['yorum']['kotu'] }}</td></tr>
                    <tr><td>Genel puan ({{ $ozet['yorum']['toplam'] }} yorum)</td><td class="sag">{{ number_format($ozet['yorum']['genel_puan'], 1, ',', '') }} <span class="yildiz">★</span></td></tr>
                    <tr><td>Yanıt oranı</td><td class="sag">%{{ $ozet['yorum']['yanit_orani'] }}</td></tr>
                </table>
            </div>
        </td>
        <td>
            <div class="kutu">
                <div class="etiket" style="color:#4B3FD6">İçerik ve stant</div>
                <table class="satir">
                    <tr><td>Yayınlanan gönderi</td><td class="sag">{{ $ozet['icerik']['gonderi'] }}</td></tr>
                    <tr><td>Yüklenen fotoğraf</td><td class="sag">{{ $ozet['icerik']['fotograf'] }}</td></tr>
                    <tr><td>QR / NFC stant taraması</td><td class="sag">{{ $ozet['stand'] }}</td></tr>
                </table>
                <p class="soluk" style="font-size:7.5pt; margin: 8px 0 0">Stant taramaları, müşterinin yorum sayfasına ya da Instagram'a gitmek için standı kaç kez okuttuğunu gösterir.</p>
            </div>
        </td>
    </tr></table>

    <div class="alt-bilgi"><table><tr>
        <td>{{ collect([$firma['unvan'] ?? null, $firma['telefon'] ?? null, $firma['eposta'] ?? null])->filter()->whenEmpty(fn ($c) => $c->push('Erenbağ Marketing'))->join(' · ') }}</td>
        <td style="text-align:right">Sayfa 1 / 2</td>
    </tr></table></div>
</div>
<div class="kir"></div>

{{-- 2. sayfa: yorumlar, profil sağlığı, öneriler --}}
<div class="sayfa">
    <div class="etiket" style="color:#4B3FD6">{{ $isletme->name }} · {{ $ozet['donem']['bitis'] }}</div>
    <h2 style="margin-top: 6px">Bu dönemin yorumları</h2>
    @forelse ($yorumlar as $y)
        <div class="yorum {{ $y->puan <= 3 ? 'kotu' : '' }}">
            <span class="yildiz">{{ str_repeat('★', $y->puan) }}</span><span style="color:#D9D6EA">{{ str_repeat('★', 5 - $y->puan) }}</span>
            <b>{{ $y->yazar_adi ?: 'Google kullanıcısı' }}</b>
            <span class="soluk" style="font-size:7.5pt">· {{ $y->yorum_tarihi->translatedFormat('d M') }}</span>
            @if ($y->durum === \App\Moduller\Yorum\Enums\YorumDurumu::Yanitlandi)
                <span class="rozet yesil">Yanıtlandı</span>
            @else
                <span class="rozet mercan">Yanıt bekliyor</span>
            @endif
            <div>{{ \Illuminate\Support\Str::limit($y->metin ?: '(Yalnızca puan verilmiş)', 220) }}</div>
        </div>
    @empty
        <p class="soluk">Bu dönemde yeni yorum gelmedi. Yorum standını görünür bir yere koymak yorum sayısını artırır.</p>
    @endforelse

    <table class="iki" style="margin-top: 14px"><tr>
        <td>
            <div class="kutu">
                <div class="etiket" style="color:#4B3FD6">Profil sağlığı</div>
                <div class="saglik">{{ $saglik['puan'] }}<span style="font-size:12pt; color:#8B88AA">/100</span></div>
                <table class="satir madde">
                    @foreach ($saglik['maddeler'] as $m)
                        <tr><td>{!! $m['tamam'] ? '<span class="tik">✓</span>' : '<span class="carpi">✗</span>' !!} {{ $m['ad'] }}</td><td class="sag soluk" style="font-weight:normal">{{ $m['agirlik'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </td>
        <td>
            <div class="etiket" style="color:#4B3FD6; margin-bottom: 8px">Önerilerimiz</div>
            @forelse ($eksikler->take(4) as $m)
                <div class="oneri"><b>{{ $m['ad'] }}</b><br>{{ $m['oneri'] }}</div>
            @empty
                <div class="oneri"><b>Harika gidiyor.</b><br>Profilin tüm sağlık maddelerini karşılıyor. Düzenli gönderi ve fotoğrafla bu seviyeyi koruyalım.</div>
            @endforelse
            @if ($ozet['yorum']['kotu'] > 0)
                <div class="oneri"><b>Kötü yorumlara hızlı dönüş</b><br>3 yıldız ve altı yorumlara 24 saat içinde yanıt vermek, okuyan yeni müşterilerin güvenini artırır.</div>
            @endif
        </td>
    </tr></table>

    <div class="alt-bilgi"><table><tr>
        <td>Bu rapor Bağbot tarafından Google İşletme Profili verilerinden otomatik hazırlandı.@if (filled($firma['eposta'] ?? null)) Sorular için: {{ $firma['eposta'] }}@endif</td>
        <td style="text-align:right">Sayfa 2 / 2</td>
    </tr></table></div>
</div>
</body>
</html>
