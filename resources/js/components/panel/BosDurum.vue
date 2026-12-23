<script setup lang="ts">
import BagbotIkon from '@/components/marka/BagbotIkon.vue';

defineProps<{ baslik: string; metin?: string }>();
</script>

<template>
    <div class="flex flex-col items-center kart px-6 py-14 text-center">
        <BagbotIkon :boyut="64" />
        <h3 class="mt-4 text-lg font-bold">{{ baslik }}</h3>
        <p v-if="metin" class="mt-1 max-w-md text-sm text-muted-foreground">
            {{ metin }}
        </p>
        <div v-if="$slots.default" class="mt-5"><slot /></div>
    </div>
</template>
