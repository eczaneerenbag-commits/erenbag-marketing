<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Toaster } from '@/components/ui/sonner';
import VitrinFooter from '@/components/vitrin/VitrinFooter.vue';
import VitrinHeader from '@/components/vitrin/VitrinHeader.vue';
import { onMounted } from 'vue';
import { kaynagiYakala } from '@/lib/kaynak';

defineProps<{ baslik?: string }>();

// Reklam linkiyle gelen ziyaretçinin kaynağını teklif formuna kadar taşı
onMounted(kaynagiYakala);
</script>

<template>
    <Head v-if="baslik" :title="baslik" />
    <div class="flex min-h-screen flex-col">
        <VitrinHeader />
        <main id="icerik" class="flex-1">
            <slot />
        </main>
        <VitrinFooter />
        <Toaster position="top-center" rich-colors />
    </div>
</template>
