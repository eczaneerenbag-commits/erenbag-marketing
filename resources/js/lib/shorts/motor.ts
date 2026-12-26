/**
 * Bağbot Shorts motoru: 1080×1920 (9:16) markalı kısa videoları kare kare çizer.
 *
 * Saf tuval (canvas) kodu; DOM'a, Vue'ya ya da sunucuya bağlı değildir. Hem müşteri panelindeki
 * "Kısa video" sayfası hem de bağımsız Shorts stüdyosu aynı motoru kullanır.
 *
 * Güvenli alan: Meta'nın 2026'da birleştirdiği Reels/Hikâye kuralına göre üstten %14, alttan %35,
 * yanlardan %6 boş bırakılır. Önemli her şey ALAN içinde çizilir; YouTube ve TikTok arayüzü de bu
 * alanın dışında kalır.
 */

export const GENISLIK = 1080;
export const YUKSEKLIK = 1920;
export const FPS = 30;

export const ALAN = {
    sol: Math.round(GENISLIK * 0.06),
    sag: GENISLIK - Math.round(GENISLIK * 0.06),
    ust: Math.round(YUKSEKLIK * 0.14),
    alt: YUKSEKLIK - Math.round(YUKSEKLIK * 0.35),
} as const;

const ORTA_X = GENISLIK / 2;
const ALAN_GENISLIK = ALAN.sag - ALAN.sol;

export const BAGBOT_RENKLERI = {
    gece: '#16142E',
    gece2: '#23204A',
    menekse: '#6C5CFF',
    menekseAcik: '#A99FFF',
    mercan: '#FF7759',
    yildiz: '#F2A316',
    kagit: '#F7F6FB',
    basari: '#2BB673',
} as const;

export const YAZI = {
    baslik: '"Space Grotesk", "Inter Variable", system-ui, sans-serif',
    metin: '"Inter Variable", Inter, system-ui, sans-serif',
};

export interface Tema {
    /** Ana vurgu rengi (Bağbot'ta menekşe; müşteri videolarında işletmenin rengi) */
    vurgu: string;
    /** Ekranın altındaki imza: "Bağbot · Erenbağ Marketing" ya da işletme adı */
    imza: string;
    /** Sağ üstte küçük "Bağbot ile hazırlandı" etiketi */
    filigran: boolean;
    /** Kullanıcının yüklediği logo (isteğe bağlı) */
    logo?: CanvasImageSource | null;
}

export const VARSAYILAN_TEMA: Tema = {
    vurgu: BAGBOT_RENKLERI.menekse,
    imza: 'Bağbot · Erenbağ Marketing',
    filigran: false,
    logo: null,
};

export type AlanTuru = 'metin' | 'uzun' | 'sayi' | 'puan' | 'liste';

export interface SablonAlani {
    ad: string;
    etiket: string;
    tur: AlanTuru;
    ipucu?: string;
}

export type Veri = Record<string, string | number | string[]>;

export interface Sablon {
    id: string;
    ad: string;
    aciklama: string;
    /** ajans: Bağbot'un kendi tanıtımı; isletme: müşterinin kendi işletmesi için */
    kitle: 'ajans' | 'isletme';
    alanlar: SablonAlani[];
    ornek: Veri;
    sure: (veri: Veri) => number;
    ciz: (
        c: CanvasRenderingContext2D,
        t: number,
        veri: Veri,
        tema: Tema,
    ) => void;
}

/* ------------------------------------------------------------------ */
/* Yardımcılar                                                          */
/* ------------------------------------------------------------------ */

const sinirla = (x: number, a = 0, b = 1) => Math.min(b, Math.max(a, x));
/** t'nin [bas, bit] aralığındaki ilerlemesi (0–1) */
export const ilerleme = (t: number, bas: number, bit: number) =>
    sinirla((t - bas) / (bit - bas));
export const yumusak = (x: number) => 1 - Math.pow(1 - sinirla(x), 3);
const yumusakIc = (x: number) =>
    x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
const yayli = (x: number) => {
    const p = sinirla(x);

    return p === 0 || p === 1
        ? p
        : Math.pow(2, -10 * p) *
              Math.sin((p * 10 - 0.75) * ((2 * Math.PI) / 3)) +
              1;
};

const metin = (v: Veri[string] | undefined, yedek = ''): string =>
    v === undefined || v === null
        ? yedek
        : Array.isArray(v)
          ? v.join('\n')
          : String(v);
const sayi = (v: Veri[string] | undefined, yedek = 0): number => {
    const n =
        typeof v === 'number'
            ? v
            : parseFloat(String(v ?? '').replace(',', '.'));

    return Number.isFinite(n) ? n : yedek;
};
const liste = (v: Veri[string] | undefined): string[] =>
    (Array.isArray(v) ? v : String(v ?? '').split('\n'))
        .map((s) => s.trim())
        .filter(Boolean);

/** Türkçe sayı biçimi: 1.263 · 4,6 */
export const sayiYaz = (n: number, ondalik = 0) =>
    n.toLocaleString('tr-TR', {
        minimumFractionDigits: ondalik,
        maximumFractionDigits: ondalik,
    });

/** "Ayşe Kaya" → "Ayşe K." (yorum yazanların soyadı videoda görünmez) */
export const kisaAd = (ad: string) => {
    const p = ad.trim().split(/\s+/).filter(Boolean);
    if (p.length <= 1) {
        return p[0] ?? '';
    }

    return `${p[0]} ${p[p.length - 1].charAt(0).toLocaleUpperCase('tr-TR')}.`;
};

function yuvarlak(
    c: CanvasRenderingContext2D,
    x: number,
    y: number,
    g: number,
    y2: number,
    r: number,
) {
    c.beginPath();
    c.roundRect(x, y, g, y2, r);
}

/** Metni verilen genişliğe sığacak satırlara böler */
export function satirlaraBol(
    c: CanvasRenderingContext2D,
    yazi: string,
    genislik: number,
): string[] {
    const satirlar: string[] = [];
    for (const paragraf of yazi.split('\n')) {
        const kelimeler = paragraf.split(/\s+/).filter(Boolean);
        let satir = '';
        for (const k of kelimeler) {
            const deneme = satir ? `${satir} ${k}` : k;
            if (c.measureText(deneme).width > genislik && satir) {
                satirlar.push(satir);
                satir = k;
            } else {
                satir = deneme;
            }
        }
        satirlar.push(satir);
    }

    return satirlar;
}

interface YaziAyari {
    boyut: number;
    agirlik?: number;
    aile?: string;
    renk?: string;
    hiza?: CanvasTextAlign;
    satirAraligi?: number;
    genislik?: number;
    enFazlaSatir?: number;
}

/** Çok satırlı metin yazar, kullandığı yüksekliği döndürür. Sığmazsa boyutu küçültür. */
function yaziYaz(
    c: CanvasRenderingContext2D,
    yazi: string,
    x: number,
    y: number,
    a: YaziAyari,
): number {
    const genislik = a.genislik ?? ALAN_GENISLIK;
    let boyut = a.boyut;
    let satirlar: string[] = [];
    for (let i = 0; i < 8; i++) {
        c.font = `${a.agirlik ?? 700} ${boyut}px ${a.aile ?? YAZI.baslik}`;
        satirlar = satirlaraBol(c, yazi, genislik);
        if (!a.enFazlaSatir || satirlar.length <= a.enFazlaSatir) {
            break;
        }
        boyut *= 0.9;
    }
    if (a.enFazlaSatir && satirlar.length > a.enFazlaSatir) {
        satirlar = satirlar.slice(0, a.enFazlaSatir);
        satirlar[satirlar.length - 1] =
            satirlar[satirlar.length - 1].replace(/\s*\S*$/, '') + '…';
    }
    const aralik = boyut * (a.satirAraligi ?? 1.12);
    c.fillStyle = a.renk ?? '#fff';
    c.textAlign = a.hiza ?? 'left';
    c.textBaseline = 'top';
    satirlar.forEach((s, i) => c.fillText(s, x, y + i * aralik));

    return satirlar.length * aralik;
}

function yildizCiz(
    c: CanvasRenderingContext2D,
    x: number,
    y: number,
    r: number,
    dolu: number,
    renk: string,
    bos = 'rgba(255,255,255,.22)',
) {
    const yildizYolu = () => {
        c.beginPath();
        for (let i = 0; i < 10; i++) {
            const aci = -Math.PI / 2 + (i * Math.PI) / 5;
            const rr = i % 2 === 0 ? r : r * 0.45;
            c.lineTo(x + Math.cos(aci) * rr, y + Math.sin(aci) * rr);
        }
        c.closePath();
    };
    yildizYolu();
    c.fillStyle = bos;
    c.fill();
    if (dolu > 0) {
        c.save();
        c.beginPath();
        c.rect(x - r, y - r, 2 * r * sinirla(dolu), 2 * r);
        c.clip();
        yildizYolu();
        c.fillStyle = renk;
        c.fill();
        c.restore();
    }
}

/** Puan kadar yıldız; `p` (0–1) ile sırayla dolar */
function yildizlar(
    c: CanvasRenderingContext2D,
    x: number,
    y: number,
    r: number,
    puan: number,
    p = 1,
    bos?: string,
) {
    for (let i = 0; i < 5; i++) {
        const dolu = sinirla(puan - i) * yumusak(ilerleme(p * 5.5, i, i + 1));
        const olcek =
            1 +
            0.25 *
                Math.sin(Math.PI * ilerleme(p * 5.5, i, i + 1)) *
                (i < puan ? 1 : 0);
        yildizCiz(
            c,
            x + i * r * 2.3,
            y,
            r * olcek,
            dolu,
            BAGBOT_RENKLERI.yildiz,
            bos,
        );
    }
}

/** Bağbot logosundaki bot yüzü (yuvarlak kare kafa, iki göz, mercan iğneli anten) */
export function botCiz(
    c: CanvasRenderingContext2D,
    x: number,
    y: number,
    boyut: number,
    renk: string,
    gozKirp = 0,
) {
    const s = boyut / 100;
    c.save();
    c.translate(x, y);
    c.strokeStyle = renk;
    c.lineWidth = 6 * s;
    c.lineCap = 'round';
    c.beginPath();
    c.moveTo(50 * s, 26 * s);
    c.lineTo(50 * s, 12 * s);
    c.stroke();
    c.fillStyle = BAGBOT_RENKLERI.mercan;
    c.beginPath();
    c.arc(50 * s, 9 * s, 8 * s, 0, Math.PI * 2);
    c.fill();
    c.fillStyle = renk;
    yuvarlak(c, 10 * s, 26 * s, 80 * s, 64 * s, 22 * s);
    c.fill();
    // Açık renk kafada koyu göz, koyu kafada beyaz göz
    c.fillStyle = /^#f|^#e|^white/i.test(renk) ? BAGBOT_RENKLERI.gece : '#fff';
    const gozY = 1 - sinirla(gozKirp);
    for (const gx of [35, 65]) {
        c.beginPath();
        c.ellipse(
            gx * s,
            56 * s,
            8 * s,
            Math.max(1, 9 * s * gozY),
            0,
            0,
            Math.PI * 2,
        );
        c.fill();
    }
    c.restore();
}

/** Arka plan: gece degrade + yavaşça dolaşan iki ışık */
function arkaPlan(c: CanvasRenderingContext2D, t: number, tema: Tema) {
    const g = c.createLinearGradient(0, 0, GENISLIK, YUKSEKLIK);
    g.addColorStop(0, BAGBOT_RENKLERI.gece);
    g.addColorStop(1, BAGBOT_RENKLERI.gece2);
    c.fillStyle = g;
    c.fillRect(0, 0, GENISLIK, YUKSEKLIK);

    const isik = (
        x: number,
        y: number,
        r: number,
        renk: string,
        opak: number,
    ) => {
        const rg = c.createRadialGradient(x, y, 0, x, y, r);
        rg.addColorStop(
            0,
            renk +
                Math.round(opak * 255)
                    .toString(16)
                    .padStart(2, '0'),
        );
        rg.addColorStop(1, renk + '00');
        c.fillStyle = rg;
        c.fillRect(x - r, y - r, r * 2, r * 2);
    };
    isik(
        GENISLIK * (0.2 + 0.1 * Math.sin(t * 0.6)),
        YUKSEKLIK * (0.25 + 0.05 * Math.cos(t * 0.4)),
        900,
        renkHex(tema.vurgu),
        0.45,
    );
    isik(
        GENISLIK * (0.9 - 0.08 * Math.cos(t * 0.5)),
        YUKSEKLIK * (0.75 + 0.04 * Math.sin(t * 0.7)),
        700,
        BAGBOT_RENKLERI.mercan,
        0.22,
    );

    // İnce nokta ızgarası (dokunun ritmi)
    c.fillStyle = 'rgba(255,255,255,.045)';
    for (let gx = 40; gx < GENISLIK; gx += 60) {
        for (let gy = 40; gy < YUKSEKLIK; gy += 60) {
            c.fillRect(gx, gy, 3, 3);
        }
    }
}

function renkHex(r: string): string {
    if (/^#[0-9a-f]{6}$/i.test(r)) {
        return r;
    }
    if (/^#[0-9a-f]{3}$/i.test(r)) {
        return (
            '#' +
            r
                .slice(1)
                .split('')
                .map((h) => h + h)
                .join('')
        );
    }

    return BAGBOT_RENKLERI.menekse;
}

/** Üstte seri etiketi: ● YORUM ALARMI */
function seriEtiketi(c: CanvasRenderingContext2D, yazi: string, p: number) {
    if (!yazi) {
        return;
    }
    c.save();
    c.globalAlpha = yumusak(p);
    c.font = `700 30px ${YAZI.metin}`;
    const g = c.measureText(yazi.toLocaleUpperCase('tr-TR')).width + 80;
    const x = ALAN.sol;
    const y = ALAN.ust + 6 - 20 * (1 - yumusak(p));
    yuvarlak(c, x, y, g, 58, 29);
    c.fillStyle = 'rgba(255,255,255,.08)';
    c.fill();
    c.strokeStyle = 'rgba(255,255,255,.16)';
    c.lineWidth = 2;
    c.stroke();
    c.fillStyle = BAGBOT_RENKLERI.mercan;
    c.beginPath();
    c.arc(x + 30, y + 29, 7, 0, Math.PI * 2);
    c.fill();
    c.fillStyle = '#fff';
    c.textBaseline = 'middle';
    c.textAlign = 'left';
    c.fillText(yazi.toLocaleUpperCase('tr-TR'), x + 50, y + 31);
    c.restore();
}

/** Alt imza ve isteğe bağlı filigran */
function imza(c: CanvasRenderingContext2D, tema: Tema, opak = 1) {
    c.save();
    c.globalAlpha = opak;
    const y = ALAN.alt - 28;
    if (tema.logo) {
        c.drawImage(tema.logo, ALAN.sol, y - 18, 56, 56);
    } else {
        botCiz(c, ALAN.sol, y - 22, 56, '#fff');
    }
    c.font = `600 30px ${YAZI.metin}`;
    c.fillStyle = 'rgba(255,255,255,.78)';
    c.textAlign = 'left';
    c.textBaseline = 'middle';
    c.fillText(tema.imza, ALAN.sol + 74, y + 10);
    c.restore();
}

/** Sağ üstte küçük "Bağbot ile hazırlandı" etiketi (müşteri videolarında isteğe bağlı) */
function filigranCiz(c: CanvasRenderingContext2D) {
    c.save();
    c.font = `600 24px ${YAZI.metin}`;
    c.textAlign = 'right';
    c.textBaseline = 'middle';
    c.fillStyle = 'rgba(255,255,255,.5)';
    c.fillText('Bağbot ile hazırlandı', ALAN.sag, ALAN.ust + 34);
    c.restore();
}

/** Kancadaki gibi kelime kelime beliren büyük başlık */
function kelimeKelime(
    c: CanvasRenderingContext2D,
    yazi: string,
    t: number,
    bas: number,
    y: number,
    boyut: number,
    renk = '#fff',
    vurgu?: string,
    vurguRenk?: string,
): number {
    c.font = `700 ${boyut}px ${YAZI.baslik}`;
    const satirlar = satirlaraBol(c, yazi, ALAN_GENISLIK);
    const aralik = boyut * 1.08;
    let sira = 0;
    const disSaydamlik = c.globalAlpha;
    const vurguKelimeler = new Set(
        (vurgu ?? '').toLocaleLowerCase('tr-TR').split(/\s+/).filter(Boolean),
    );
    satirlar.forEach((s, i) => {
        let x = ALAN.sol;
        for (const k of s.split(' ')) {
            const p = yumusak(
                ilerleme(t, bas + sira * 0.09, bas + sira * 0.09 + 0.45),
            );
            c.save();
            c.globalAlpha = disSaydamlik * p;
            c.fillStyle = vurguKelimeler.has(
                k.toLocaleLowerCase('tr-TR').replace(/[.,!?'"“”]/g, ''),
            )
                ? (vurguRenk ?? BAGBOT_RENKLERI.menekseAcik)
                : renk;
            c.textBaseline = 'top';
            c.textAlign = 'left';
            c.fillText(k, x, y + i * aralik + 40 * (1 - p));
            c.restore();
            x += c.measureText(k + ' ').width;
            sira++;
        }
    });

    return satirlar.length * aralik;
}

/** Son kart: çağrı + düğme + adres */
function cagriKarti(
    c: CanvasRenderingContext2D,
    t: number,
    bas: number,
    veri: { baslik: string; dugme: string; adres: string },
    tema: Tema,
) {
    const p = ilerleme(t, bas, bas + 0.6);
    if (p <= 0) {
        return;
    }
    c.save();
    c.globalAlpha = yumusak(p);
    const merkezY = (ALAN.ust + ALAN.alt) / 2 - 120;
    if (tema.logo) {
        const l = 170 * yayli(p);
        c.drawImage(tema.logo, ORTA_X - l / 2, merkezY - 330, l, l);
    } else {
        const b = 180 * yayli(p);
        botCiz(
            c,
            ORTA_X - b / 2,
            merkezY - 340,
            b,
            '#fff',
            Math.max(0, Math.sin((t - bas) * 3) > 0.97 ? 1 : 0),
        );
    }
    const h = yaziYaz(c, veri.baslik, ORTA_X, merkezY - 110, {
        boyut: 82,
        hiza: 'center',
        enFazlaSatir: 3,
    });
    const dy = merkezY - 110 + h + 50;
    c.font = `700 46px ${YAZI.metin}`;
    const g = Math.min(ALAN_GENISLIK, c.measureText(veri.dugme).width + 120);
    const nabiz = 1 + 0.03 * Math.sin((t - bas) * 6);
    c.save();
    c.translate(ORTA_X, dy + 60);
    c.scale(nabiz, nabiz);
    yuvarlak(c, -g / 2, -60, g, 120, 60);
    c.fillStyle = BAGBOT_RENKLERI.mercan;
    c.fill();
    c.fillStyle = '#fff';
    c.textAlign = 'center';
    c.textBaseline = 'middle';
    c.fillText(veri.dugme, 0, 3);
    c.restore();
    if (veri.adres) {
        c.font = `500 36px ${YAZI.metin}`;
        c.fillStyle = 'rgba(255,255,255,.75)';
        c.textAlign = 'center';
        c.fillText(veri.adres, ORTA_X, dy + 175);
    }
    c.restore();
}

/** Beyaz kart: yorum gösterimi */
function yorumKarti(
    c: CanvasRenderingContext2D,
    x: number,
    y: number,
    g: number,
    v: {
        yazar: string;
        puan: number;
        yorum: string;
        tarih: string;
        etiket?: string;
        etiketRenk?: string;
    },
    yildizP: number,
    enFazlaSatir = 5,
): number {
    c.font = `500 40px ${YAZI.metin}`;
    const satirlar = Math.min(
        enFazlaSatir,
        satirlaraBol(c, v.yorum, g - 100).length,
    );
    const yuk = 230 + satirlar * 52;
    c.save();
    c.shadowColor = 'rgba(0,0,0,.35)';
    c.shadowBlur = 50;
    c.shadowOffsetY = 20;
    yuvarlak(c, x, y, g, yuk, 36);
    c.fillStyle = '#fff';
    c.fill();
    c.restore();
    // avatar
    c.fillStyle = '#EFEDF7';
    c.beginPath();
    c.arc(x + 85, y + 85, 40, 0, Math.PI * 2);
    c.fill();
    c.fillStyle = BAGBOT_RENKLERI.gece2;
    c.font = `700 36px ${YAZI.baslik}`;
    c.textAlign = 'center';
    c.textBaseline = 'middle';
    c.fillText(
        v.yazar.charAt(0).toLocaleUpperCase('tr-TR') || '?',
        x + 85,
        y + 87,
    );
    c.textAlign = 'left';
    c.textBaseline = 'alphabetic';
    c.fillStyle = BAGBOT_RENKLERI.gece;
    c.font = `700 38px ${YAZI.metin}`;
    c.fillText(v.yazar, x + 145, y + 75);
    c.fillStyle = '#6B6890';
    c.font = `500 28px ${YAZI.metin}`;
    c.fillText(v.tarih, x + 145, y + 115);
    yildizlar(c, x + 75, y + 160, 22, v.puan, yildizP, '#E4E1F2');
    if (v.etiket) {
        c.font = `700 26px ${YAZI.metin}`;
        const eg = c.measureText(v.etiket).width + 36;
        yuvarlak(c, x + g - eg - 40, y + 50, eg, 48, 24);
        c.fillStyle = (v.etiketRenk ?? BAGBOT_RENKLERI.mercan) + '22';
        c.fill();
        c.fillStyle = v.etiketRenk ?? BAGBOT_RENKLERI.mercan;
        c.textBaseline = 'middle';
        c.fillText(v.etiket, x + g - eg - 22, y + 75);
    }
    yaziYaz(c, v.yorum, x + 50, y + 205, {
        boyut: 40,
        agirlik: 500,
        aile: YAZI.metin,
        renk: '#23204A',
        genislik: g - 100,
        satirAraligi: 1.3,
        enFazlaSatir,
    });

    return yuk;
}

/** Sayacı yumuşakça sayarak yazar */
const say = (hedef: number, p: number) => hedef * yumusakIc(sinirla(p));

/* ------------------------------------------------------------------ */
/* Şablonlar                                                            */
/* ------------------------------------------------------------------ */

const cagriAlanlari: SablonAlani[] = [
    { ad: 'cagri', etiket: 'Son kart başlığı', tur: 'metin' },
    { ad: 'dugme', etiket: 'Düğme yazısı', tur: 'metin' },
    { ad: 'adres', etiket: 'Alt satır (adres, link)', tur: 'metin' },
];

const yorumAlarmi: Sablon = {
    id: 'yorum-alarmi',
    ad: 'Yorum alarmı',
    aciklama: 'Kötü yorum gelir, e-posta düşer, taslak 1 dakikada onaylanır.',
    kitle: 'ajans',
    alanlar: [
        { ad: 'seri', etiket: 'Seri etiketi', tur: 'metin' },
        { ad: 'kanca', etiket: 'Kanca (ilk 2 saniye)', tur: 'metin' },
        { ad: 'yazar', etiket: 'Yorumu yazan', tur: 'metin' },
        { ad: 'puan', etiket: 'Puan (1–5)', tur: 'puan' },
        { ad: 'yorum', etiket: 'Yorum', tur: 'uzun' },
        { ad: 'taslak', etiket: 'Bağbot taslağı', tur: 'uzun' },
        { ad: 'sonuc', etiket: 'Sonuç etiketi', tur: 'metin' },
        ...cagriAlanlari,
    ],
    ornek: {
        seri: 'Yorum alarmı',
        kanca: 'Bu yorumu 3 gün cevapsız bıraktın.',
        yazar: 'Hasan Y.',
        puan: 2,
        yorum: 'Bekleme süresi çok uzundu, telefona ulaşmak da zor oldu.',
        taslak: 'Hasan Bey, yaşadığınız için gerçekten üzgünüz. Durumu inceliyoruz; bize 0272 000 00 00 üzerinden ulaşırsanız birlikte çözelim.',
        sonuc: 'Yanıtlandı · 3 dakikada',
        cagri: 'Kötü yorumu ilk sen öğren.',
        dugme: 'Ücretsiz analiz iste',
        adres: 'erenbag-marketing.com',
    },
    sure: () => 16,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        seriEtiketi(
            c,
            metin(v.seri),
            ilerleme(t, 0, 0.5) * (1 - ilerleme(t, 12.6, 13)),
        );

        // 0–2.4 kanca
        if (t < 2.6) {
            c.save();
            c.globalAlpha = 1 - ilerleme(t, 2.2, 2.6);
            kelimeKelime(
                c,
                metin(v.kanca),
                t,
                0.15,
                ALAN.ust + 200,
                104,
                '#fff',
                '3 gün cevapsız',
                BAGBOT_RENKLERI.mercan,
            );
            c.restore();
        }

        const kartY = ALAN.ust + 110;
        const kartP = yumusak(ilerleme(t, 2.3, 3.0));
        const bitisP = ilerleme(t, 12.6, 13.0);
        if (t >= 2.3 && t < 13.1) {
            c.save();
            c.globalAlpha = kartP * (1 - bitisP);
            c.translate(0, 120 * (1 - kartP));
            const yanitlandi = t > 11.9;
            const yuk = yorumKarti(
                c,
                ALAN.sol,
                kartY,
                ALAN_GENISLIK,
                {
                    yazar: metin(v.yazar),
                    puan: sayi(v.puan, 2),
                    yorum: metin(v.yorum),
                    tarih: '3 gün önce',
                    etiket: yanitlandi ? 'Yanıtlandı' : 'Yanıtsız',
                    etiketRenk: yanitlandi
                        ? BAGBOT_RENKLERI.basari
                        : BAGBOT_RENKLERI.mercan,
                },
                ilerleme(t, 2.6, 3.6),
                3,
            );

            // 4.4–7.5 e-posta bildirimi kartın üstüne düşer
            const bildirimP =
                ilerleme(t, 4.2, 4.8) * (1 - ilerleme(t, 7.6, 8.0));
            if (bildirimP > 0) {
                const by =
                    kartY - 90 + 120 * (1 - yayli(ilerleme(t, 4.2, 4.9)));
                c.save();
                c.globalAlpha *= yumusak(bildirimP);
                c.shadowColor = 'rgba(0,0,0,.4)';
                c.shadowBlur = 40;
                yuvarlak(c, ALAN.sol + 30, by, ALAN_GENISLIK - 60, 150, 30);
                c.fillStyle = BAGBOT_RENKLERI.gece2;
                c.fill();
                c.shadowBlur = 0;
                c.strokeStyle = BAGBOT_RENKLERI.mercan;
                c.lineWidth = 3;
                c.stroke();
                botCiz(c, ALAN.sol + 60, by + 30, 90, BAGBOT_RENKLERI.mercan);
                c.fillStyle = '#fff';
                c.font = `700 36px ${YAZI.metin}`;
                c.textAlign = 'left';
                c.textBaseline = 'alphabetic';
                c.fillText(
                    `Kötü yorum geldi (${sayi(v.puan, 2)}★)`,
                    ALAN.sol + 175,
                    by + 68,
                );
                c.fillStyle = 'rgba(255,255,255,.7)';
                c.font = `500 30px ${YAZI.metin}`;
                c.fillText(
                    'Bağbot · Taslak hazır, onayını bekliyor',
                    ALAN.sol + 175,
                    by + 112,
                );
                c.restore();
            }

            // 7.6–11.5 taslak yazılır
            const tY = kartY + yuk + 50;
            const taslakP = ilerleme(t, 7.6, 8.1);
            if (taslakP > 0) {
                c.save();
                c.globalAlpha *= yumusak(taslakP);
                const taslak = metin(v.taslak);
                const yazilan = taslak.slice(
                    0,
                    Math.round(taslak.length * ilerleme(t, 8.0, 10.8)),
                );
                c.font = `500 36px ${YAZI.metin}`;
                const satir = Math.min(
                    5,
                    satirlaraBol(c, taslak, ALAN_GENISLIK - 100).length,
                );
                const tyuk = 120 + satir * 47;
                yuvarlak(c, ALAN.sol, tY, ALAN_GENISLIK, tyuk, 30);
                c.fillStyle = 'rgba(255,255,255,.08)';
                c.fill();
                c.strokeStyle = tema.vurgu;
                c.lineWidth = 3;
                c.stroke();
                botCiz(
                    c,
                    ALAN.sol + 40,
                    tY + 26,
                    46,
                    BAGBOT_RENKLERI.menekseAcik,
                );
                c.fillStyle = BAGBOT_RENKLERI.menekseAcik;
                c.font = `700 28px ${YAZI.metin}`;
                c.textAlign = 'left';
                c.textBaseline = 'middle';
                c.fillText('Bağbot’un taslağı', ALAN.sol + 100, tY + 50);
                const imlec =
                    Math.floor(t * 2.5) % 2 === 0 && t < 11 ? '▍' : '';
                yaziYaz(c, yazilan + imlec, ALAN.sol + 50, tY + 95, {
                    boyut: 36,
                    agirlik: 500,
                    aile: YAZI.metin,
                    renk: '#fff',
                    genislik: ALAN_GENISLIK - 100,
                    satirAraligi: 1.3,
                    enFazlaSatir: 5,
                });
                c.restore();

                // 11.0–12.6 onay düğmesi
                const dP = ilerleme(t, 10.9, 11.3);
                if (dP > 0) {
                    const dY = tY + tyuk + 40;
                    const basildi =
                        ilerleme(t, 11.7, 11.9) * (1 - ilerleme(t, 11.9, 12.1));
                    const g = 520;
                    c.save();
                    c.globalAlpha *= yumusak(dP);
                    c.translate(ALAN.sol + g / 2, dY + 55);
                    c.scale(1 - 0.08 * basildi, 1 - 0.08 * basildi);
                    yuvarlak(c, -g / 2, -55, g, 110, 55);
                    c.fillStyle =
                        t > 11.9 ? BAGBOT_RENKLERI.basari : tema.vurgu;
                    c.fill();
                    c.fillStyle = '#fff';
                    c.font = `700 38px ${YAZI.metin}`;
                    c.textAlign = 'center';
                    c.textBaseline = 'middle';
                    c.fillText(
                        t > 11.9
                            ? '✓  ' + metin(v.sonuc, 'Yanıtlandı')
                            : 'Onayla ve yayınla',
                        0,
                        3,
                    );
                    c.restore();
                    // parmak
                    const parmakP = ilerleme(t, 11.2, 11.75);
                    if (parmakP > 0 && t < 12.4) {
                        c.save();
                        c.globalAlpha *= 1 - ilerleme(t, 12.1, 12.4);
                        c.fillStyle = 'rgba(255,255,255,.9)';
                        c.beginPath();
                        c.arc(
                            ALAN.sol + g / 2 + 160 * (1 - yumusak(parmakP)),
                            dY + 55 + 200 * (1 - yumusak(parmakP)),
                            34 - 8 * basildi,
                            0,
                            Math.PI * 2,
                        );
                        c.fill();
                        c.restore();
                    }
                }
            }
            c.restore();
        }

        cagriKarti(
            c,
            t,
            13.0,
            {
                baslik: metin(v.cagri),
                dugme: metin(v.dugme),
                adres: metin(v.adres),
            },
            tema,
        );
        imza(c, tema, 1 - ilerleme(t, 12.6, 13) * 0.4);
    },
};

const onceSonra: Sablon = {
    id: 'once-sonra',
    ad: 'Önce / sonra',
    aciklama: 'Üç ölçüde önceki ve sonraki değer, sayarak büyür.',
    kitle: 'ajans',
    alanlar: [
        { ad: 'seri', etiket: 'Seri etiketi', tur: 'metin' },
        { ad: 'baslik', etiket: 'Başlık', tur: 'metin' },
        { ad: 'once', etiket: '“Önce” etiketi', tur: 'metin' },
        { ad: 'sonra', etiket: '“Sonra” etiketi', tur: 'metin' },
        { ad: 'olcu1', etiket: '1. ölçü adı', tur: 'metin' },
        { ad: 'o1', etiket: '1. önce', tur: 'sayi' },
        { ad: 's1', etiket: '1. sonra', tur: 'sayi' },
        { ad: 'olcu2', etiket: '2. ölçü adı', tur: 'metin' },
        { ad: 'o2', etiket: '2. önce', tur: 'sayi' },
        { ad: 's2', etiket: '2. sonra', tur: 'sayi' },
        { ad: 'olcu3', etiket: '3. ölçü adı', tur: 'metin' },
        { ad: 'o3', etiket: '3. önce', tur: 'sayi' },
        { ad: 's3', etiket: '3. sonra', tur: 'sayi' },
        { ad: 'dipnot', etiket: 'Dipnot (temsili veri ise yaz)', tur: 'metin' },
        ...cagriAlanlari,
    ],
    ornek: {
        seri: 'Önce / sonra',
        baslik: '3,9’dan 4,6’ya 90 günde.',
        once: 'Ocak',
        sonra: 'Nisan',
        olcu1: 'Google puanı',
        o1: 3.9,
        s1: 4.6,
        olcu2: 'Yorum sayısı',
        o2: 28,
        s2: 74,
        olcu3: 'Aylık görüntülenme',
        o3: 640,
        s3: 1980,
        dipnot: 'Temsili örnek',
        cagri: 'Sıradaki profil seninki olsun.',
        dugme: 'Ücretsiz analiz iste',
        adres: 'erenbag-marketing.com',
    },
    sure: () => 15,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        const cikis = ilerleme(t, 11.4, 11.9);
        seriEtiketi(c, metin(v.seri), ilerleme(t, 0, 0.5) * (1 - cikis));
        c.save();
        c.globalAlpha = 1 - cikis;
        const bh = kelimeKelime(
            c,
            metin(v.baslik),
            t,
            0.1,
            ALAN.ust + 100,
            84,
            '#fff',
        );
        const ustY = ALAN.ust + 120 + bh;
        // sütun başlıkları
        const sutunP = yumusak(ilerleme(t, 1.6, 2.1));
        c.globalAlpha = (1 - cikis) * sutunP;
        c.font = `700 30px ${YAZI.metin}`;
        c.textBaseline = 'alphabetic';
        c.fillStyle = 'rgba(255,255,255,.55)';
        c.textAlign = 'right';
        c.fillText(
            metin(v.once).toLocaleUpperCase('tr-TR'),
            ALAN.sol + 560,
            ustY,
        );
        c.fillStyle = BAGBOT_RENKLERI.menekseAcik;
        c.fillText(
            metin(v.sonra).toLocaleUpperCase('tr-TR'),
            ALAN.sag - 20,
            ustY,
        );
        c.globalAlpha = 1 - cikis;

        for (let i = 1; i <= 3; i++) {
            const bas = 2 + (i - 1) * 2.2;
            const p = ilerleme(t, bas, bas + 0.5);
            if (p <= 0) {
                continue;
            }
            const y = ustY + 30 + (i - 1) * 172;
            const o = sayi(v[`o${i}`]);
            const s = sayi(v[`s${i}`]);
            const ondalik = o % 1 !== 0 || s % 1 !== 0 ? 1 : 0;
            c.save();
            c.globalAlpha *= yumusak(p);
            c.translate(60 * (1 - yumusak(p)), 0);
            yuvarlak(c, ALAN.sol, y, ALAN_GENISLIK, 152, 30);
            c.fillStyle = 'rgba(255,255,255,.07)';
            c.fill();
            c.fillStyle = '#fff';
            c.font = `600 34px ${YAZI.metin}`;
            c.textAlign = 'left';
            c.textBaseline = 'alphabetic';
            c.fillText(metin(v[`olcu${i}`]), ALAN.sol + 40, y + 60);
            c.font = `700 62px ${YAZI.baslik}`;
            c.fillStyle = 'rgba(255,255,255,.55)';
            c.textAlign = 'right';
            c.fillText(sayiYaz(o, ondalik), ALAN.sol + 560, y + 128);
            c.fillStyle = BAGBOT_RENKLERI.mercan;
            c.font = `700 56px ${YAZI.metin}`;
            c.textAlign = 'center';
            c.fillText('→', ALAN.sol + 640, y + 124);
            const sp = ilerleme(t, bas + 0.4, bas + 1.8);
            c.font = `700 78px ${YAZI.baslik}`;
            c.fillStyle = '#fff';
            c.textAlign = 'right';
            c.fillText(
                sayiYaz(o + say(s - o, sp), ondalik),
                ALAN.sag - 20,
                y + 132,
            );
            if (sp >= 1 && o > 0) {
                const fark = Math.round(((s - o) / o) * 100);
                c.font = `700 28px ${YAZI.metin}`;
                c.fillStyle = BAGBOT_RENKLERI.basari;
                c.fillText(
                    `${fark >= 0 ? '+' : ''}%${sayiYaz(Math.abs(fark))}`,
                    ALAN.sag - 20,
                    y + 58,
                );
            }
            c.restore();
        }
        if (metin(v.dipnot)) {
            c.globalAlpha = (1 - cikis) * yumusak(ilerleme(t, 8.5, 9));
            c.font = `500 26px ${YAZI.metin}`;
            c.fillStyle = 'rgba(255,255,255,.5)';
            c.textAlign = 'left';
            c.fillText(metin(v.dipnot), ALAN.sol, ustY + 30 + 3 * 172 + 20);
        }
        c.restore();
        cagriKarti(
            c,
            t,
            11.8,
            {
                baslik: metin(v.cagri),
                dugme: metin(v.dugme),
                adres: metin(v.adres),
            },
            tema,
        );
        imza(c, tema, 1 - cikis * 0.4);
    },
};

const ucIpucu: Sablon = {
    id: 'uc-ipucu',
    ad: '3 ipucu',
    aciklama: 'Başlık ve sırayla üç kısa ipucu. Eğitici seri.',
    kitle: 'ajans',
    alanlar: [
        { ad: 'seri', etiket: 'Seri etiketi', tur: 'metin' },
        { ad: 'baslik', etiket: 'Başlık', tur: 'metin' },
        {
            ad: 'ipuclari',
            etiket: 'İpuçları (her satıra bir: Başlık | açıklama)',
            tur: 'liste',
        },
        ...cagriAlanlari,
    ],
    ornek: {
        seri: '60 saniyede ipucu',
        baslik: 'Google profilinde yaptığın 3 hata',
        ipuclari: [
            'Çalışma saatleri yanlış | Bayram ve tatil saatlerini girmeyen işletme kapalı sanılır.',
            'Fotoğraflar 2 yıllık | Müşteri bugünkü dükkânı görmek ister; ayda en az 5 yeni fotoğraf.',
            'Yorumlara cevap yok | Yanıtlanan profil daha güvenilir görünür. Kötü yoruma 24 saatte dön.',
        ],
        cagri: 'Profilinde hangisi var? Ücretsiz bakalım.',
        dugme: 'Ücretsiz analiz iste',
        adres: 'erenbag-marketing.com',
    },
    sure: (v) => 3.2 + liste(v.ipuclari).slice(0, 5).length * 5.4 + 3.5,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        const ipuclari = liste(v.ipuclari).slice(0, 5);
        const cagriBas = 3.2 + ipuclari.length * 5.4;
        const cikis = ilerleme(t, cagriBas - 0.4, cagriBas);
        seriEtiketi(c, metin(v.seri), ilerleme(t, 0, 0.5) * (1 - cikis));

        // başlık: önce ortada büyük, sonra yukarıya küçülerek yerleşir
        const kucul = yumusak(ilerleme(t, 2.6, 3.2));
        c.save();
        c.globalAlpha = 1 - cikis;
        if (kucul < 1) {
            c.globalAlpha *= 1 - kucul;
            kelimeKelime(c, metin(v.baslik), t, 0.1, ALAN.ust + 220, 108);
        }
        c.globalAlpha = (1 - cikis) * kucul;
        yaziYaz(c, metin(v.baslik), ALAN.sol, ALAN.ust + 105, {
            boyut: 52,
            renk: 'rgba(255,255,255,.8)',
            enFazlaSatir: 2,
        });
        c.restore();

        ipuclari.forEach((satir, i) => {
            const bas = 3.2 + i * 5.4;
            const p = ilerleme(t, bas, bas + 0.55);
            const son =
                i === ipuclari.length - 1
                    ? cikis
                    : ilerleme(t, bas + 5.0, bas + 5.4);
            if (p <= 0 || son >= 1) {
                return;
            }
            const [baslik, aciklama = ''] = satir
                .split('|')
                .map((s) => s.trim());
            c.save();
            c.globalAlpha = yumusak(p) * (1 - son);
            const y = ALAN.ust + 300;
            c.font = `700 300px ${YAZI.baslik}`;
            c.fillStyle = BAGBOT_RENKLERI.mercan;
            c.textAlign = 'left';
            c.textBaseline = 'top';
            const kayma = 80 * (1 - yayli(p)) - 80 * son;
            c.fillText(String(i + 1), ALAN.sol - 10 + kayma, y - 40);
            const h = yaziYaz(c, baslik, ALAN.sol + kayma, y + 290, {
                boyut: 76,
                enFazlaSatir: 2,
            });
            c.globalAlpha *= yumusak(ilerleme(t, bas + 0.5, bas + 1));
            yaziYaz(c, aciklama, ALAN.sol + kayma, y + 320 + h, {
                boyut: 42,
                agirlik: 500,
                aile: YAZI.metin,
                renk: 'rgba(255,255,255,.78)',
                satirAraligi: 1.3,
                enFazlaSatir: 4,
            });
            c.restore();
        });

        // ilerleme noktaları
        c.save();
        c.globalAlpha = (1 - cikis) * kucul;
        ipuclari.forEach((_, i) => {
            const etkin = t >= 3.2 + i * 5.4;
            yuvarlak(
                c,
                ALAN.sag - (ipuclari.length - i) * 70,
                ALAN.ust + 22,
                56,
                14,
                7,
            );
            c.fillStyle = etkin ? tema.vurgu : 'rgba(255,255,255,.18)';
            c.fill();
        });
        c.restore();

        cagriKarti(
            c,
            t,
            cagriBas,
            {
                baslik: metin(v.cagri),
                dugme: metin(v.dugme),
                adres: metin(v.adres),
            },
            tema,
        );
        imza(c, tema, 1 - cikis * 0.4);
    },
};

const buyukRakam: Sablon = {
    id: 'buyuk-rakam',
    ad: 'Rakamı tahmin et',
    aciklama: 'Soru, 3 saniyelik tahmin süresi, sayarak büyüyen dev rakam.',
    kitle: 'ajans',
    alanlar: [
        { ad: 'seri', etiket: 'Seri etiketi', tur: 'metin' },
        { ad: 'soru', etiket: 'Soru', tur: 'metin' },
        { ad: 'rakam', etiket: 'Rakam', tur: 'sayi' },
        { ad: 'birim', etiket: 'Birim (kez, %, TL…)', tur: 'metin' },
        { ad: 'aciklama', etiket: 'Açıklama', tur: 'uzun' },
        ...cagriAlanlari,
    ],
    ornek: {
        seri: 'Rakamı tahmin et',
        soru: 'Sandıklı’da bir kafenin Google profili ayda kaç kez görüntüleniyor?',
        rakam: 1263,
        birim: 'kez',
        aciklama:
            'Her biri bir müşteri adayı. Profil eksikse bu kişiler rakibe gider.',
        cagri: 'Senin profilin kaç kez görülüyor?',
        dugme: 'Ücretsiz analiz iste',
        adres: 'erenbag-marketing.com',
    },
    sure: () => 13,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        const cikis = ilerleme(t, 10.1, 10.5);
        seriEtiketi(c, metin(v.seri), ilerleme(t, 0, 0.5) * (1 - cikis));
        c.save();
        c.globalAlpha = 1 - cikis;
        const soruKucul = yumusak(ilerleme(t, 5.6, 6.1));
        if (soruKucul < 1) {
            c.globalAlpha = (1 - cikis) * (1 - soruKucul);
            const h = kelimeKelime(
                c,
                metin(v.soru),
                t,
                0.1,
                ALAN.ust + 110,
                84,
            );
            // tahmin halkası
            const hp = ilerleme(t, 2.4, 5.4);
            if (t > 2.2) {
                const cy = Math.min(ALAN.ust + 160 + h + 150, ALAN.alt - 270);
                c.lineWidth = 18;
                c.strokeStyle = 'rgba(255,255,255,.12)';
                c.beginPath();
                c.arc(ORTA_X, cy, 110, 0, Math.PI * 2);
                c.stroke();
                c.strokeStyle = BAGBOT_RENKLERI.mercan;
                c.lineCap = 'round';
                c.beginPath();
                c.arc(
                    ORTA_X,
                    cy,
                    110,
                    -Math.PI / 2,
                    -Math.PI / 2 + Math.PI * 2 * hp,
                );
                c.stroke();
                c.fillStyle = '#fff';
                c.font = `700 110px ${YAZI.baslik}`;
                c.textAlign = 'center';
                c.textBaseline = 'middle';
                c.fillText(
                    String(Math.max(1, 3 - Math.floor(hp * 3))),
                    ORTA_X,
                    cy + 8,
                );
                c.font = `600 34px ${YAZI.metin}`;
                c.fillStyle = 'rgba(255,255,255,.7)';
                c.fillText('Tahminini yorumlara yaz', ORTA_X, cy + 160);
            }
        }
        c.globalAlpha = (1 - cikis) * soruKucul;
        if (soruKucul > 0) {
            yaziYaz(c, metin(v.soru), ALAN.sol, ALAN.ust + 110, {
                boyut: 46,
                renk: 'rgba(255,255,255,.78)',
                enFazlaSatir: 3,
            });
            const rp = ilerleme(t, 6.0, 8.0);
            const r = sayi(v.rakam);
            const ondalik = r % 1 !== 0 ? 1 : 0;
            const yazi = sayiYaz(say(r, rp), ondalik);
            const olcek = 1 + 0.06 * Math.sin(Math.PI * ilerleme(t, 8.0, 8.4));
            c.save();
            c.translate(ORTA_X, ALAN.ust + 470);
            c.scale(olcek, olcek);
            let boyut = 300;
            c.font = `700 ${boyut}px ${YAZI.baslik}`;
            while (c.measureText(yazi).width > ALAN_GENISLIK && boyut > 120) {
                boyut -= 10;
                c.font = `700 ${boyut}px ${YAZI.baslik}`;
            }
            c.fillStyle = '#fff';
            c.textAlign = 'center';
            c.textBaseline = 'middle';
            c.fillText(yazi, 0, 0);
            c.font = `700 64px ${YAZI.baslik}`;
            c.fillStyle = BAGBOT_RENKLERI.mercan;
            c.fillText(metin(v.birim), 0, boyut * 0.62);
            c.restore();
            c.globalAlpha *= yumusak(ilerleme(t, 8.2, 8.8));
            yaziYaz(c, metin(v.aciklama), ORTA_X, ALAN.ust + 740, {
                boyut: 42,
                agirlik: 500,
                aile: YAZI.metin,
                hiza: 'center',
                renk: 'rgba(255,255,255,.85)',
                satirAraligi: 1.3,
                enFazlaSatir: 3,
            });
        }
        c.restore();
        cagriKarti(
            c,
            t,
            10.4,
            {
                baslik: metin(v.cagri),
                dugme: metin(v.dugme),
                adres: metin(v.adres),
            },
            tema,
        );
        imza(c, tema, 1 - cikis * 0.4);
    },
};

/* ---- İşletmelerin kendi videoları (müşteri paneli) ---- */

const musteriYorumu: Sablon = {
    id: 'musteri-yorumu',
    ad: 'Müşteri yorumu',
    aciklama: 'Google’daki bir yorumu teşekkür videosuna çevirir.',
    kitle: 'isletme',
    alanlar: [
        { ad: 'isletme', etiket: 'İşletme adı', tur: 'metin' },
        { ad: 'ust', etiket: 'Üst yazı', tur: 'metin' },
        {
            ad: 'yazar',
            etiket: 'Yorumu yazan (soyadı kısaltılır)',
            tur: 'metin',
        },
        { ad: 'puan', etiket: 'Puan', tur: 'puan' },
        { ad: 'yorum', etiket: 'Yorum', tur: 'uzun' },
        { ad: 'genelPuan', etiket: 'Google puanı', tur: 'sayi' },
        { ad: 'yorumSayisi', etiket: 'Yorum sayısı', tur: 'sayi' },
        { ad: 'cagri', etiket: 'Son kart başlığı', tur: 'metin' },
        { ad: 'dugme', etiket: 'Düğme yazısı', tur: 'metin' },
        { ad: 'adres', etiket: 'Alt satır', tur: 'metin' },
    ],
    ornek: {
        isletme: 'Erenbağ Eczanesi',
        ust: 'Müşterilerimiz ne diyor?',
        yazar: 'Ayşe K.',
        puan: 5,
        yorum: 'Çok ilgili bir ekip, her sorumuza sabırla cevap verdiler. Kesinlikle tavsiye ederim.',
        genelPuan: 4.8,
        yorumSayisi: 126,
        cagri: 'Teşekkürler Sandıklı!',
        dugme: 'Google’da bizi bul',
        adres: 'Sandıklı · Afyonkarahisar',
    },
    sure: () => 12,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        const cikis = ilerleme(t, 8.6, 9.0);
        c.save();
        c.globalAlpha = 1 - cikis;
        const h = kelimeKelime(c, metin(v.ust), t, 0.1, ALAN.ust + 60, 88);
        // büyük tırnak
        c.globalAlpha = (1 - cikis) * yumusak(ilerleme(t, 1.2, 1.8)) * 0.9;
        c.font = `700 260px ${YAZI.baslik}`;
        c.fillStyle = tema.vurgu;
        c.textAlign = 'left';
        c.textBaseline = 'top';
        c.fillText('“', ALAN.sol - 10, ALAN.ust + 60 + h - 10);
        const kp = yumusak(ilerleme(t, 1.6, 2.3));
        c.globalAlpha = (1 - cikis) * kp;
        c.translate(0, 100 * (1 - kp));
        yorumKarti(
            c,
            ALAN.sol,
            ALAN.ust + 140 + h + 120,
            ALAN_GENISLIK,
            {
                yazar: kisaAd(metin(v.yazar)),
                puan: sayi(v.puan, 5),
                yorum: metin(v.yorum),
                tarih: 'Google yorumu',
            },
            ilerleme(t, 2.2, 3.4),
            6,
        );
        c.restore();

        // son kart: işletme + puan
        const sp = ilerleme(t, 8.9, 9.5);
        if (sp > 0) {
            c.save();
            c.globalAlpha = yumusak(sp);
            const y = ALAN.ust + 90;
            yaziYaz(c, metin(v.isletme), ORTA_X, y, {
                boyut: 90,
                hiza: 'center',
                enFazlaSatir: 2,
            });
            const gp = sayi(v.genelPuan, 4.8);
            c.font = `700 170px ${YAZI.baslik}`;
            c.fillStyle = '#fff';
            c.textAlign = 'center';
            c.textBaseline = 'top';
            c.fillText(
                sayiYaz(gp * yumusakIc(ilerleme(t, 9.2, 10.2)), 1),
                ORTA_X,
                y + 250,
            );
            const yr = 34;
            yildizlar(
                c,
                ORTA_X - 4.6 * yr,
                y + 490,
                yr,
                gp,
                ilerleme(t, 9.4, 10.4),
            );
            c.font = `600 38px ${YAZI.metin}`;
            c.fillStyle = 'rgba(255,255,255,.8)';
            c.fillText(
                `Google’da ${sayiYaz(sayi(v.yorumSayisi))} yorum`,
                ORTA_X,
                y + 560,
            );
            // düğme
            c.font = `700 44px ${YAZI.metin}`;
            const dugme = metin(v.dugme);
            const g = Math.min(ALAN_GENISLIK, c.measureText(dugme).width + 110);
            yuvarlak(c, ORTA_X - g / 2, y + 690, g, 110, 55);
            c.fillStyle = tema.vurgu;
            c.fill();
            c.fillStyle = '#fff';
            c.textBaseline = 'middle';
            c.fillText(dugme, ORTA_X, y + 747);
            c.font = `700 52px ${YAZI.baslik}`;
            c.fillText(metin(v.cagri), ORTA_X, y + 638);
            c.restore();
        }
        imza(
            c,
            {
                ...tema,
                imza: metin(v.adres)
                    ? `${metin(v.isletme)} · ${metin(v.adres)}`
                    : metin(v.isletme),
            },
            1,
        );
    },
};

const duyuru: Sablon = {
    id: 'duyuru',
    ad: 'Duyuru / kampanya',
    aciklama: 'Yeni ürün, kampanya, açılış ya da tatil saati duyurusu.',
    kitle: 'isletme',
    alanlar: [
        { ad: 'isletme', etiket: 'İşletme adı', tur: 'metin' },
        { ad: 'ust', etiket: 'Üst etiket', tur: 'metin' },
        { ad: 'baslik', etiket: 'Büyük başlık', tur: 'metin' },
        { ad: 'detay', etiket: 'Detay', tur: 'uzun' },
        {
            ad: 'maddeler',
            etiket: 'Maddeler (her satıra bir, isteğe bağlı)',
            tur: 'liste',
        },
        { ad: 'adres', etiket: 'Alt satır (adres, saat)', tur: 'metin' },
    ],
    ornek: {
        isletme: 'Erenbağ Optik',
        ust: 'Bu hafta',
        baslik: 'Güneş gözlüklerinde sezon sonu.',
        detay: 'Seçili modellerde ücretsiz göz ölçümüyle birlikte.',
        maddeler: [
            'UV400 koruma',
            'Ücretsiz ayar ve temizlik',
            'Taksit seçenekleri',
        ],
        adres: 'Sandıklı · 09:00–19:00',
    },
    sure: (v) => 7 + liste(v.maddeler).slice(0, 4).length * 1.1,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        const maddeler = liste(v.maddeler).slice(0, 4);
        seriEtiketi(c, metin(v.ust), ilerleme(t, 0, 0.5));
        const h = kelimeKelime(
            c,
            metin(v.baslik),
            t,
            0.2,
            ALAN.ust + 100,
            96,
            '#fff',
        );
        c.save();
        c.globalAlpha = yumusak(ilerleme(t, 1.6, 2.2));
        const dh = yaziYaz(c, metin(v.detay), ALAN.sol, ALAN.ust + 140 + h, {
            boyut: 42,
            agirlik: 500,
            aile: YAZI.metin,
            renk: 'rgba(255,255,255,.82)',
            satirAraligi: 1.3,
            enFazlaSatir: 3,
        });
        c.restore();
        maddeler.forEach((m, i) => {
            const p = ilerleme(t, 2.6 + i * 0.9, 3.1 + i * 0.9);
            if (p <= 0) {
                return;
            }
            const y = ALAN.ust + 180 + h + dh + i * 100;
            c.save();
            c.globalAlpha = yumusak(p);
            c.translate(40 * (1 - yumusak(p)), 0);
            c.fillStyle = tema.vurgu;
            c.beginPath();
            c.arc(ALAN.sol + 30, y + 34, 30, 0, Math.PI * 2);
            c.fill();
            c.strokeStyle = '#fff';
            c.lineWidth = 7;
            c.lineCap = 'round';
            c.lineJoin = 'round';
            c.beginPath();
            c.moveTo(ALAN.sol + 17, y + 35);
            c.lineTo(ALAN.sol + 27, y + 45);
            c.lineTo(ALAN.sol + 44, y + 24);
            c.stroke();
            yaziYaz(c, m, ALAN.sol + 90, y + 8, {
                boyut: 46,
                agirlik: 600,
                aile: YAZI.metin,
                genislik: ALAN_GENISLIK - 90,
                enFazlaSatir: 1,
            });
            c.restore();
        });
        // işletme adı + adres: maddelerin hemen altında vurgulu bant (imza yerine geçer)
        const bp = ilerleme(
            t,
            3 + maddeler.length * 0.9,
            3.6 + maddeler.length * 0.9,
        );
        if (bp > 0) {
            c.save();
            c.globalAlpha = yumusak(bp);
            const y = Math.min(
                ALAN.alt - 150,
                ALAN.ust + 230 + h + dh + maddeler.length * 100,
            );
            yuvarlak(c, ALAN.sol, y, ALAN_GENISLIK * yumusak(bp), 150, 30);
            c.fillStyle = tema.vurgu;
            c.fill();
            c.fillStyle = '#fff';
            c.font = `700 52px ${YAZI.baslik}`;
            c.textAlign = 'left';
            c.textBaseline = 'alphabetic';
            c.fillText(
                metin(v.isletme),
                ALAN.sol + 40,
                y + (metin(v.adres) ? 70 : 92),
            );
            if (metin(v.adres)) {
                c.font = `600 32px ${YAZI.metin}`;
                c.fillStyle = 'rgba(255,255,255,.85)';
                c.fillText(metin(v.adres), ALAN.sol + 40, y + 120);
            }
            c.restore();
        }
    },
};

const rakamlarla: Sablon = {
    id: 'rakamlarla',
    ad: 'Rakamlarla biz',
    aciklama: 'Google puanı, yorum sayısı ve görüntülenme sayaçları.',
    kitle: 'isletme',
    alanlar: [
        { ad: 'isletme', etiket: 'İşletme adı', tur: 'metin' },
        { ad: 'ust', etiket: 'Üst yazı', tur: 'metin' },
        { ad: 'genelPuan', etiket: 'Google puanı', tur: 'sayi' },
        { ad: 'yorumSayisi', etiket: 'Yorum sayısı', tur: 'sayi' },
        { ad: 'goruntulenme', etiket: 'Aylık görüntülenme', tur: 'sayi' },
        { ad: 'cagri', etiket: 'Kapanış cümlesi', tur: 'metin' },
        { ad: 'adres', etiket: 'Alt satır', tur: 'metin' },
    ],
    ornek: {
        isletme: 'Erenbağ Eczanesi',
        ust: 'Sizin sayenizde',
        genelPuan: 4.8,
        yorumSayisi: 126,
        goruntulenme: 1263,
        cagri: 'Güveniniz için teşekkürler.',
        adres: 'Sandıklı · Afyonkarahisar',
    },
    sure: () => 11,
    ciz(c, t, v, tema) {
        arkaPlan(c, t, tema);
        seriEtiketi(c, metin(v.ust), ilerleme(t, 0, 0.5));
        const h = kelimeKelime(c, metin(v.isletme), t, 0.2, ALAN.ust + 100, 92);
        const satirlar: Array<[string, number, number, string]> = [
            ['Google puanı', sayi(v.genelPuan), 1, '★'],
            ['Yorum', sayi(v.yorumSayisi), 0, ''],
            ['Aylık görüntülenme', sayi(v.goruntulenme), 0, ''],
        ];
        satirlar.forEach(([ad, deger, ondalik, ek], i) => {
            const bas = 1.4 + i * 1.6;
            const p = ilerleme(t, bas, bas + 0.5);
            if (p <= 0) {
                return;
            }
            const y = ALAN.ust + 140 + h + i * 188;
            c.save();
            c.globalAlpha = yumusak(p);
            c.translate(0, 40 * (1 - yumusak(p)));
            yuvarlak(c, ALAN.sol, y, ALAN_GENISLIK, 165, 32);
            c.fillStyle = 'rgba(255,255,255,.07)';
            c.fill();
            c.fillStyle = tema.vurgu;
            yuvarlak(c, ALAN.sol, y, 14, 165, 7);
            c.fill();
            c.font = `600 34px ${YAZI.metin}`;
            c.fillStyle = 'rgba(255,255,255,.75)';
            c.textAlign = 'left';
            c.textBaseline = 'alphabetic';
            c.fillText(ad, ALAN.sol + 50, y + 70);
            c.font = `700 100px ${YAZI.baslik}`;
            c.fillStyle = '#fff';
            c.textAlign = 'right';
            c.fillText(
                sayiYaz(
                    say(deger, ilerleme(t, bas + 0.2, bas + 1.6)),
                    ondalik,
                ) + (ek ? ' ' : ''),
                ALAN.sag - (ek ? 90 : 40),
                y + 135,
            );
            if (ek) {
                yildizCiz(
                    c,
                    ALAN.sag - 70,
                    y + 100,
                    34,
                    1,
                    BAGBOT_RENKLERI.yildiz,
                );
            }
            c.restore();
        });
        c.save();
        c.globalAlpha = yumusak(ilerleme(t, 7.2, 7.8));
        yaziYaz(
            c,
            metin(v.cagri),
            ALAN.sol,
            ALAN.ust + 140 + h + 3 * 188 + 20,
            { boyut: 54, enFazlaSatir: 1 },
        );
        c.restore();
        imza(
            c,
            {
                ...tema,
                imza: metin(v.adres)
                    ? `${metin(v.isletme)} · ${metin(v.adres)}`
                    : metin(v.isletme),
            },
            yumusak(ilerleme(t, 0.4, 1)),
        );
    },
};

export const SABLONLAR: Sablon[] = [
    yorumAlarmi,
    onceSonra,
    ucIpucu,
    buyukRakam,
    musteriYorumu,
    duyuru,
    rakamlarla,
];

export const sablonBul = (id: string): Sablon =>
    SABLONLAR.find((s) => s.id === id) ?? SABLONLAR[0];

/** Tek kare çizer (t saniye) */
export function kareCiz(
    c: CanvasRenderingContext2D,
    sablon: Sablon,
    veri: Veri,
    t: number,
    tema: Tema = VARSAYILAN_TEMA,
) {
    c.save();
    c.clearRect(0, 0, GENISLIK, YUKSEKLIK);
    sablon.ciz(c, t, veri, tema);
    if (tema.filigran) {
        filigranCiz(c);
    }
    c.restore();
}

/** Önizlemede güvenli alanı gösteren yarı saydam çerçeve */
export function guvenliAlanCiz(c: CanvasRenderingContext2D) {
    c.save();
    c.fillStyle = 'rgba(255, 119, 89, .16)';
    c.fillRect(0, 0, GENISLIK, ALAN.ust);
    c.fillRect(0, ALAN.alt, GENISLIK, YUKSEKLIK - ALAN.alt);
    c.fillRect(0, ALAN.ust, ALAN.sol, ALAN.alt - ALAN.ust);
    c.fillRect(ALAN.sag, ALAN.ust, GENISLIK - ALAN.sag, ALAN.alt - ALAN.ust);
    c.setLineDash([16, 12]);
    c.strokeStyle = 'rgba(255, 119, 89, .9)';
    c.lineWidth = 3;
    c.strokeRect(ALAN.sol, ALAN.ust, ALAN_GENISLIK, ALAN.alt - ALAN.ust);
    c.font = `600 30px ${YAZI.metin}`;
    c.fillStyle = 'rgba(255,255,255,.85)';
    c.textAlign = 'center';
    c.fillText('Uygulama arayüzü (yazı koyma)', ORTA_X, ALAN.alt + 120);
    c.restore();
}

/* ------------------------------------------------------------------ */
/* Kendi videon: kapak + altyazı + son kart                             */
/* ------------------------------------------------------------------ */

export interface Altyazi {
    bas: number;
    bit: number;
    metin: string;
}

export interface KaplamaAyari {
    kapakBaslik: string;
    kapakAlt: string;
    kapakSure: number;
    altyazilar: Altyazi[];
    altyaziBuyuk: boolean;
    sonKartBaslik: string;
    sonKartDugme: string;
    sonKartAdres: string;
    sonKartSure: number;
}

export const VARSAYILAN_KAPLAMA: KaplamaAyari = {
    kapakBaslik: 'Sandıklı’dan bir işletme',
    kapakAlt: 'Erenbağ Eczanesi',
    kapakSure: 2.5,
    altyazilar: [],
    altyaziBuyuk: true,
    sonKartBaslik: 'Profilini ücretsiz analiz edelim.',
    sonKartDugme: 'Ücretsiz analiz iste',
    sonKartAdres: 'erenbag-marketing.com',
    sonKartSure: 3,
};

/** Videoyu 9:16 karenin tamamını dolduracak şekilde (kırparak) çizer */
export function videoKareCiz(
    c: CanvasRenderingContext2D,
    kaynak: CanvasImageSource,
    kg: number,
    ky: number,
    karart = 0,
) {
    const olcek = Math.max(GENISLIK / kg, YUKSEKLIK / ky);
    const g = kg * olcek;
    const y = ky * olcek;
    c.fillStyle = '#000';
    c.fillRect(0, 0, GENISLIK, YUKSEKLIK);
    c.drawImage(kaynak, (GENISLIK - g) / 2, (YUKSEKLIK - y) / 2, g, y);
    if (karart > 0) {
        c.fillStyle = `rgba(22,20,46,${karart})`;
        c.fillRect(0, 0, GENISLIK, YUKSEKLIK);
    }
}

/** Videonun üstüne kapak, altyazı ve imza; video bittikten sonra son kart (t > videoSure) */
export function kaplamaCiz(
    c: CanvasRenderingContext2D,
    t: number,
    videoSure: number,
    a: KaplamaAyari,
    tema: Tema,
) {
    // kapak: üstte koyu degrade + büyük başlık
    const kp = 1 - ilerleme(t, a.kapakSure - 0.4, a.kapakSure);
    if (kp > 0 && a.kapakBaslik) {
        c.save();
        c.globalAlpha = kp;
        const g = c.createLinearGradient(0, 0, 0, YUKSEKLIK * 0.7);
        g.addColorStop(0, 'rgba(22,20,46,.92)');
        g.addColorStop(1, 'rgba(22,20,46,0)');
        c.fillStyle = g;
        c.fillRect(0, 0, GENISLIK, YUKSEKLIK * 0.7);
        seriEtiketi(c, a.kapakAlt, ilerleme(t, 0, 0.4));
        kelimeKelime(c, a.kapakBaslik, t, 0.05, ALAN.ust + 110, 100);
        c.restore();
    }

    // altyazı: güvenli alanın alt kenarında, koyu kutuda
    const satir = a.altyazilar.find((s) => t >= s.bas && t < s.bit);
    if (satir && t < videoSure) {
        const boyut = a.altyaziBuyuk ? 58 : 46;
        c.save();
        c.font = `800 ${boyut}px ${YAZI.metin}`;
        const satirlar = satirlaraBol(c, satir.metin, ALAN_GENISLIK - 60).slice(
            0,
            2,
        );
        const yuk = satirlar.length * boyut * 1.25 + 40;
        const y = ALAN.alt - 120 - yuk;
        const giris = yayli(ilerleme(t, satir.bas, satir.bas + 0.25));
        c.translate(ORTA_X, y + yuk / 2);
        c.scale(0.9 + 0.1 * giris, 0.9 + 0.1 * giris);
        const gen =
            Math.max(...satirlar.map((s) => c.measureText(s).width)) + 60;
        yuvarlak(c, -gen / 2, -yuk / 2, gen, yuk, 24);
        c.fillStyle = 'rgba(22,20,46,.82)';
        c.fill();
        c.fillStyle = '#fff';
        c.textAlign = 'center';
        c.textBaseline = 'middle';
        satirlar.forEach((s, i) =>
            c.fillText(s, 0, -yuk / 2 + 20 + boyut * 0.62 + i * boyut * 1.25),
        );
        c.restore();
    }

    if (t < videoSure) {
        imza(c, tema, 0.9);
    } else {
        // son kart: donmuş son karenin üstüne koyu katman
        const sp = ilerleme(t, videoSure, videoSure + 0.4);
        c.save();
        c.globalAlpha = sp;
        arkaPlan(c, t, tema);
        c.restore();
        cagriKarti(
            c,
            t,
            videoSure + 0.1,
            {
                baslik: a.sonKartBaslik,
                dugme: a.sonKartDugme,
                adres: a.sonKartAdres,
            },
            tema,
        );
        imza(c, tema, sp);
    }
}

/**
 * Altyazı metnini çözer. İki biçim kabul edilir:
 * - SRT (1\n00:00:01,000 --> 00:00:03,500\nMetin)
 * - Basit satırlar: "0:01-0:03.5 Metin" ya da "1.2-3.5 Metin"
 */
export function altyaziCoz(yazi: string): Altyazi[] {
    const zaman = (s: string): number => {
        const p = s.trim().replace(',', '.').split(':').map(Number);

        return p.reduce((top, x) => top * 60 + x, 0);
    };
    const sonuc: Altyazi[] = [];
    if (/-->/.test(yazi)) {
        for (const blok of yazi.replace(/\r/g, '').split(/\n\s*\n/)) {
            const m = blok.match(/([\d:.,]+)\s*-->\s*([\d:.,]+)\s*\n([\s\S]+)/);
            if (m) {
                sonuc.push({
                    bas: zaman(m[1]),
                    bit: zaman(m[2]),
                    metin: m[3]
                        .replace(/<[^>]+>/g, '')
                        .replace(/\n/g, ' ')
                        .trim(),
                });
            }
        }
    } else {
        for (const satir of yazi.split('\n')) {
            const m = satir.match(/^\s*([\d:.,]+)\s*[-–]\s*([\d:.,]+)\s+(.+)$/);
            if (m) {
                sonuc.push({
                    bas: zaman(m[1]),
                    bit: zaman(m[2]),
                    metin: m[3].trim(),
                });
            }
        }
    }

    return sonuc
        .filter((s) => s.bit > s.bas && s.metin)
        .sort((a, b) => a.bas - b.bas);
}

/** Düz metni video süresine yayarak 3–5 kelimelik altyazılara böler (konuşma hızına yakın) */
export function altyaziOtomatik(
    yazi: string,
    bas: number,
    bit: number,
): Altyazi[] {
    const kelimeler = yazi.split(/\s+/).filter(Boolean);
    if (!kelimeler.length || bit <= bas) {
        return [];
    }
    const parcalar: string[] = [];
    let parca: string[] = [];
    for (const k of kelimeler) {
        parca.push(k);
        if (parca.length >= 5 || (parca.length >= 3 && /[.,!?;:]$/.test(k))) {
            parcalar.push(parca.join(' '));
            parca = [];
        }
    }
    if (parca.length) {
        parcalar.push(parca.join(' '));
    }
    const toplam = parcalar.reduce((s, p) => s + p.length, 0);
    let an = bas;

    return parcalar.map((p) => {
        const sure = ((bit - bas) * p.length) / toplam;
        const s = { bas: an, bit: an + sure, metin: p };
        an += sure;

        return s;
    });
}

export function altyaziSrt(liste: Altyazi[]): string {
    const z = (s: number) => {
        const ms = Math.round(s * 1000);
        const h = Math.floor(ms / 3600000);
        const m = Math.floor((ms % 3600000) / 60000);
        const sn = Math.floor((ms % 60000) / 1000);

        return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(sn).padStart(2, '0')},${String(ms % 1000).padStart(3, '0')}`;
    };

    return liste
        .map((s, i) => `${i + 1}\n${z(s.bas)} --> ${z(s.bit)}\n${s.metin}\n`)
        .join('\n');
}
