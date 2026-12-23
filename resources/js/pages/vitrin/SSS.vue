<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import SayfaBasligi from '@/components/vitrin/SayfaBasligi.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';
import { sorular } from '@/lib/icerik';
</script>

<template>
    <VitrinLayout baslik="Sıkça sorulan sorular">
        <SayfaBasligi
            etiket="SSS"
            baslik="Sıkça sorulan sorular"
            aciklama="Bağbot, Google kuralları, sözleşme ve ödeme hakkında merak edilenler."
        />
        <section class="mx-auto max-w-4xl px-5 py-16 lg:px-8">
            <div
                class="divide-y divide-border rounded-[24px] border border-border bg-card"
            >
                <details
                    v-for="(q, i) in sorular"
                    :key="q.s"
                    class="group px-6 py-5"
                    :open="i === 0"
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
                    <p class="mt-3 leading-relaxed text-muted-foreground">
                        {{ q.c }}
                    </p>
                </details>
            </div>
            <div
                class="mt-10 rounded-[24px] bg-sis p-8 text-center dark:bg-gece-2"
            >
                <h2 class="text-2xl font-bold">Cevabını bulamadın mı?</h2>
                <p class="mt-2 text-muted-foreground">
                    Formu doldur, seni arayalım.
                </p>
                <Link href="/teklif-al" class="dugme-ana mt-5">Bize ulaş</Link>
            </div>
        </section>
    </VitrinLayout>
</template>
