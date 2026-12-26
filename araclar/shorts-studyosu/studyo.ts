/**
 * Bağbot Shorts stüdyosu: ajans ekibinin tarayıcıda markalı kısa video ürettiği tek sayfalık araç.
 * Derleme: `npm run studyo:derle` → araclar/shorts-studyosu/dist/shorts-studyosu.html
 */
import {
    dosyaAdi,
    indir,
    kaplamaliVideo,
    kapakGorseli,
    kaydediciAyarla,
    sablonVideosu,
    yaziTipleriniYukle,
} from '../../resources/js/lib/shorts/disari';
import {
    altyaziCoz,
    altyaziOtomatik,
    altyaziSrt,
    BAGBOT_RENKLERI,
    FPS,
    guvenliAlanCiz,
    kaplamaCiz,
    kareCiz,
    SABLONLAR,
    sablonBul,
    VARSAYILAN_KAPLAMA,
    VARSAYILAN_TEMA,
    videoKareCiz,
} from '../../resources/js/lib/shorts/motor';
import type {
    KaplamaAyari,
    Sablon,
    Tema,
    Veri,
} from '../../resources/js/lib/shorts/motor';
import { SENARYOLAR } from './senaryolar';

const $ = <T extends HTMLElement = HTMLElement>(s: string) =>
    document.querySelector(s) as T;
const DEPO = 'bagbot-studyo-v1';

interface Durum {
    sekme: 'sablon' | 'video';
    sablon: string;
    veriler: Record<string, Veri>;
    tema: Omit<Tema, 'logo'>;
    kaplama: KaplamaAyari;
    altyaziMetni: string;
    kreatif: string;
    guvenliAlan: boolean;
}

function yukle(): Durum {
    const varsayilan: Durum = {
        sekme: 'sablon',
        sablon: SABLONLAR[0].id,
        veriler: {},
        tema: {
            vurgu: VARSAYILAN_TEMA.vurgu,
            imza: VARSAYILAN_TEMA.imza,
            filigran: false,
        },
        kaplama: { ...VARSAYILAN_KAPLAMA },
        altyaziMetni: '',
        kreatif: '',
        guvenliAlan: false,
    };
    try {
        const k = JSON.parse(localStorage.getItem(DEPO) ?? 'null');

        return k
            ? {
                  ...varsayilan,
                  ...k,
                  kaplama: { ...varsayilan.kaplama, ...k.kaplama },
              }
            : varsayilan;
    } catch {
        return varsayilan;
    }
}

const durum = yukle();
let logo: HTMLImageElement | null = null;

function kaydet() {
    try {
        localStorage.setItem(DEPO, JSON.stringify(durum));
    } catch {
        /* gizli sekme ya da kota: önemli değil */
    }
}

const tema = (): Tema => ({ ...durum.tema, logo });
const sablon = (): Sablon => sablonBul(durum.sablon);
const veri = (): Veri =>
    (durum.veriler[durum.sablon] ??= structuredClone(sablon().ornek));

/* ------------------------- Önizleme ------------------------- */

const tuval = $<HTMLCanvasElement>('#onizleme');
const c = tuval.getContext('2d')!;
let oynuyor = true;
let an = 0;
let sonZaman = performance.now();
const video = $<HTMLVideoElement>('#kaynak-video');

function ciz() {
    const simdi = performance.now();
    const dt = (simdi - sonZaman) / 1000;
    sonZaman = simdi;
    if (durum.sekme === 'sablon') {
        const sure = sablon().sure(veri());
        if (oynuyor) {
            an = (an + dt) % sure;
        }
        kareCiz(c, sablon(), veri(), an, tema());
        $<HTMLInputElement>('#zaman').max = String(sure);
        $<HTMLInputElement>('#zaman').value = String(an);
        $('#zaman-yazi').textContent =
            `${an.toFixed(1)} / ${sure.toFixed(1)} sn`;
    } else if (video.src && video.readyState >= 2) {
        const sure = video.duration + durum.kaplama.sonKartSure;
        if (oynuyor && video.paused && !video.ended && !kayitta) {
            video.play().catch(() => undefined);
        }
        if (!oynuyor && !video.paused && !kayitta) {
            video.pause();
        }
        let t = video.currentTime;
        if (video.ended) {
            sonKartAn += dt;
            t = video.duration + sonKartAn;
            if (sonKartAn > durum.kaplama.sonKartSure && !kayitta) {
                sonKartAn = 0;
                video.currentTime = 0;
                if (oynuyor) {
                    video.play().catch(() => undefined);
                }
            }
        }
        videoKareCiz(
            c,
            video,
            video.videoWidth,
            video.videoHeight,
            t < durum.kaplama.kapakSure ? 0.15 : 0,
        );
        kaplamaCiz(c, t, video.duration, durum.kaplama, tema());
        $<HTMLInputElement>('#zaman').max = String(sure);
        $<HTMLInputElement>('#zaman').value = String(t);
        $('#zaman-yazi').textContent =
            `${t.toFixed(1)} / ${sure.toFixed(1)} sn`;
    } else {
        c.fillStyle = BAGBOT_RENKLERI.gece;
        c.fillRect(0, 0, tuval.width, tuval.height);
        c.fillStyle = 'rgba(255,255,255,.7)';
        c.font = '600 46px "Inter Variable", sans-serif';
        c.textAlign = 'center';
        c.fillText(
            'Soldan bir video seç',
            tuval.width / 2,
            tuval.height / 2 - 160,
        );
    }
    if (durum.guvenliAlan) {
        guvenliAlanCiz(c);
    }
    requestAnimationFrame(ciz);
}
let sonKartAn = 0;
let kayitta = false;

$('#oynat').addEventListener('click', () => {
    oynuyor = !oynuyor;
    $('#oynat').textContent = oynuyor ? 'Durdur' : 'Oynat';
});
$<HTMLInputElement>('#zaman').addEventListener('input', (e) => {
    const t = parseFloat((e.target as HTMLInputElement).value);
    oynuyor = false;
    $('#oynat').textContent = 'Oynat';
    if (durum.sekme === 'sablon') {
        an = t;
    } else if (video.src) {
        video.pause();
        if (t < video.duration) {
            video.currentTime = t;
        }
    }
});
$<HTMLInputElement>('#guvenli').checked = durum.guvenliAlan;
$<HTMLInputElement>('#guvenli').addEventListener('change', (e) => {
    durum.guvenliAlan = (e.target as HTMLInputElement).checked;
    kaydet();
});

/* ------------------------- Sekmeler ------------------------- */

function sekmeGoster() {
    document
        .querySelectorAll<HTMLElement>('[data-sekme]')
        .forEach((b) =>
            b.setAttribute(
                'aria-selected',
                String(b.dataset.sekme === durum.sekme),
            ),
        );
    $('#panel-sablon').hidden = durum.sekme !== 'sablon';
    $('#panel-video').hidden = durum.sekme !== 'video';
    $('#mp4').hidden = durum.sekme !== 'sablon';
    $('#kapak').hidden = durum.sekme !== 'sablon';
    $('#video-kaydet').hidden = durum.sekme !== 'video';
    if (durum.sekme === 'sablon' && !video.paused) {
        video.pause();
    }
}
document.querySelectorAll<HTMLElement>('[data-sekme]').forEach((b) =>
    b.addEventListener('click', () => {
        durum.sekme = b.dataset.sekme as Durum['sekme'];
        kaydet();
        sekmeGoster();
    }),
);

/* ------------------------- Şablon formu ------------------------- */

function sablonListesi() {
    const kutu = $('#sablonlar');
    kutu.innerHTML = '';
    for (const grup of ['ajans', 'isletme'] as const) {
        const baslik = document.createElement('p');
        baslik.className = 'grup';
        baslik.textContent =
            grup === 'ajans' ? 'Bağbot tanıtımı' : 'İşletmeler için';
        kutu.append(baslik);
        for (const s of SABLONLAR.filter((x) => x.kitle === grup)) {
            const d = document.createElement('button');
            d.type = 'button';
            d.className = 'sablon';
            d.setAttribute('aria-pressed', String(s.id === durum.sablon));
            d.innerHTML = `<b></b><span></span>`;
            d.querySelector('b')!.textContent = s.ad;
            d.querySelector('span')!.textContent = s.aciklama;
            d.addEventListener('click', () => {
                durum.sablon = s.id;
                an = 0;
                kaydet();
                sablonListesi();
                formOlustur();
            });
            kutu.append(d);
        }
    }
}

function formOlustur() {
    const form = $('#alanlar');
    form.innerHTML = '';
    const v = veri();
    for (const a of sablon().alanlar) {
        const etiket = document.createElement('label');
        etiket.className = 'alan';
        const yazi = document.createElement('span');
        yazi.textContent = a.etiket;
        etiket.append(yazi);
        let girdi: HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement;
        if (a.tur === 'uzun' || a.tur === 'liste') {
            girdi = document.createElement('textarea');
            girdi.rows = a.tur === 'liste' ? 4 : 3;
            girdi.value = Array.isArray(v[a.ad])
                ? (v[a.ad] as string[]).join('\n')
                : String(v[a.ad] ?? '');
        } else if (a.tur === 'puan') {
            girdi = document.createElement('select');
            for (let i = 1; i <= 5; i++) {
                girdi.append(new Option(`${i} ★`, String(i)));
            }
            girdi.value = String(v[a.ad] ?? 5);
        } else {
            girdi = document.createElement('input');
            girdi.type = a.tur === 'sayi' ? 'number' : 'text';
            if (a.tur === 'sayi') {
                girdi.step = 'any';
            }
            girdi.value = String(v[a.ad] ?? '');
        }
        girdi.addEventListener('input', () => {
            const deger = girdi.value;
            v[a.ad] =
                a.tur === 'liste'
                    ? deger.split('\n')
                    : a.tur === 'sayi' || a.tur === 'puan'
                      ? parseFloat(deger.replace(',', '.')) || 0
                      : deger;
            kaydet();
        });
        etiket.append(girdi);
        form.append(etiket);
    }
}

const senaryoSec = $<HTMLSelectElement>('#senaryo');
senaryoSec.append(new Option('Hazır senaryo seç…', ''));
SENARYOLAR.forEach((s) => senaryoSec.append(new Option(s.ad, s.kod)));
senaryoSec.addEventListener('change', () => {
    const s = SENARYOLAR.find((x) => x.kod === senaryoSec.value);
    if (!s) {
        return;
    }
    durum.sablon = s.sablon;
    durum.veriler[s.sablon] = structuredClone(s.veri);
    durum.kreatif = s.kod;
    $<HTMLInputElement>('#kreatif').value = s.kod;
    an = 0;
    kaydet();
    sablonListesi();
    formOlustur();
    senaryoSec.value = '';
});
$('#sifirla').addEventListener('click', () => {
    durum.veriler[durum.sablon] = structuredClone(sablon().ornek);
    kaydet();
    formOlustur();
});

/* ------------------------- Tema ------------------------- */

$<HTMLInputElement>('#vurgu').value = durum.tema.vurgu;
$<HTMLInputElement>('#imza').value = durum.tema.imza;
$<HTMLInputElement>('#filigran').checked = durum.tema.filigran;
$<HTMLInputElement>('#kreatif').value = durum.kreatif;
$<HTMLInputElement>('#vurgu').addEventListener('input', (e) => {
    durum.tema.vurgu = (e.target as HTMLInputElement).value;
    kaydet();
});
$<HTMLInputElement>('#imza').addEventListener('input', (e) => {
    durum.tema.imza = (e.target as HTMLInputElement).value;
    kaydet();
});
$<HTMLInputElement>('#filigran').addEventListener('change', (e) => {
    durum.tema.filigran = (e.target as HTMLInputElement).checked;
    kaydet();
});
$<HTMLInputElement>('#kreatif').addEventListener('input', (e) => {
    durum.kreatif = (e.target as HTMLInputElement).value;
    kaydet();
});
$<HTMLInputElement>('#logo').addEventListener('change', (e) => {
    const f = (e.target as HTMLInputElement).files?.[0];
    if (!f) {
        logo = null;

        return;
    }
    const img = new Image();
    img.onload = () => (logo = img);
    img.src = URL.createObjectURL(f);
});
$('#logo-kaldir').addEventListener('click', () => {
    logo = null;
    $<HTMLInputElement>('#logo').value = '';
});

/* ------------------------- Dışa aktarma ------------------------- */

let iptal: AbortController | null = null;

function ilerlemeGoster(oran: number | null, yazi = '') {
    const kutu = $('#ilerleme');
    kutu.hidden = oran === null;
    $<HTMLProgressElement>('#ilerleme-cubuk').value = oran ?? 0;
    $('#ilerleme-yazi').textContent = yazi;
}

function mesaj(yazi: string, tur: 'iyi' | 'hata' = 'iyi') {
    const m = $('#mesaj');
    m.textContent = yazi;
    m.dataset.tur = tur;
    m.hidden = !yazi;
}

function dugmeler(kilit: boolean) {
    document
        .querySelectorAll<HTMLButtonElement>('.disari')
        .forEach((b) => (b.disabled = kilit));
    $('#iptal').hidden = !kilit;
}

$('#iptal').addEventListener('click', () => iptal?.abort());

$('#mp4').addEventListener('click', async () => {
    iptal = new AbortController();
    dugmeler(true);
    mesaj('');
    try {
        ilerlemeGoster(0, 'Video hazırlanıyor…');
        const s = sablon();
        const cikti = await sablonVideosu(
            s,
            veri(),
            tema(),
            (o) =>
                ilerlemeGoster(
                    o,
                    `Video hazırlanıyor… %${Math.round(o * 100)}`,
                ),
            iptal.signal,
        );
        const ad = dosyaAdi(['bagbot', durum.kreatif || s.id], cikti.uzanti);
        await indir(cikti.blob, ad);
        mesaj(
            `${ad} indirildi (${(cikti.blob.size / 1048576).toFixed(1)} MB, ${s.sure(veri()).toFixed(0)} sn${cikti.uzanti === 'webm' ? '. Bu tarayıcı MP4 kaydedemedi; Instagram ve TikTok WebM’i de kabul eder' : ''}).`,
        );
    } catch (e) {
        mesaj(
            e instanceof DOMException && e.name === 'AbortError'
                ? 'İptal edildi.'
                : `Video üretilemedi: ${(e as Error).message}`,
            'hata',
        );
    } finally {
        ilerlemeGoster(null);
        dugmeler(false);
    }
});

$('#kapak').addEventListener('click', async () => {
    const s = sablon();
    const t = durum.sekme === 'sablon' ? an : 1;
    try {
        const b = await kapakGorseli(s, veri(), tema(), t);
        await indir(
            b,
            dosyaAdi(['bagbot', durum.kreatif || s.id, 'kapak'], 'png'),
        );
        mesaj('Kapak görseli indirildi (önizlemede durdurduğun kare).');
    } catch (e) {
        mesaj((e as Error).message, 'hata');
    }
});

/* ------------------------- Kendi videon ------------------------- */

const k = durum.kaplama;
const kaplamaAlanlari: Array<[keyof KaplamaAyari, string]> = [
    ['kapakBaslik', '#kapak-baslik'],
    ['kapakAlt', '#kapak-alt'],
    ['kapakSure', '#kapak-sure'],
    ['sonKartBaslik', '#son-baslik'],
    ['sonKartDugme', '#son-dugme'],
    ['sonKartAdres', '#son-adres'],
    ['sonKartSure', '#son-sure'],
];
for (const [anahtar, secici] of kaplamaAlanlari) {
    const g = $<HTMLInputElement>(secici);
    g.value = String(k[anahtar] as string | number);
    g.addEventListener('input', () => {
        (k as unknown as Record<string, unknown>)[anahtar] =
            g.type === 'number' ? parseFloat(g.value) || 0 : g.value;
        kaydet();
    });
}
$<HTMLInputElement>('#buyuk-altyazi').checked = k.altyaziBuyuk;
$<HTMLInputElement>('#buyuk-altyazi').addEventListener('change', (e) => {
    k.altyaziBuyuk = (e.target as HTMLInputElement).checked;
    kaydet();
});

const altyaziKutu = $<HTMLTextAreaElement>('#altyazi');
altyaziKutu.value = durum.altyaziMetni;
const altyaziGuncelle = () => {
    durum.altyaziMetni = altyaziKutu.value;
    k.altyazilar = altyaziCoz(altyaziKutu.value);
    $('#altyazi-sayi').textContent = k.altyazilar.length
        ? `${k.altyazilar.length} satır altyazı okundu`
        : 'Altyazı yok';
    kaydet();
};
altyaziKutu.addEventListener('input', altyaziGuncelle);
altyaziGuncelle();

$('#otomatik').addEventListener('click', () => {
    const metin = $<HTMLTextAreaElement>('#konusma').value.trim();
    if (!metin) {
        mesaj(
            'Önce “Konuşma metni” kutusuna videoda söylenenleri yaz.',
            'hata',
        );

        return;
    }
    if (!video.duration) {
        mesaj('Önce bir video seç.', 'hata');

        return;
    }
    const bas = Math.min(durum.kaplama.kapakSure, video.duration * 0.2);
    const liste = altyaziOtomatik(metin, bas, video.duration - 0.2);
    altyaziKutu.value = liste
        .map((s) => `${s.bas.toFixed(1)}-${s.bit.toFixed(1)} ${s.metin}`)
        .join('\n');
    altyaziGuncelle();
    mesaj(
        'Metin videonun süresine yayıldı. Konuşmayla tam oturmayan satırların saniyelerini düzelt.',
    );
});

$('#srt').addEventListener('click', () => {
    if (!k.altyazilar.length) {
        mesaj('İndirilecek altyazı yok.', 'hata');

        return;
    }
    indir(
        new Blob([altyaziSrt(k.altyazilar)], {
            type: 'text/plain;charset=utf-8',
        }),
        dosyaAdi(['bagbot', durum.kreatif || 'video', 'altyazi'], srtUzanti),
    )
        .then(() =>
            mesaj(
                srtUzanti === 'srt'
                    ? 'Altyazı indirildi.'
                    : 'Altyazı .txt olarak indirildi; yüklemeden önce uzantısını .srt yap.',
            ),
        )
        .catch((e: Error) => mesaj(e.message, 'hata'));
});

$<HTMLInputElement>('#video-dosya').addEventListener('change', (e) => {
    const f = (e.target as HTMLInputElement).files?.[0];
    if (!f) {
        return;
    }
    if (video.src) {
        URL.revokeObjectURL(video.src);
    }
    video.src = URL.createObjectURL(f);
    video.muted = true;
    video.loop = false;
    sonKartAn = 0;
    video.addEventListener(
        'loadedmetadata',
        () => {
            $('#video-bilgi').textContent =
                `${f.name} · ${video.videoWidth}×${video.videoHeight} · ${video.duration.toFixed(1)} sn${video.videoWidth > video.videoHeight ? ' · yatay video: ortası kırpılır' : ''}`;
        },
        { once: true },
    );
});

$('#video-kaydet').addEventListener('click', async () => {
    if (!video.src || !video.duration) {
        mesaj('Önce bir video seç.', 'hata');

        return;
    }
    iptal = new AbortController();
    kayitta = true;
    dugmeler(true);
    mesaj('');
    try {
        ilerlemeGoster(0, 'Kaydediliyor (video baştan sona oynatılır)…');
        const cikti = await kaplamaliVideo(
            video,
            durum.kaplama,
            tema(),
            (o) => ilerlemeGoster(o, `Kaydediliyor… %${Math.round(o * 100)}`),
            iptal.signal,
        );
        const ad = dosyaAdi(
            ['bagbot', durum.kreatif || 'kendi-video'],
            cikti.uzanti,
        );
        await indir(cikti.blob, ad);
        mesaj(
            `${ad} indirildi (${(cikti.blob.size / 1048576).toFixed(1)} MB).`,
        );
    } catch (e) {
        mesaj(
            e instanceof DOMException && e.name === 'AbortError'
                ? 'İptal edildi.'
                : `Kaydedilemedi: ${(e as Error).message}`,
            'hata',
        );
    } finally {
        kayitta = false;
        video.muted = true;
        ilerlemeGoster(null);
        dugmeler(false);
    }
});

/* ------------------------- claude.ai içinde indirme ------------------------- */

// Sayfa claude.ai'de açıldığında tarayıcı indirmesi yasak; platformun indirme yetkisi kullanılır.
// Yerel dosya olarak açıldığında normal indirme çalışır.
let srtUzanti = 'srt';
type IndirmeAlani = {
    save: (i: { filename: string; data: Blob }) => Promise<unknown>;
};
const claudeNesnesi = (
    window as unknown as { claude?: { use: (ad: string) => Promise<unknown> } }
).claude;
claudeNesnesi
    ?.use('downloads')
    .then((ns) => {
        if (!ns) {
            return;
        }
        const alan = ns as IndirmeAlani;
        srtUzanti = 'txt';
        kaydediciAyarla(async (blob, ad) => {
            try {
                await alan.save({ filename: ad, data: blob });
            } catch (e) {
                const kod = (e as { code?: string }).code;
                throw new Error(
                    kod === 'declined'
                        ? 'İndirme onaylanmadı.'
                        : kod === 'rate_limited'
                          ? 'Bir indirme onayı zaten açık; birazdan tekrar dene.'
                          : 'Bu görünümde dosya kaydedilemiyor. Sayfayı tarayıcıda aç.',
                );
            }
        });
    })
    .catch(() => undefined);

/* ------------------------- Başlat ------------------------- */

tuval.width = 1080;
tuval.height = 1920;
$('#fps').textContent = `1080×1920 · ${FPS} kare/sn`;
sablonListesi();
formOlustur();
sekmeGoster();
void yaziTipleriniYukle().then(() => requestAnimationFrame(ciz));
