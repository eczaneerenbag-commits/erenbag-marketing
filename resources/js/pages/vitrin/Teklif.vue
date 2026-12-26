<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { kaynak } from '@/lib/kaynak';
import { CheckCircle2, Clock, Phone, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';

const props = defineProps<{
    tur: 'teklif' | 'analiz';
    paket: string | null;
    sektorler: Record<string, string>;
    paketler: Record<string, string>;
}>();

const page = usePage();
const sorgu = new URLSearchParams(
    typeof window !== 'undefined' ? window.location.search : '',
);
const analiz = computed(() => props.tur === 'analiz');

const form = useForm({
    tur: props.tur,
    ad: '',
    isletme_adi: sorgu.get('isletme') ?? '',
    telefon: '',
    eposta: '',
    sektor:
        sorgu.get('sektor') && props.sektorler[sorgu.get('sektor')!]
            ? sorgu.get('sektor')!
            : '',
    ilce: 'Sandıklı',
    google_linki: '',
    paket: props.paket ?? '',
    mesaj: '',
    kvkk: false,
    web_adresi: '',
    kaynak: kaynak(),
});

function gonder() {
    form.post('/teklif', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <VitrinLayout :baslik="analiz ? 'Ücretsiz profil analizi' : 'Teklif al'">
        <section
            class="mx-auto grid max-w-7xl gap-12 px-5 py-14 lg:grid-cols-[0.9fr_1.1fr] lg:px-8 lg:py-20"
        >
            <div>
                <p class="ust-etiket">
                    {{ analiz ? 'Ücretsiz analiz' : 'Teklif al' }}
                </p>
                <h1 class="mt-4 text-4xl leading-tight font-bold sm:text-5xl">
                    {{
                        analiz
                            ? 'Google’da nasıl göründüğünü birlikte inceleyelim.'
                            : 'İşletmene özel teklif hazırlayalım.'
                    }}
                </h1>
                <p class="mt-5 text-lg text-muted-foreground">
                    {{
                        analiz
                            ? 'Puan, yorum, fotoğraf, bilgi eksikleri ve rakipler: 1 iş günü içinde ekran görüntülü raporu e-postana gönderip seni arıyoruz. Ücretsiz, kart istemez.'
                            : '15 dakikalık bir görüşmede ihtiyacını dinler, şube sayısı ve kapsama göre yazılı teklif göndeririz.'
                    }}
                </p>
                <ul class="mt-8 space-y-4">
                    <li class="flex gap-3">
                        <Clock
                            class="mt-0.5 size-5 shrink-0 text-menekse"
                        /><span>1 iş günü içinde dönüş</span>
                    </li>
                    <li class="flex gap-3">
                        <Phone
                            class="mt-0.5 size-5 shrink-0 text-menekse"
                        /><span
                            >Sandıklı’dan yerel ekip; istersen yüz yüze
                            görüşürüz</span
                        >
                    </li>
                    <li class="flex gap-3">
                        <ShieldCheck
                            class="mt-0.5 size-5 shrink-0 text-menekse"
                        /><span
                            >Google şifreni istemeyiz, profil her zaman
                            senin</span
                        >
                    </li>
                </ul>
                <div
                    class="mt-10 hidden items-center gap-4 rounded-[24px] bg-gece p-6 text-white lg:flex"
                >
                    <BagbotIkon :boyut="56" />
                    <p class="text-[#c9c6e6]">
                        <b class="text-white">İpucu:</b> Google Haritalar’da
                        işletmeni açıp “Paylaş” ile aldığın bağlantıyı forma
                        eklersen analizi daha hızlı hazırlarız.
                    </p>
                </div>
            </div>

            <div class="kart p-6 sm:p-8">
                <div
                    v-if="page.props.gonderildi"
                    class="flex flex-col items-center py-12 text-center"
                    role="status"
                >
                    <CheckCircle2 class="size-14 text-menekse" />
                    <h2 class="mt-5 text-3xl font-bold">Talebin bize ulaştı</h2>
                    <p class="mt-3 max-w-sm text-muted-foreground">
                        1 iş günü içinde seni arayacağız. Bu sırada Bağbot’u
                        yakından tanımak ister misin?
                    </p>
                    <Link href="/bagbot" class="dugme-ana mt-6"
                        >Bağbot’u tanı</Link
                    >
                </div>

                <form
                    v-else
                    class="grid gap-5 sm:grid-cols-2"
                    novalidate
                    @submit.prevent="gonder"
                >
                    <div class="hidden" aria-hidden="true">
                        <label
                            >Web adresi
                            <input
                                v-model="form.web_adresi"
                                tabindex="-1"
                                autocomplete="off"
                        /></label>
                    </div>

                    <div>
                        <label for="ad" class="alan-etiket"
                            >Adın soyadın *</label
                        >
                        <input
                            id="ad"
                            v-model="form.ad"
                            class="alan"
                            autocomplete="name"
                            required
                            maxlength="80"
                            :aria-invalid="!!form.errors.ad"
                        />
                        <p
                            v-if="form.errors.ad"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ form.errors.ad }}
                        </p>
                    </div>
                    <div>
                        <label for="isletme" class="alan-etiket"
                            >İşletme adı *</label
                        >
                        <input
                            id="isletme"
                            v-model="form.isletme_adi"
                            class="alan"
                            autocomplete="organization"
                            required
                            maxlength="120"
                            :aria-invalid="!!form.errors.isletme_adi"
                        />
                        <p
                            v-if="form.errors.isletme_adi"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ form.errors.isletme_adi }}
                        </p>
                    </div>
                    <div>
                        <label for="telefon" class="alan-etiket"
                            >Telefon *</label
                        >
                        <input
                            id="telefon"
                            v-model="form.telefon"
                            class="alan"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            placeholder="0 5xx xxx xx xx"
                            required
                            :aria-invalid="!!form.errors.telefon"
                        />
                        <p
                            v-if="form.errors.telefon"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ form.errors.telefon }}
                        </p>
                    </div>
                    <div>
                        <label for="eposta" class="alan-etiket"
                            >E-posta
                            {{ analiz ? '(rapor buraya gelir)' : '' }}</label
                        >
                        <input
                            id="eposta"
                            v-model="form.eposta"
                            class="alan"
                            type="email"
                            autocomplete="email"
                            :aria-invalid="!!form.errors.eposta"
                        />
                        <p
                            v-if="form.errors.eposta"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ form.errors.eposta }}
                        </p>
                    </div>
                    <div>
                        <label for="sektor" class="alan-etiket">Sektör</label>
                        <select id="sektor" v-model="form.sektor" class="alan">
                            <option value="">Seç</option>
                            <option
                                v-for="(ad, k) in sektorler"
                                :key="k"
                                :value="k"
                            >
                                {{ ad }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label for="ilce" class="alan-etiket">İlçe</label>
                        <input
                            id="ilce"
                            v-model="form.ilce"
                            class="alan"
                            maxlength="60"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="google" class="alan-etiket"
                            >Google Haritalar bağlantın</label
                        >
                        <input
                            id="google"
                            v-model="form.google_linki"
                            class="alan"
                            placeholder="https://maps.app.goo.gl/…"
                            maxlength="500"
                        />
                    </div>
                    <div v-if="!analiz" class="sm:col-span-2">
                        <span class="alan-etiket">İlgilendiğin paket</span>
                        <div class="grid gap-2 sm:grid-cols-4">
                            <label
                                v-for="(ad, k) in {
                                    '': 'Emin değilim',
                                    ...paketler,
                                }"
                                :key="k"
                                :class="[
                                    'cursor-pointer rounded-xl border px-3 py-2.5 text-center text-sm font-medium transition',
                                    form.paket === k
                                        ? 'border-primary bg-primary/10 text-foreground'
                                        : 'border-input text-muted-foreground hover:bg-muted',
                                ]"
                            >
                                <input
                                    v-model="form.paket"
                                    type="radio"
                                    name="paket"
                                    :value="k"
                                    class="sr-only"
                                />{{ ad }}
                            </label>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="mesaj" class="alan-etiket">{{
                            analiz
                                ? 'Özellikle merak ettiğin bir şey var mı?'
                                : 'Kısaca ihtiyacın'
                        }}</label>
                        <textarea
                            id="mesaj"
                            v-model="form.mesaj"
                            class="min-h-28 alan"
                            maxlength="2000"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="flex items-start gap-3 text-sm">
                            <input
                                v-model="form.kvkk"
                                type="checkbox"
                                class="mt-0.5 size-4 rounded border-input accent-[var(--primary)]"
                            />
                            <span
                                ><Link
                                    href="/yasal/kvkk"
                                    class="font-medium text-menekse underline dark:text-menekse-acik"
                                    target="_blank"
                                    >KVKK aydınlatma metnini</Link
                                >
                                okudum; talebim için benimle iletişime
                                geçilmesini kabul ediyorum.</span
                            >
                        </label>
                        <p
                            v-if="form.errors.kvkk"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ form.errors.kvkk }}
                        </p>
                        <p
                            v-if="form.errors.web_adresi"
                            class="mt-1 text-sm text-destructive"
                        >
                            {{ form.errors.web_adresi }}
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <button
                            type="submit"
                            class="dugme-mercan w-full py-3.5 text-base"
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? 'Gönderiliyor…'
                                    : analiz
                                      ? 'Ücretsiz analiz iste'
                                      : 'Teklif iste'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </VitrinLayout>
</template>
