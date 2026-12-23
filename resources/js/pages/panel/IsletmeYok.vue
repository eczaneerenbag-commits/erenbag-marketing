<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import Davetler from '@/components/panel/Davetler.vue';

defineProps<{
    davetler: { kod: string; isletme: string; davet_eden: string }[];
}>();
</script>

<template>
    <Head title="İşletme bekleniyor" />
    <div
        class="flex flex-1 flex-col items-center justify-center p-6 text-center"
    >
        <BagbotIkon :boyut="96" />
        <h1 class="mt-6 text-3xl font-bold">
            Hesabın hazır, işletmen bekleniyor
        </h1>
        <p class="mt-3 max-w-md text-muted-foreground">
            Bu hesaba henüz bir işletme bağlanmamış. Ekibimiz işletmeni
            tanımladığında Bağbot paneli burada açılır. Bir çalışma arkadaşın
            seni davet ettiyse, davet e-postasındaki bağlantıyı kullan.
        </p>
        <div v-if="davetler.length" class="mt-6 w-full max-w-xl space-y-2">
            <Davetler :davetler="davetler" />
        </div>
        <div class="mt-6 flex gap-3">
            <Link href="/teklif-al" class="dugme-ana">Bize ulaş</Link
            ><Link href="/" class="dugme-cizgi">Siteye dön</Link>
        </div>
    </div>
</template>
