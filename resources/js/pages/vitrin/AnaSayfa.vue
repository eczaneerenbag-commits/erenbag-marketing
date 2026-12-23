<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    BellRing,
    Camera,
    Check,
    Clock,
    FileBarChart,
    MessageSquareText,
    PenLine,
    Search,
    ShieldCheck,
    Sparkles,
    Star,
    TrendingUp,
    X,
} from '@lucide/vue';
import { ref } from 'vue';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import Yildizlar from '@/components/vitrin/Yildizlar.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';
import { paketler, sektorler, sorular } from '@/lib/icerik';

const isletmeAdi = ref('');
function analizIste() {
    router.get(
        '/ucretsiz-analiz',
        isletmeAdi.value ? { isletme: isletmeAdi.value } : {},
    );
}

const dertler = [
    {
        ikon: BellRing,
        b: 'Kötü yorumu geç görüyorsun',
        t: 'Bir hafta cevapsız kalan 1 yıldızlı yorum, sonraki on müşterinin ilk okuduğu şey oluyor.',
    },
    {
        ikon: MessageSquareText,
        b: 'Yanıt yazmaya vakit yok',
        t: 'Yorumlar yanıtsız birikiyor. Müşteri ilgilenmeyen işletmeyi geride bırakıyor.',
    },
    {
        ikon: Star,
        b: '5 yıldızın içindeki şikâyet',
        t: '“Yemek güzel ama çok bekledik.” Puan iyi görünür, sorun gözden kaçar.',
    },
    {
        ikon: Clock,
        b: 'Fotoğraflar eski, saatler yanlış',
        t: 'Kapalı görünen işletmeye kimse yol tarifi almaz. Eski fotoğraf güven vermez.',
    },
    {
        ikon: ShieldCheck,
        b: 'Kurala aykırı yorumlar',
        t: 'Hakaret, sahte ya da rakipten gelen yorum. Kaldırma başvurusunu kimse takip etmiyor.',
    },
    {
        ikon: TrendingUp,
        b: 'Rakip öne geçiyor',
        t: 'Aynı sokaktaki işletme daha çok yorum ve fotoğrafla haritada üstte çıkıyor.',
    },
];

const gorevler = [
    {
        ikon: MessageSquareText,
        b: 'Yorumları okur, etiketler',
        t: 'Hizmet, temizlik, fiyat, bekleme. 5 yıldızın içindeki şikâyeti yakalar.',
    },
    {
        ikon: BellRing,
        b: 'Kötü yorumda uyarır',
        t: '3★ ve altında anında e-posta. 24 saat yanıtsız kalırsa ekibimiz devreye girer.',
    },
    {
        ikon: PenLine,
        b: 'Yanıt taslağı hazırlar',
        t: 'İşletmenin diliyle, savunmaya geçmeden. Sen onaylamadan yayınlanmaz.',
    },
    {
        ikon: Camera,
        b: 'Fotoğraf ve gönderi yükler',
        t: 'Gönderdiğin fotoğrafları düzenler, profile günlere yayarak yükler; gönderiyi planlar.',
    },
    {
        ikon: Search,
        b: 'Profil ve SEO denetimi',
        t: 'Kategori, saat, açıklama, hizmetler, site. Eksiği listeler, değişikliği fark eder.',
    },
    {
        ikon: FileBarChart,
        b: 'Her sabah özet gönderir',
        t: '08:30’da günlük e-posta, pazartesi haftalık PDF rapor.',
    },
];

const adimlar = [
    {
        n: '01',
        b: 'Bağla',
        t: 'Google’ın izin ekranıyla Bağbot’a yönetim izni ver. Şifre yok, profil her zaman senin.',
    },
    {
        n: '02',
        b: 'Oku',
        t: 'Bağbot geçmiş yorumları ve profili tarar, ilk raporu çıkarır.',
    },
    {
        n: '03',
        b: 'Uyar',
        t: 'Yeni kötü yorum ya da profil sorunu olunca anında e-posta.',
    },
    {
        n: '04',
        b: 'Yanıtla ve büyüt',
        t: 'Taslağı onayla, fotoğrafı gönder; büyümeyi her hafta rakamla gör.',
    },
];

const kurallar = [
    'Yorum satın almayız, sahte yorum yazmayız',
    'Yalnız mutlu müşteriye yorum sordurmayız',
    'Yorum karşılığı indirim ya da hediye önermeyiz',
    'Onaysız hiçbir yanıt ve gönderi yayınlamayız',
];
</script>

<template>
    <VitrinLayout>
        <!-- ——— Hero ——— -->
        <section class="relative overflow-hidden">
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -top-40 -right-40 size-[520px] rounded-full bg-menekse/15 blur-3xl dark:bg-menekse/25"
            />
            <div
                class="mx-auto grid max-w-7xl items-center gap-12 px-5 pt-12 pb-16 lg:grid-cols-[1.05fr_1fr] lg:px-8 lg:pt-20 lg:pb-24"
            >
                <div>
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-border bg-card px-3.5 py-1.5 text-xs font-medium text-muted-foreground"
                    >
                        <span class="size-1.5 rounded-full bg-mercan" /> Google
                        yorumları, fotoğraflar ve SEO · tek panel
                    </p>
                    <h1
                        class="mt-6 text-[2.6rem] leading-[1.02] font-bold sm:text-6xl lg:text-[4.2rem]"
                    >
                        İşletmen Google’da büyüsün,
                        <span class="text-menekse dark:text-menekse-acik"
                            >Bağbot</span
                        >
                        gece gündüz baksın.
                    </h1>
                    <p
                        class="mt-6 max-w-xl text-lg leading-relaxed text-muted-foreground"
                    >
                        Yorumlarını okur, kötü yorumda anında haber verir, yanıt
                        taslağını hazırlar. Fotoğraf ve gönderilerini Google
                        profiline yükler, eksiklerini düzeltir. Her sabah
                        özetini e-postana bırakır.
                    </p>

                    <form
                        class="mt-8 flex max-w-lg flex-col gap-2 rounded-[22px] border border-border bg-card p-2 shadow-sm sm:flex-row"
                        @submit.prevent="analizIste"
                    >
                        <label for="isletme-adi" class="sr-only"
                            >Google’daki işletme adın</label
                        >
                        <input
                            id="isletme-adi"
                            v-model="isletmeAdi"
                            type="text"
                            maxlength="120"
                            placeholder="Google’daki işletme adın"
                            class="min-w-0 flex-1 rounded-2xl bg-transparent px-4 py-3 text-sm outline-none placeholder:text-muted-foreground"
                        />
                        <button type="submit" class="dugme-ana py-3">
                            Profilimi incele <ArrowRight class="size-4" />
                        </button>
                    </form>
                    <p class="mt-3 text-sm text-muted-foreground">
                        Ücretsiz, kart istemez. 1 iş günü içinde rapor e-postana
                        gelir.
                    </p>

                    <dl class="mt-10 grid max-w-lg grid-cols-3 gap-4">
                        <div>
                            <dt class="sr-only">Uyarı eşiği</dt>
                            <dd class="font-display text-2xl font-bold">
                                3★ ve altı
                            </dd>
                            <p class="text-xs text-muted-foreground">
                                yorumda anında uyarı
                            </p>
                        </div>
                        <div>
                            <dt class="sr-only">Günlük özet</dt>
                            <dd class="font-display text-2xl font-bold">
                                08:30
                            </dd>
                            <p class="text-xs text-muted-foreground">
                                her sabah özet e-posta
                            </p>
                        </div>
                        <div>
                            <dt class="sr-only">Onay</dt>
                            <dd class="font-display text-2xl font-bold">
                                Onaysız
                            </dd>
                            <p class="text-xs text-muted-foreground">
                                hiçbir yanıt yayınlanmaz
                            </p>
                        </div>
                    </dl>
                </div>

                <div class="relative">
                    <img
                        src="/images/foto/hero-ekip.webp"
                        srcset="
                            /images/foto/hero-ekip-k.webp  700w,
                            /images/foto/hero-ekip.webp   1400w
                        "
                        sizes="(min-width: 1024px) 50vw, 100vw"
                        alt="Kafede dizüstü bilgisayarla çalışan, gülümseyen iki kişi"
                        width="1400"
                        height="933"
                        class="aspect-[4/4.4] w-full rounded-[32px] object-cover shadow-xl sm:aspect-[4/3.6]"
                        fetchpriority="high"
                    />

                    <div
                        class="absolute top-6 -left-3 w-64 rounded-2xl bg-card p-4 shadow-xl ring-1 ring-border sm:-left-8"
                    >
                        <div
                            class="flex items-center gap-2 text-xs font-semibold"
                        >
                            <span class="size-2 rounded-full bg-mercan" /> Uyarı
                            gönderildi · 2 dk önce
                        </div>
                        <Yildizlar :puan="2" class="mt-2" />
                        <p class="mt-1 text-sm">
                            “Oda temizdi ama havuz soğuktu, resepsiyon
                            ilgisizdi.”
                        </p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Etiket: hizmet · tesis
                        </p>
                    </div>

                    <div
                        class="absolute -right-2 bottom-10 w-56 rounded-2xl bg-gece p-4 text-white shadow-xl sm:-right-6"
                    >
                        <div class="flex items-center gap-2">
                            <BagbotIkon :boyut="26" /><span
                                class="font-display text-sm font-semibold"
                                >Bağbot bu hafta</span
                            >
                        </div>
                        <ul class="mt-3 space-y-1.5 text-sm text-[#c9c6e6]">
                            <li>
                                <Check
                                    class="mr-1 inline size-3.5 text-mercan"
                                />6 fotoğraf yükledi
                            </li>
                            <li>
                                <Check
                                    class="mr-1 inline size-3.5 text-mercan"
                                />2 gönderi paylaştı
                            </li>
                            <li>
                                <Check
                                    class="mr-1 inline size-3.5 text-mercan"
                                />Çalışma saatini düzeltti
                            </li>
                        </ul>
                    </div>

                    <div
                        class="absolute -bottom-5 left-8 rounded-2xl bg-card px-4 py-3 shadow-xl ring-1 ring-border"
                    >
                        <div class="flex items-baseline gap-2">
                            <span class="font-display text-3xl font-bold"
                                >4,6</span
                            ><span class="text-yildiz">★</span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            ortalama puan · örnek işletme
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ——— İlk işletmeler ——— -->
        <section
            class="border-y border-border bg-card/60"
            aria-label="Sandıklı’da ilk işletmeler"
        >
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-10 gap-y-3 px-5 py-6 lg:px-8"
            >
                <span class="text-sm font-medium text-muted-foreground"
                    >Sandıklı’da ilk işletmeler</span
                >
                <span class="font-display font-semibold">Erenbağ Eczanesi</span>
                <span class="font-display font-semibold">Erenbağ Optik</span>
            </div>
        </section>

        <!-- ——— Büyüme bandı ——— -->
        <section class="bg-gece text-white">
            <div
                class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-20 lg:grid-cols-2 lg:px-8"
            >
                <img
                    src="/images/foto/buyume-k.webp"
                    srcset="
                        /images/foto/buyume-k.webp  700w,
                        /images/foto/buyume.webp   1400w
                    "
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    alt="Ofiste el çakan iki iş insanı"
                    loading="lazy"
                    width="1400"
                    height="933"
                    class="aspect-[4/3] w-full rounded-[28px] object-cover"
                />
                <div>
                    <p class="ust-etiket">Bağbot + ekip</p>
                    <h2
                        class="mt-4 text-4xl leading-tight font-bold sm:text-5xl"
                    >
                        Yazılım her saniye izler, ekip her yorumu sahiplenir.
                    </h2>
                    <p class="mt-5 text-lg text-[#c9c6e6]">
                        Bağbot’un yakaladığını ekibimiz okur; cevapsız kalan
                        yorum, yüklenmeyen fotoğraf, yanlış çalışma saati
                        kalmaz.
                    </p>
                    <div class="mt-8 grid grid-cols-3 gap-3">
                        <div class="rounded-2xl bg-gece-2 p-5">
                            <div
                                class="font-display text-3xl font-bold text-mercan"
                            >
                                7/24
                            </div>
                            <p class="mt-1 text-sm text-[#aba8cc]">
                                yorum ve profil takibi
                            </p>
                        </div>
                        <div class="rounded-2xl bg-gece-2 p-5">
                            <div
                                class="font-display text-3xl font-bold text-mercan"
                            >
                                24 sa
                            </div>
                            <p class="mt-1 text-sm text-[#aba8cc]">
                                sonra ekip devralır
                            </p>
                        </div>
                        <div class="rounded-2xl bg-gece-2 p-5">
                            <div
                                class="font-display text-3xl font-bold text-mercan"
                            >
                                0
                            </div>
                            <p class="mt-1 text-sm text-[#aba8cc]">
                                onaysız yayın
                            </p>
                        </div>
                    </div>
                    <Link href="/ucretsiz-analiz" class="dugme-mercan mt-8"
                        >Ücretsiz analiz iste <ArrowRight class="size-4"
                    /></Link>
                </div>
            </div>
        </section>

        <!-- ——— Dertler ——— -->
        <section class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <p class="ust-etiket">Tanıdık geldi mi?</p>
            <h2
                class="mt-3 max-w-3xl text-4xl leading-tight font-bold sm:text-5xl"
            >
                Müşteri seni Google’da arıyor. Gördüğü şey seni anlatıyor mu?
            </h2>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="d in dertler" :key="d.b" class="kart p-7">
                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-vurgu text-vurgu-yazi"
                    >
                        <component :is="d.ikon" class="size-5" />
                    </div>
                    <h3 class="mt-5 text-xl font-bold">{{ d.b }}</h3>
                    <p class="mt-2 text-muted-foreground">{{ d.t }}</p>
                </article>
            </div>
        </section>

        <!-- ——— Bağbot görevleri ——— -->
        <section id="bagbot" class="bg-gece text-white">
            <div class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
                <div
                    class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between"
                >
                    <div class="max-w-2xl">
                        <div class="flex items-center gap-4">
                            <BagbotIkon :boyut="64" />
                            <p class="ust-etiket">Bağbot</p>
                        </div>
                        <h2
                            class="mt-5 text-4xl leading-tight font-bold sm:text-5xl"
                        >
                            Profilini bağla, gerisini Bağbot halletsin.
                        </h2>
                        <p class="mt-5 text-lg text-[#c9c6e6]">
                            İşi otomatik yapar; senin adına yayınlayacağı her
                            şeyi önce onayına sunar. Arkasında her yorumu gören
                            bir ekip var.
                        </p>
                    </div>
                    <Link
                        href="/bagbot"
                        class="dugme border border-white/20 text-white hover:bg-white/10"
                        >Bağbot’u tanı <ArrowRight class="size-4"
                    /></Link>
                </div>
                <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="g in gorevler"
                        :key="g.b"
                        class="rounded-[22px] bg-gece-2 p-7"
                    >
                        <component :is="g.ikon" class="size-6 text-mercan" />
                        <h3 class="mt-5 text-xl font-bold">{{ g.b }}</h3>
                        <p class="mt-2 text-[#aba8cc]">{{ g.t }}</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- ——— Adımlar ——— -->
        <section class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <p class="ust-etiket">Nasıl çalışır?</p>
            <h2 class="mt-3 text-4xl font-bold sm:text-5xl">
                Dört adımda çalışır.
            </h2>
            <ol class="mt-12 grid gap-5 md:grid-cols-4">
                <li v-for="(a, i) in adimlar" :key="a.n" class="kart p-7">
                    <span
                        :class="[
                            'font-display text-5xl font-bold',
                            i === 3
                                ? 'text-mercan-koyu dark:text-mercan'
                                : 'text-menekse dark:text-menekse-acik',
                        ]"
                        >{{ a.n }}</span
                    >
                    <h3 class="mt-4 text-xl font-bold">{{ a.b }}</h3>
                    <p class="mt-2 text-muted-foreground">{{ a.t }}</p>
                </li>
            </ol>
        </section>

        <!-- ——— Panel önizleme ——— -->
        <section class="mx-auto max-w-7xl px-5 pb-20 lg:px-8">
            <div
                class="grid items-center gap-10 rounded-[32px] bg-sis p-6 sm:p-10 lg:grid-cols-[0.9fr_1.1fr] dark:bg-gece-2"
            >
                <div>
                    <p class="ust-etiket">Panel</p>
                    <h2 class="mt-3 text-4xl font-bold">
                        Tüm işletmen tek ekranda.
                    </h2>
                    <ul class="mt-6 space-y-3 text-muted-foreground">
                        <li class="flex gap-3">
                            <Check
                                class="mt-0.5 size-5 shrink-0 text-menekse"
                            />Aksiyon bekleyen yorumlar en üstte
                        </li>
                        <li class="flex gap-3">
                            <Check
                                class="mt-0.5 size-5 shrink-0 text-menekse"
                            />Tek tıkla onayla, düzenle ya da ekibe bırak
                        </li>
                        <li class="flex gap-3">
                            <Check
                                class="mt-0.5 size-5 shrink-0 text-menekse"
                            />Bağbot’un yaptığı her işin kaydı
                        </li>
                        <li class="flex gap-3">
                            <Check
                                class="mt-0.5 size-5 shrink-0 text-menekse"
                            />Görüntülenme, arama, yol tarifi; stant taramaları
                        </li>
                    </ul>
                    <Link href="/bagbot#panel" class="dugme-ana mt-8"
                        >Paneli gez <ArrowRight class="size-4"
                    /></Link>
                </div>
                <div
                    class="rounded-[24px] bg-card p-5 shadow-sm ring-1 ring-border"
                    aria-label="Örnek panel görünümü"
                >
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div
                            v-for="k in [
                                ['Ortalama puan', '4,6'],
                                ['Yanıt oranı', '%98'],
                                ['Bekleyen', '3'],
                                ['Bağbot görevi', '12'],
                            ]"
                            :key="k[0]"
                            class="rounded-2xl bg-muted p-3.5"
                        >
                            <p class="text-xs text-muted-foreground">
                                {{ k[0] }}
                            </p>
                            <p class="mt-1 font-display text-2xl font-bold">
                                {{ k[1] }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-2.5">
                        <div
                            v-for="y in [
                                {
                                    p: 2,
                                    m: 'Havuz soğuktu, resepsiyon ilgisizdi.',
                                    e: 'Yanıt bekliyor',
                                    r: 'bg-vurgu text-vurgu-yazi',
                                },
                                {
                                    p: 5,
                                    m: 'Yemekler harika ama 40 dk bekledik.',
                                    e: 'Gizli şikâyet',
                                    r: 'bg-uyari-zemin text-uyari-yazi',
                                },
                                {
                                    p: 5,
                                    m: 'Mehmet Bey çok ilgiliydi.',
                                    e: 'Personel övgüsü',
                                    r: 'bg-basari-zemin text-basari-yazi',
                                },
                            ]"
                            :key="y.m"
                            class="flex items-center gap-3 rounded-2xl border border-border p-3.5"
                        >
                            <Yildizlar :puan="y.p" boyut="text-xs" />
                            <span class="min-w-0 flex-1 truncate text-sm"
                                >“{{ y.m }}”</span
                            >
                            <span
                                :class="[
                                    'shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold',
                                    y.r,
                                ]"
                                >{{ y.e }}</span
                            >
                        </div>
                    </div>
                    <p
                        class="mt-3 text-right text-[11px] text-muted-foreground"
                    >
                        Örnek panel verisi
                    </p>
                </div>
            </div>
        </section>

        <!-- ——— Sektörler ——— -->
        <section class="mx-auto max-w-7xl px-5 pb-20 lg:px-8">
            <div class="flex items-end justify-between gap-6">
                <div>
                    <p class="ust-etiket">Kimler için?</p>
                    <h2 class="mt-3 text-4xl font-bold sm:text-5xl">
                        Sandıklı’nın yerel işletmeleri için.
                    </h2>
                </div>
                <Link
                    href="/sektorler"
                    class="hidden text-sm font-semibold text-menekse hover:underline sm:inline dark:text-menekse-acik"
                    >Tüm sektörler →</Link
                >
            </div>
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <article v-for="s in sektorler" :key="s.kod">
                    <img
                        :src="`/images/foto/${s.foto}-k.webp`"
                        :alt="s.ad"
                        loading="lazy"
                        width="700"
                        height="467"
                        class="aspect-[4/3.2] w-full rounded-[24px] object-cover"
                    />
                    <h3 class="mt-4 text-xl font-bold">{{ s.ad }}</h3>
                    <p class="mt-1.5 text-sm text-muted-foreground">
                        {{ s.metin }}
                    </p>
                </article>
            </div>
        </section>

        <!-- ——— Kurallar ——— -->
        <section class="mx-auto max-w-7xl px-5 pb-20 lg:px-8">
            <div
                class="grid gap-8 rounded-[32px] border border-border bg-card p-8 sm:p-12 lg:grid-cols-[1fr_1.2fr]"
            >
                <div>
                    <ShieldCheck class="size-10 text-menekse" />
                    <h2 class="mt-5 text-4xl font-bold">
                        Google kurallarına uyarız. Kestirme yok.
                    </h2>
                    <p class="mt-4 text-muted-foreground">
                        Profilin uzun vadeli bir varlık. Puan şişirmek yerine
                        gerçek müşteri deneyimini görünür kılıyoruz.
                    </p>
                </div>
                <ul class="grid content-center gap-3">
                    <li
                        v-for="k in kurallar"
                        :key="k"
                        class="flex items-center gap-3 rounded-2xl bg-muted px-5 py-4 font-medium"
                    >
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-vurgu text-vurgu-yazi"
                            ><X class="size-4" /></span
                        >{{ k }}
                    </li>
                </ul>
            </div>
        </section>

        <!-- ——— Paketler ——— -->
        <section class="mx-auto max-w-7xl px-5 pb-20 lg:px-8">
            <p class="ust-etiket">Paketler</p>
            <h2 class="mt-3 text-4xl font-bold sm:text-5xl">
                İhtiyacına göre üç başlangıç noktası.
            </h2>
            <p class="mt-4 max-w-2xl text-muted-foreground">
                Google İşletme Profili ücretsizdir; ödediğin ücret panel, Bağbot
                ve ekibimiz içindir. 15 dakikalık görüşmede işletmene uygun
                paketi birlikte seçelim.
            </p>
            <div class="mt-10 grid items-start gap-5 lg:grid-cols-3">
                <article
                    v-for="p in paketler"
                    :key="p.kod"
                    :class="[
                        'relative rounded-[28px] p-8',
                        p.oneri ? 'bg-gece text-white' : 'kart',
                    ]"
                >
                    <span
                        v-if="p.oneri"
                        class="absolute -top-3 right-7 rounded-full bg-mercan px-3 py-1 text-xs font-bold text-gece"
                        >Önerilen</span
                    >
                    <h3 class="text-2xl font-bold">{{ p.ad }}</h3>
                    <p
                        :class="[
                            'mt-1 text-sm',
                            p.oneri
                                ? 'text-[#c9c6e6]'
                                : 'text-muted-foreground',
                        ]"
                    >
                        {{ p.alt }}
                    </p>
                    <ul class="mt-6 space-y-2.5 text-sm">
                        <li v-for="k in p.kapsam" :key="k" class="flex gap-2.5">
                            <Check
                                :class="[
                                    'mt-0.5 size-4 shrink-0',
                                    p.oneri ? 'text-mercan' : 'text-menekse',
                                ]"
                            />{{ k }}
                        </li>
                    </ul>
                    <div
                        :class="[
                            'mt-7 border-t pt-6',
                            p.oneri ? 'border-white/15' : 'border-border',
                        ]"
                    >
                        <p
                            :class="[
                                'text-sm',
                                p.oneri
                                    ? 'text-[#c9c6e6]'
                                    : 'text-muted-foreground',
                            ]"
                        >
                            İşletmene özel teklif
                        </p>
                        <Link
                            :href="`/teklif-al?paket=${p.kod}`"
                            :class="[
                                'mt-3 w-full',
                                p.oneri ? 'dugme-mercan' : 'dugme-ana',
                            ]"
                            >Teklif alın</Link
                        >
                    </div>
                </article>
            </div>
            <p
                class="mt-6 flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Sparkles class="size-4 text-mercan" />Yıllık peşin ödemede
                Google + Instagram stant seti (QR + NFC) hediye.
            </p>
        </section>

        <!-- ——— SSS ——— -->
        <section class="mx-auto max-w-4xl px-5 pb-20 lg:px-8">
            <p class="ust-etiket">Sık sorulanlar</p>
            <h2 class="mt-3 text-4xl font-bold">Aklına takılanlar</h2>
            <div
                class="mt-8 divide-y divide-border rounded-[24px] border border-border bg-card"
            >
                <details
                    v-for="q in sorular.slice(0, 5)"
                    :key="q.s"
                    class="group px-6 py-5"
                >
                    <summary
                        class="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-lg font-semibold"
                    >
                        {{ q.s
                        }}<span
                            class="text-2xl text-muted-foreground transition group-open:rotate-45"
                            aria-hidden="true"
                            >+</span
                        >
                    </summary>
                    <p class="mt-3 text-muted-foreground">{{ q.c }}</p>
                </details>
            </div>
            <Link
                href="/sss"
                class="mt-5 inline-block text-sm font-semibold text-menekse hover:underline dark:text-menekse-acik"
                >Tüm sorular →</Link
            >
        </section>

        <!-- ——— CTA ——— -->
        <section class="px-5 pb-20 lg:px-8">
            <div
                class="mx-auto flex max-w-7xl flex-col items-start gap-8 overflow-hidden rounded-[32px] bg-menekse p-10 text-white sm:p-14 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex items-center gap-6">
                    <span
                        class="hidden size-24 shrink-0 items-center justify-center rounded-[28px] bg-white sm:flex"
                        ><BagbotIkon :boyut="72"
                    /></span>
                    <div>
                        <h2 class="text-3xl font-bold sm:text-4xl">
                            Google’da nasıl göründüğünü 1 iş gününde söyleyelim.
                        </h2>
                        <p class="mt-2 text-[#e6e3ff]">
                            Ücretsiz profil analizi: puan, yorum, fotoğraf,
                            bilgi eksikleri ve rakipler.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    <Link
                        href="/ucretsiz-analiz"
                        class="dugme-mercan px-7 py-3.5 text-base"
                        >Ücretsiz analiz</Link
                    >
                    <Link
                        href="/teklif-al"
                        class="dugme bg-gece px-7 py-3.5 text-base text-white hover:bg-gece-2"
                        >Teklif alın</Link
                    >
                </div>
            </div>
        </section>
    </VitrinLayout>
</template>
