<script setup lang="ts">
import BagbotIkon from '@/components/marka/BagbotIkon.vue';

withDefaults(defineProps<{ boyut?: number; yazi?: boolean }>(), {
    boyut: 38,
    yazi: true,
});
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <BagbotIkon :boyut="boyut" baslik="Erenbağ Marketing" />
        <span v-if="yazi" class="leading-none">
            <span
                class="block font-display text-[1.35rem] font-bold tracking-tight"
                >erenbağ</span
            >
            <span
                class="mt-0.5 block font-display text-[0.58rem] font-medium tracking-[0.42em] opacity-80"
                >MARKETING</span
            >
        </span>
    </span>
</template>
