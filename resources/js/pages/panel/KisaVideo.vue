<script setup lang="ts">
import {
    Clapperboard,
    Download,
    Image as ImageIcon,
    Pause,
    Play,
    X,
} from '@lucide/vue';
import {
    computed,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import SayfaUst from '@/components/panel/SayfaUst.vue';
import {
    dosyaAdi,
    indir,
    kapakGorseli,
    sablonVideosu,
    yaziTipleriniYukle,
} from '@/lib/shorts/disari';
import {
    BAGBOT_RENKLERI,
    guvenliAlanCiz,
    kareCiz,
    kisaAd,
    SABLONLAR,
} from '@/lib/shorts/motor';
import type { Sablon, Tema, Veri } from '@/lib/shorts/motor';

type Yorum = {
    id: number;
    yazar: string;
    puan: number;
    metin: string;
    tarih: string;
};

const props = defineProps<{
    veri: {
        isletme: string;
        adres: string;
        genelPuan: number;
        yorumSayisi: number;
        goruntulenme: number;
    };
    yorumlar: Yorum[];
}>();

const sablonlar = SABLONLAR.filter((s) => s.kitle === 'isletme');
const secili = ref<string>(props.yorumlar.length ? 'musteri-yorumu' : 'duyuru');
const sablon = computed<Sablon>(
    () => sablonlar.find((s) => s.id === secili.value) ?? sablonlar[0],
);

/** Her şablonun başlangıç metni: işletmenin kendi verisiyle */
function baslangic(s: Sablon): Veri {
    const ortak = { isletme: props.veri.isletme, adres: props.veri.adres };
    const ilkYorum = props.yorumlar[0];

    if (s.id === 'musteri-yorumu') {
        return {
            ...s.ornek,
            ...ortak,
            yazar: ilkYorum ? kisaAd(ilkYorum.yazar) : s.ornek.yazar,
            puan: ilkYorum?.puan ?? 5,
            yorum: ilkYorum?.metin ?? s.ornek.yorum,
            genelPuan: props.veri.genelPuan || s.ornek.genelPuan,
            yorumSayisi: props.veri.yorumSayisi || s.ornek.yorumSayisi,
            cagri: 'Teşekkürler!',
        };
    }
    if (s.id === 'rakamlarla') {
        return {
            ...s.ornek,
            ...ortak,
            genelPuan: props.veri.genelPuan || s.ornek.genelPuan,
            yorumSayisi: props.veri.yorumSayisi || s.ornek.yorumSayisi,
            goruntulenme: props.veri.goruntulenme || s.ornek.goruntulenme,
        };
    }

    return { ...s.ornek, ...ortak };
}

const veriler = reactive<Record<string, Veri>>(
    Object.fromEntries(sablonlar.map((s) => [s.id, baslangic(s)])),
);
const veri = computed(() => veriler[secili.value]);
const tema = reactive<Tema>({
    vurgu: BAGBOT_RENKLERI.menekse,
    imza: props.veri.isletme,
    filigran: true,
    logo: null,
});
const guvenliAlan = ref(false);

function yorumSec(y: Yorum) {
    const v = veriler['musteri-yorumu'];
    v.yazar = kisaAd(y.yazar);
    v.puan = y.puan;
    v.yorum = y.metin;
    an.value = 1.6;
}

function alanDegeri(ad: string, tur: string): string {
    const d = veri.value[ad];

    return Array.isArray(d)
        ? d.join('\n')
        : String(d ?? (tur === 'puan' ? 5 : ''));
}

function alanYaz(ad: string, tur: string, deger: string) {
    veri.value[ad] =
        tur === 'liste'
            ? deger.split('\n')
            : tur === 'sayi' || tur === 'puan'
              ? parseFloat(deger.replace(',', '.')) || 0
              : deger;
}

/* ---------- Önizleme ---------- */
const tuval = ref<HTMLCanvasElement | null>(null);
const an = ref(0);
const oynuyor = ref(true);
let kare = 0;
let son = 0;

function ciz(simdi: number) {
    const c = tuval.value?.getContext('2d');
    if (c) {
        const sure = sablon.value.sure(veri.value);
        if (oynuyor.value && son) {
            an.value = (an.value + (simdi - son) / 1000) % sure;
        }
        kareCiz(c, sablon.value, veri.value, an.value, tema);
        if (guvenliAlan.value) {
            guvenliAlanCiz(c);
        }
    }
    son = simdi;
    kare = requestAnimationFrame(ciz);
}

onMounted(async () => {
    await yaziTipleriniYukle();
    kare = requestAnimationFrame(ciz);
});
onBeforeUnmount(() => {
    cancelAnimationFrame(kare);
    iptal?.abort();
});
watch(secili, () => (an.value = 0));

const sure = computed(() => sablon.value.sure(veri.value));

/* ---------- Logo ---------- */
function logoSec(e: Event) {
    const f = (e.target as HTMLInputElement).files?.[0];
    if (!f) {
        return;
    }
    const img = new Image();
    img.onload = () => (tema.logo = img);
    img.src = URL.createObjectURL(f);
}

/* ---------- Dışa aktarma ---------- */
const uretiliyor = ref(false);
const ilerleme = ref(0);
let iptal: AbortController | null = null;

async function videoIndir() {
    iptal = new AbortController();
    uretiliyor.value = true;
    ilerleme.value = 0;
    try {
        const c = await sablonVideosu(
            sablon.value,
            veri.value,
            tema,
            (o) => (ilerleme.value = o),
            iptal.signal,
        );
        await indir(
            c.blob,
            dosyaAdi([props.veri.isletme, sablon.value.ad], c.uzanti),
        );
        toast.success(
            `Video indirildi (${(c.blob.size / 1048576).toFixed(1)} MB). Instagram, TikTok ya da YouTube’a yükleyebilirsin.`,
        );
    } catch (e) {
        if (!(e instanceof DOMException && e.name === 'AbortError')) {
            toast.error(`Video hazırlanamadı: ${(e as Error).message}`);
        }
    } finally {
        uretiliyor.value = false;
    }
}

async function kapakIndir() {
    const b = await kapakGorseli(sablon.value, veri.value, tema, an.value);
    await indir(
        b,
        dosyaAdi([props.veri.isletme, sablon.value.ad, 'kapak'], 'png'),
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="Kısa video"
            aciklama="Google yorumların ve rakamlarından Instagram Reels, TikTok ve YouTube Shorts için dikey video hazırla."
        />

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
            <div class="flex min-w-0 flex-col gap-6">
                <section class="kart p-5">
                    <p class="ust-etiket">Şablon</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <button
                            v-for="s in sablonlar"
                            :key="s.id"
                            type="button"
                            class="rounded-[var(--radius)] border p-4 text-left transition hover:border-menekse"
                            :class="
                                s.id === secili
                                    ? 'border-menekse bg-menekse/8 ring-2 ring-menekse/30'
                                    : 'border-border'
                            "
                            @click="secili = s.id"
                        >
                            <span class="block font-semibold">{{ s.ad }}</span>
                            <span
                                class="mt-1 block text-sm text-muted-foreground"
                                >{{ s.aciklama }}</span
                            >
                        </button>
                    </div>
                </section>

                <section v-if="secili === 'musteri-yorumu'" class="kart p-5">
                    <p class="ust-etiket">Hangi yorum?</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Yorumu yazanın yalnızca adı ve soyadının baş harfi
                        görünür.
                    </p>
                    <div
                        v-if="yorumlar.length"
                        class="mt-3 grid max-h-80 gap-2 overflow-y-auto pr-1"
                    >
                        <button
                            v-for="y in yorumlar"
                            :key="y.id"
                            type="button"
                            class="rounded-[var(--radius)] border p-3 text-left text-sm transition hover:border-menekse"
                            :class="
                                veriler['musteri-yorumu'].yorum === y.metin
                                    ? 'border-menekse bg-menekse/8'
                                    : 'border-border'
                            "
                            @click="yorumSec(y)"
                        >
                            <span
                                class="flex items-center justify-between gap-2 font-semibold"
                            >
                                <span
                                    >{{ kisaAd(y.yazar) }} ·
                                    <span class="text-yildiz">{{
                                        '★'.repeat(y.puan)
                                    }}</span></span
                                >
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                    >{{ y.tarih }}</span
                                >
                            </span>
                            <span
                                class="mt-1 line-clamp-2 block text-muted-foreground"
                                >{{ y.metin }}</span
                            >
                        </button>
                    </div>
                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        Henüz metinli 4–5 yıldızlı yorum yok. Metni aşağıya
                        kendin yazabilirsin.
                    </p>
                </section>

                <section class="kart p-5">
                    <p class="ust-etiket">Metinler</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <label
                            v-for="a in sablon.alanlar"
                            :key="`${secili}-${a.ad}`"
                            class="flex flex-col gap-1.5"
                            :class="
                                a.tur === 'uzun' || a.tur === 'liste'
                                    ? 'sm:col-span-2'
                                    : ''
                            "
                        >
                            <span class="alan-etiket">{{ a.etiket }}</span>
                            <textarea
                                v-if="a.tur === 'uzun' || a.tur === 'liste'"
                                class="min-h-24 alan"
                                :value="alanDegeri(a.ad, a.tur)"
                                @input="
                                    alanYaz(
                                        a.ad,
                                        a.tur,
                                        ($event.target as HTMLTextAreaElement)
                                            .value,
                                    )
                                "
                            />
                            <select
                                v-else-if="a.tur === 'puan'"
                                class="alan"
                                :value="alanDegeri(a.ad, a.tur)"
                                @change="
                                    alanYaz(
                                        a.ad,
                                        a.tur,
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option v-for="p in 5" :key="p" :value="p">
                                    {{ p }} ★
                                </option>
                            </select>
                            <input
                                v-else
                                class="alan"
                                :type="a.tur === 'sayi' ? 'number' : 'text'"
                                step="any"
                                :value="alanDegeri(a.ad, a.tur)"
                                @input="
                                    alanYaz(
                                        a.ad,
                                        a.tur,
                                        ($event.target as HTMLInputElement)
                                            .value,
                                    )
                                "
                            />
                        </label>
                    </div>
                </section>

                <section class="grid gap-4 kart p-5 sm:grid-cols-[auto_1fr]">
                    <label class="flex flex-col gap-1.5">
                        <span class="alan-etiket">Renk</span>
                        <input
                            v-model="tema.vurgu"
                            type="color"
                            class="h-11 w-16 cursor-pointer rounded-lg border border-border bg-transparent p-1"
                        />
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="alan-etiket"
                            >Logo (isteğe bağlı, kare PNG)</span
                        >
                        <span class="flex items-center gap-2">
                            <input
                                type="file"
                                accept="image/*"
                                class="alan"
                                @change="logoSec"
                            />
                            <button
                                v-if="tema.logo"
                                type="button"
                                class="dugme-cizgi"
                                @click="tema.logo = null"
                            >
                                <X class="size-4" />
                            </button>
                        </span>
                    </label>
                    <label
                        class="flex items-center gap-2 text-sm sm:col-span-2"
                    >
                        <input
                            v-model="tema.filigran"
                            type="checkbox"
                            class="size-4 accent-menekse"
                        />
                        Köşede küçük “Bağbot ile hazırlandı” yazısı
                    </label>
                </section>
            </div>

            <aside
                class="flex flex-col items-center gap-4 lg:sticky lg:top-6 lg:self-start"
            >
                <div
                    class="aspect-[9/16] w-full max-w-[360px] overflow-hidden rounded-[28px] border border-border bg-gece shadow-2xl"
                >
                    <canvas
                        ref="tuval"
                        width="1080"
                        height="1920"
                        class="block size-full"
                        aria-label="Video önizlemesi"
                    />
                </div>
                <div class="flex w-full max-w-[360px] items-center gap-3">
                    <button
                        type="button"
                        class="dugme-cizgi"
                        :aria-label="oynuyor ? 'Durdur' : 'Oynat'"
                        @click="oynuyor = !oynuyor"
                    >
                        <Pause v-if="oynuyor" class="size-4" /><Play
                            v-else
                            class="size-4"
                        />
                    </button>
                    <input
                        v-model.number="an"
                        type="range"
                        min="0"
                        :max="sure"
                        step="0.01"
                        class="w-full accent-menekse"
                        aria-label="Zaman"
                        @input="oynuyor = false"
                    />
                    <span
                        class="w-24 shrink-0 text-right text-xs whitespace-nowrap text-muted-foreground tabular-nums"
                        >{{ an.toFixed(1) }} / {{ sure.toFixed(0) }} sn</span
                    >
                </div>
                <label
                    class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                    <input
                        v-model="guvenliAlan"
                        type="checkbox"
                        class="size-4 accent-menekse"
                    />
                    Uygulama arayüzünün kapladığı yerleri göster
                </label>
                <div class="flex w-full max-w-[360px] flex-col gap-2">
                    <button
                        type="button"
                        class="dugme-mercan justify-center"
                        :disabled="uretiliyor"
                        @click="videoIndir"
                    >
                        <Clapperboard class="size-4" />
                        {{
                            uretiliyor
                                ? `Hazırlanıyor… %${Math.round(ilerleme * 100)}`
                                : 'Videoyu indir (MP4)'
                        }}
                    </button>
                    <div v-if="uretiliyor" class="flex items-center gap-2">
                        <div
                            class="h-2 flex-1 overflow-hidden rounded-full bg-sis dark:bg-gece-2"
                        >
                            <div
                                class="h-full bg-mercan transition-[width]"
                                :style="{ width: `${ilerleme * 100}%` }"
                            />
                        </div>
                        <button
                            type="button"
                            class="text-sm text-muted-foreground underline"
                            @click="iptal?.abort()"
                        >
                            İptal
                        </button>
                    </div>
                    <button
                        type="button"
                        class="dugme-cizgi justify-center"
                        :disabled="uretiliyor"
                        @click="kapakIndir"
                    >
                        <ImageIcon class="size-4" /> Kapak görseli (PNG)
                    </button>
                </div>
                <p
                    class="max-w-[360px] text-xs leading-relaxed text-muted-foreground"
                >
                    <Download class="inline size-3.5" /> Video bu bilgisayarda
                    hazırlanır, bize gönderilmez. Müziği yüklerken Instagram,
                    TikTok ya da YouTube’un kendi müzik kütüphanesinden seç.
                </p>
            </aside>
        </div>
    </div>
</template>
