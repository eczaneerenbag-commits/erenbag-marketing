/**
 * Shorts motorunun çıktısını dosyaya çevirir.
 *
 * - Şablon videoları: tarayıcı WebCodecs destekliyorsa kareler tek tek H.264'e kodlanır ve
 *   MP4'e yazılır (gerçek süreden hızlı, kare kaybı yok). Desteklemiyorsa MediaRecorder ile
 *   gerçek zamanlı kaydedilir (WebM ya da tarayıcının verdiği MP4).
 * - Kendi videon (kapak + altyazı): ses de gerektiği için her zaman MediaRecorder ile, video
 *   oynatılırken kaydedilir.
 *
 * Dosyalar yalnızca kullanıcının tarayıcısında üretilir; sunucuya video gönderilmez.
 */
import { ArrayBufferTarget, Muxer } from 'mp4-muxer';
import {
    FPS,
    GENISLIK,
    kaplamaCiz,
    kareCiz,
    VARSAYILAN_TEMA,
    videoKareCiz,
    YUKSEKLIK,
} from './motor';
import type { KaplamaAyari, Sablon, Tema, Veri } from './motor';

export interface Cikti {
    blob: Blob;
    uzanti: 'mp4' | 'webm';
    yontem: 'webcodecs' | 'mediarecorder';
}

export type IlerlemeBildir = (oran: number) => void;

/** Space Grotesk ve Inter yüklenmeden çizilen ilk kareler yedek yazı tipiyle çıkar; önce bunu bekle. */
export async function yaziTipleriniYukle(): Promise<void> {
    if (typeof document === 'undefined' || !document.fonts) {
        return;
    }
    await Promise.all(
        [
            '700 80px "Space Grotesk"',
            '500 40px "Inter Variable"',
            '600 40px "Inter Variable"',
            '700 40px "Inter Variable"',
            '800 40px "Inter Variable"',
        ].map((f) =>
            document.fonts.load(f, 'ĞğŞşİıÖöÜüÇç★').catch(() => undefined),
        ),
    );
}

function tuvalOlustur(): {
    tuval: HTMLCanvasElement;
    c: CanvasRenderingContext2D;
} {
    const tuval = document.createElement('canvas');
    tuval.width = GENISLIK;
    tuval.height = YUKSEKLIK;
    const c = tuval.getContext('2d', { alpha: false });
    if (!c) {
        throw new Error('Tarayıcı tuval (canvas) desteklemiyor.');
    }

    return { tuval, c };
}

const H264 = 'avc1.640028'; // High profile, seviye 4.0: 1080×1920 @30 için yeterli

export async function webCodecsVarMi(): Promise<boolean> {
    if (
        typeof VideoEncoder === 'undefined' ||
        typeof VideoFrame === 'undefined'
    ) {
        return false;
    }
    try {
        const d = await VideoEncoder.isConfigSupported({
            codec: H264,
            width: GENISLIK,
            height: YUKSEKLIK,
            bitrate: 8_000_000,
            framerate: FPS,
        });

        return d.supported === true;
    } catch {
        return false;
    }
}

/** MediaRecorder'ın bu tarayıcıda desteklediği en iyi biçim */
export function kayitBicimi(
    sesli: boolean,
): { mime: string; uzanti: 'mp4' | 'webm' } | null {
    if (typeof MediaRecorder === 'undefined') {
        return null;
    }
    const adaylar = sesli
        ? [
              'video/mp4;codecs=avc1.42E01E,mp4a.40.2',
              'video/mp4',
              'video/webm;codecs=vp9,opus',
              'video/webm;codecs=vp8,opus',
              'video/webm',
          ]
        : [
              'video/mp4;codecs=avc1.42E01E',
              'video/mp4',
              'video/webm;codecs=vp9',
              'video/webm',
          ];
    const mime = adaylar.find((m) => MediaRecorder.isTypeSupported(m));

    return mime
        ? { mime, uzanti: mime.startsWith('video/mp4') ? 'mp4' : 'webm' }
        : null;
}

/** Şablondan video üretir. `iptal` sinyali verilirse yarıda keser. */
export async function sablonVideosu(
    sablon: Sablon,
    veri: Veri,
    tema: Tema = VARSAYILAN_TEMA,
    ilerleme?: IlerlemeBildir,
    iptal?: AbortSignal,
): Promise<Cikti> {
    await yaziTipleriniYukle();
    const sure = sablon.sure(veri);
    const kareSayisi = Math.round(sure * FPS);
    const { tuval, c } = tuvalOlustur();

    if (await webCodecsVarMi()) {
        const muxer = new Muxer({
            target: new ArrayBufferTarget(),
            video: {
                codec: 'avc',
                width: GENISLIK,
                height: YUKSEKLIK,
                frameRate: FPS,
            },
            fastStart: 'in-memory',
        });
        let hata: unknown = null;
        const kodlayici = new VideoEncoder({
            output: (parca, meta) => muxer.addVideoChunk(parca, meta),
            error: (e) => {
                hata = e;
            },
        });
        kodlayici.configure({
            codec: H264,
            width: GENISLIK,
            height: YUKSEKLIK,
            bitrate: 8_000_000,
            framerate: FPS,
            avc: { format: 'avc' },
        });
        for (let i = 0; i < kareSayisi; i++) {
            if (iptal?.aborted) {
                kodlayici.close();
                throw new DOMException('İptal edildi', 'AbortError');
            }
            if (hata) {
                throw hata;
            }
            kareCiz(c, sablon, veri, i / FPS, tema);
            const kare = new VideoFrame(tuval, {
                timestamp: Math.round((i * 1_000_000) / FPS),
                duration: Math.round(1_000_000 / FPS),
            });
            kodlayici.encode(kare, { keyFrame: i % (FPS * 2) === 0 });
            kare.close();
            while (kodlayici.encodeQueueSize > 8) {
                await new Promise((r) => setTimeout(r, 4));
            }
            if (i % 6 === 0) {
                ilerleme?.(i / kareSayisi);
                await new Promise((r) => setTimeout(r, 0));
            }
        }
        await kodlayici.flush();
        kodlayici.close();
        muxer.finalize();
        ilerleme?.(1);

        return {
            blob: new Blob([muxer.target.buffer], { type: 'video/mp4' }),
            uzanti: 'mp4',
            yontem: 'webcodecs',
        };
    }

    // Yedek yol: gerçek zamanlı kayıt
    const bicim = kayitBicimi(false);
    if (!bicim) {
        throw new Error(
            'Bu tarayıcı video kaydını desteklemiyor. Güncel Chrome, Edge ya da Safari ile dene.',
        );
    }
    const akis = tuval.captureStream(FPS);
    const kaydedici = new MediaRecorder(akis, {
        mimeType: bicim.mime,
        videoBitsPerSecond: 8_000_000,
    });
    const parcalar: Blob[] = [];
    kaydedici.ondataavailable = (e) => e.data.size && parcalar.push(e.data);
    const bitti = new Promise<void>((r) => (kaydedici.onstop = () => r()));
    kareCiz(c, sablon, veri, 0, tema);
    kaydedici.start(250);
    const bas = performance.now();
    await new Promise<void>((tamam, ret) => {
        const adim = () => {
            if (iptal?.aborted) {
                kaydedici.stop();
                ret(new DOMException('İptal edildi', 'AbortError'));

                return;
            }
            const t = (performance.now() - bas) / 1000;
            kareCiz(c, sablon, veri, Math.min(t, sure), tema);
            ilerleme?.(Math.min(1, t / sure));
            if (t >= sure) {
                tamam();

                return;
            }
            requestAnimationFrame(adim);
        };
        requestAnimationFrame(adim);
    });
    kaydedici.stop();
    await bitti;
    akis.getTracks().forEach((tr) => tr.stop());

    return {
        blob: new Blob(parcalar, { type: bicim.mime.split(';')[0] }),
        uzanti: bicim.uzanti,
        yontem: 'mediarecorder',
    };
}

/** Tek kareyi PNG kapak görseli olarak verir (Reels/Shorts kapağı için) */
export async function kapakGorseli(
    sablon: Sablon,
    veri: Veri,
    tema: Tema,
    t: number,
): Promise<Blob> {
    await yaziTipleriniYukle();
    const { tuval, c } = tuvalOlustur();
    kareCiz(c, sablon, veri, t, tema);

    return new Promise((r, ret) =>
        tuval.toBlob(
            (b) => (b ? r(b) : ret(new Error('Görsel üretilemedi'))),
            'image/png',
        ),
    );
}

const sesBaglantilari = new WeakMap<
    HTMLVideoElement,
    { baglam: AudioContext; kaynak: MediaElementAudioSourceNode }
>();

/**
 * Kullanıcının kendi videosuna kapak, altyazı ve son kart ekleyerek kaydeder.
 * Video baştan sona oynatılır (ses dahil), ardından son kart `sonKartSure` saniye eklenir.
 */
export async function kaplamaliVideo(
    video: HTMLVideoElement,
    ayar: KaplamaAyari,
    tema: Tema,
    ilerleme?: IlerlemeBildir,
    iptal?: AbortSignal,
): Promise<Cikti> {
    await yaziTipleriniYukle();
    const bicim = kayitBicimi(true);
    if (!bicim) {
        throw new Error(
            'Bu tarayıcı video kaydını desteklemiyor. Güncel Chrome, Edge ya da Safari ile dene.',
        );
    }
    const { tuval, c } = tuvalOlustur();
    const videoSure = video.duration;
    const toplam = videoSure + ayar.sonKartSure;

    // Bir video öğesine ses kaynağı yalnızca bir kez bağlanabilir; sonraki kayıtlar aynısını kullanır
    let ses = sesBaglantilari.get(video);
    if (!ses) {
        const baglam = new AudioContext();
        ses = { baglam, kaynak: baglam.createMediaElementSource(video) };
        sesBaglantilari.set(video, ses);
    }
    const sesBaglami = ses.baglam;
    const kaynak = ses.kaynak;
    const hedef = sesBaglami.createMediaStreamDestination();
    kaynak.connect(hedef);
    const akis = new MediaStream([
        ...tuval.captureStream(FPS).getVideoTracks(),
        ...hedef.stream.getAudioTracks(),
    ]);
    const kaydedici = new MediaRecorder(akis, {
        mimeType: bicim.mime,
        videoBitsPerSecond: 8_000_000,
        audioBitsPerSecond: 160_000,
    });
    const parcalar: Blob[] = [];
    kaydedici.ondataavailable = (e) => e.data.size && parcalar.push(e.data);
    const bitti = new Promise<void>((r) => (kaydedici.onstop = () => r()));

    video.pause();
    video.muted = false;
    if (video.currentTime !== 0) {
        // Başa sarınca hazır olma durumu düşer; 'loadeddata' bir daha gelmez, 'seeked' beklenir
        const sarildi = new Promise((r) =>
            video.addEventListener('seeked', () => r(null), { once: true }),
        );
        video.currentTime = 0;
        await sarildi;
    }
    if (video.readyState < 2) {
        await new Promise((r) =>
            video.addEventListener('canplay', () => r(null), { once: true }),
        );
    }
    // Ses aygıtı olmayan ortamlarda resume() hiç dönmeyebilir; en fazla 1 sn bekle
    await Promise.race([
        sesBaglami.resume(),
        new Promise((r) => setTimeout(r, 1000)),
    ]);

    const ciz = (t: number) => {
        videoKareCiz(
            c,
            video,
            video.videoWidth,
            video.videoHeight,
            t < ayar.kapakSure ? 0.15 : 0,
        );
        kaplamaCiz(c, t, videoSure, ayar, tema);
    };
    ciz(0);
    kaydedici.start(250);
    await video.play();

    await new Promise<void>((tamam, ret) => {
        let sonBas = 0;
        const adim = () => {
            if (iptal?.aborted) {
                video.pause();
                kaydedici.stop();
                ret(new DOMException('İptal edildi', 'AbortError'));

                return;
            }
            let t: number;
            if (!video.ended) {
                t = video.currentTime;
                sonBas = performance.now();
            } else {
                t = videoSure + (performance.now() - sonBas) / 1000;
            }
            ciz(Math.min(t, toplam));
            ilerleme?.(Math.min(1, t / toplam));
            if (t >= toplam) {
                tamam();

                return;
            }
            requestAnimationFrame(adim);
        };
        requestAnimationFrame(adim);
    });
    kaydedici.stop();
    await bitti;
    akis.getTracks().forEach((tr) => tr.stop());
    kaynak.disconnect(hedef);

    return {
        blob: new Blob(parcalar, { type: bicim.mime.split(';')[0] }),
        uzanti: bicim.uzanti,
        yontem: 'mediarecorder',
    };
}

/** Dosya adı: işletme-şablon-tarih.mp4 (Türkçe harfler sadeleşir) */
export function dosyaAdi(parcalar: string[], uzanti: string): string {
    const harf: Record<string, string> = {
        ç: 'c',
        ğ: 'g',
        ı: 'i',
        ö: 'o',
        ş: 's',
        ü: 'u',
        Ç: 'c',
        Ğ: 'g',
        İ: 'i',
        Ö: 'o',
        Ş: 's',
        Ü: 'u',
    };
    const sade = parcalar
        .filter(Boolean)
        .join('-')
        .replace(/[çğıöşüÇĞİÖŞÜ]/g, (h) => harf[h] ?? h)
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');

    return `${sade || 'video'}.${uzanti}`;
}

/** Dosyayı kendi yöntemiyle kaydeden ortamlar (ör. claude.ai sayfası) için yerine geçen kaydedici */
type Kaydedici = (blob: Blob, ad: string) => Promise<void>;
let ozelKaydedici: Kaydedici | null = null;

export function kaydediciAyarla(k: Kaydedici | null) {
    ozelKaydedici = k;
}

export async function indir(blob: Blob, ad: string): Promise<void> {
    if (ozelKaydedici) {
        return ozelKaydedici(blob, ad);
    }
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = ad;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 60_000);
}
