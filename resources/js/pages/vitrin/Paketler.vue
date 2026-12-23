<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, Gift, Minus } from '@lucide/vue';
import SayfaBasligi from '@/components/vitrin/SayfaBasligi.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';
import { paketler } from '@/lib/icerik';

const tablo: [string, boolean, boolean, boolean][] = [
    ['Google profil kurulumu ve düzeltme', true, true, true],
    ['Yorum takibi (7/24)', true, true, true],
    ['Kötü yorum uyarısı (e-posta)', true, true, true],
    ['Bağbot yanıt taslakları', true, true, true],
    ['Müşteri paneli ve denetim kaydı', true, true, true],
    ['08:30 günlük özet e-postası', false, true, true],
    ['Haftalık PDF rapor', false, true, true],
    ['Haftalık gönderi ve fotoğraf', false, true, true],
    ['Rakip takibi', false, true, true],
    ['Kurala aykırı yorum kaldırma başvurusu', false, true, true],
    ['Tanıtım sitesi ve alan adı', false, false, true],
    ['Online randevu düzeni', false, false, true],
    ['Yerinde fotoğraf çekimi', false, false, true],
];
</script>

<template>
    <VitrinLayout baslik="Paketler">
        <SayfaBasligi
            etiket="Paketler"
            baslik="İşletmene özel teklif, şeffaf kapsam."
            aciklama="Google İşletme Profili ücretsizdir; ödediğin ücret panel, Bağbot ve ekibimiz içindir. Şube sayısı ve ihtiyaca göre 15 dakikalık görüşmede teklif veriyoruz."
        />

        <section class="mx-auto max-w-7xl px-5 py-16 lg:px-8">
            <div class="grid items-start gap-5 lg:grid-cols-3">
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
                    <h2 class="text-3xl font-bold">{{ p.ad }}</h2>
                    <p
                        :class="[
                            'mt-1',
                            p.oneri
                                ? 'text-[#c9c6e6]'
                                : 'text-muted-foreground',
                        ]"
                    >
                        {{ p.alt }}
                    </p>
                    <ul class="mt-6 space-y-3">
                        <li v-for="k in p.kapsam" :key="k" class="flex gap-2.5">
                            <Check
                                :class="[
                                    'mt-0.5 size-5 shrink-0',
                                    p.oneri ? 'text-mercan' : 'text-menekse',
                                ]"
                            />{{ k }}
                        </li>
                    </ul>
                    <div
                        :class="[
                            'mt-8 border-t pt-6',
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
                            İşletmene özel teklif · aylık ya da yıllık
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

            <div
                class="mt-8 flex flex-col items-start gap-5 rounded-[28px] bg-vurgu p-7 text-vurgu-yazi sm:flex-row sm:items-center"
            >
                <Gift class="size-10 shrink-0" />
                <div>
                    <h2 class="font-display text-xl font-bold">
                        Yıllık peşin ödemeye özel: stant seti hediye
                    </h2>
                    <p class="mt-1">
                        İşletmene özel tasarlanmış Google + Instagram standı (QR
                        + NFC) ve kurulumu bizden. Müşterin telefonunu
                        yaklaştırır, yorum sayfası açılır.
                    </p>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-5xl px-5 pb-20 lg:px-8">
            <h2 class="text-3xl font-bold">Paket karşılaştırması</h2>
            <div
                class="mt-6 overflow-x-auto rounded-[24px] border border-border bg-card"
            >
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-border">
                            <th
                                scope="col"
                                class="px-5 py-4 font-medium text-muted-foreground"
                            >
                                Kapsam
                            </th>
                            <th
                                v-for="p in paketler"
                                :key="p.kod"
                                scope="col"
                                class="px-5 py-4 text-center font-display text-base font-bold"
                            >
                                {{ p.ad }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="s in tablo"
                            :key="s[0]"
                            class="border-b border-border last:border-0"
                        >
                            <th scope="row" class="px-5 py-3.5 font-normal">
                                {{ s[0] }}
                            </th>
                            <td
                                v-for="(v, i) in s.slice(1)"
                                :key="i"
                                class="px-5 py-3.5 text-center"
                            >
                                <Check
                                    v-if="v"
                                    class="mx-auto size-5 text-menekse"
                                    aria-label="Var"
                                />
                                <Minus
                                    v-else
                                    class="mx-auto size-5 text-muted-foreground/50"
                                    aria-label="Yok"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-12 grid gap-5 md:grid-cols-3">
                <div
                    v-for="(a, i) in [
                        [
                            'Görüşme',
                            '15 dakikada ihtiyacını dinleriz, ücretsiz profil analizini birlikte inceleriz.',
                        ],
                        [
                            'Teklif',
                            'İşletmene özel tutar ve kapsamı yazılı göndeririz; sözleşme ve KVKK ekleriyle.',
                        ],
                        [
                            'Başlangıç',
                            'Aynı hafta Google bağlantısını kurar, ilk 30 günde profili toparlarız.',
                        ],
                    ]"
                    :key="a[0]"
                    class="kart p-6"
                >
                    <span
                        class="font-display text-4xl font-bold text-menekse dark:text-menekse-acik"
                        >0{{ i + 1 }}</span
                    >
                    <h3 class="mt-3 text-lg font-bold">{{ a[0] }}</h3>
                    <p class="mt-1.5 text-sm text-muted-foreground">
                        {{ a[1] }}
                    </p>
                </div>
            </div>
            <div class="mt-10 text-center">
                <Link
                    href="/teklif-al"
                    class="dugme-mercan px-8 py-3.5 text-base"
                    >Teklif alın</Link
                >
            </div>
        </section>
    </VitrinLayout>
</template>
