<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Check } from '@lucide/vue';
import SayfaBasligi from '@/components/vitrin/SayfaBasligi.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';
import { sektorler } from '@/lib/icerik';
</script>

<template>
    <VitrinLayout baslik="Sektörler">
        <SayfaBasligi
            etiket="Sektörler"
            baslik="Her işletmenin Google’daki derdi başka."
            aciklama="Kaplıcadan kuaföre, restorandan müteahhide: Bağbot’un ayarları ve ekibimizin içerik planı sektöre göre değişir."
        />
        <section class="mx-auto max-w-7xl space-y-16 px-5 py-16 lg:px-8">
            <article
                v-for="(s, i) in sektorler"
                :id="s.kod.replace('_', '-')"
                :key="s.kod"
                :class="[
                    'grid scroll-mt-24 items-center gap-10 lg:grid-cols-2',
                    i % 2 ? 'lg:[&>img]:order-2' : '',
                ]"
            >
                <img
                    :src="`/images/foto/${s.foto}.webp`"
                    :srcset="`/images/foto/${s.foto}-k.webp 700w, /images/foto/${s.foto}.webp 1400w`"
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    :alt="s.ad"
                    loading="lazy"
                    width="1400"
                    height="933"
                    class="aspect-[4/3] w-full rounded-[28px] object-cover"
                />
                <div>
                    <h2 class="text-4xl font-bold">{{ s.ad }}</h2>
                    <p class="mt-4 text-lg text-muted-foreground">
                        {{ s.metin }}
                    </p>
                    <ul class="mt-6 space-y-3">
                        <li v-for="m in s.maddeler" :key="m" class="flex gap-3">
                            <Check
                                class="mt-0.5 size-5 shrink-0 text-menekse"
                            />{{ m }}
                        </li>
                    </ul>
                    <Link
                        :href="`/ucretsiz-analiz?sektor=${s.kod}`"
                        class="dugme-ana mt-8"
                        >Bu sektör için analiz iste <ArrowRight class="size-4"
                    /></Link>
                </div>
            </article>
            <div
                class="flex flex-col items-start gap-4 kart p-8 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="text-2xl font-bold">
                        Eczane, optik, mağaza ya da başka bir işletme mi?
                    </h2>
                    <p class="mt-1 text-muted-foreground">
                        Google profili olan her yerel işletme için çalışıyoruz.
                    </p>
                </div>
                <Link href="/teklif-al" class="dugme-mercan">Teklif alın</Link>
            </div>
        </section>
    </VitrinLayout>
</template>
