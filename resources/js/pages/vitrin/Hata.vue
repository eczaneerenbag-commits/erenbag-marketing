<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import VitrinLayout from '@/layouts/VitrinLayout.vue';

const props = defineProps<{ durum: number }>();
const metin = computed(
    () =>
        ({
            404: [
                'Sayfa bulunamadı',
                'Aradığın sayfa taşınmış ya da hiç olmamış olabilir.',
            ],
            403: [
                'Bu sayfaya erişimin yok',
                'Bu işlem için yetkin bulunmuyor.',
            ],
            419: [
                'Sayfanın süresi doldu',
                'Güvenlik için sayfayı yenileyip tekrar dene.',
            ],
            429: [
                'Biraz yavaşlayalım',
                'Çok fazla istek geldi; birkaç dakika sonra tekrar dene.',
            ],
            500: [
                'Bir şeyler ters gitti',
                'Ekibimize haber gitti. Birazdan tekrar dene.',
            ],
            503: [
                'Kısa bir bakımdayız',
                'Birkaç dakika içinde geri döneceğiz.',
            ],
        })[props.durum] ?? ['Bir hata oluştu', 'Lütfen tekrar dene.'],
);
</script>

<template>
    <VitrinLayout :baslik="metin[0]">
        <section
            class="mx-auto flex max-w-2xl flex-col items-center px-5 py-24 text-center"
        >
            <BagbotIkon :boyut="110" />
            <p
                class="mt-6 font-display text-6xl font-bold text-menekse dark:text-menekse-acik"
            >
                {{ durum }}
            </p>
            <h1 class="mt-3 text-3xl font-bold">{{ metin[0] }}</h1>
            <p class="mt-3 text-muted-foreground">{{ metin[1] }}</p>
            <div class="mt-8 flex gap-3">
                <Link href="/" class="dugme-ana">Ana sayfa</Link
                ><Link href="/teklif-al" class="dugme-cizgi">Bize ulaş</Link>
            </div>
        </section>
    </VitrinLayout>
</template>
