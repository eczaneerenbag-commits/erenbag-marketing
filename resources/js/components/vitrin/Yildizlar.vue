<script setup lang="ts">
withDefaults(defineProps<{ puan: number; boyut?: string }>(), {
    boyut: 'text-sm',
});
</script>

<template>
    <span
        :class="['tracking-[2px] whitespace-nowrap', boyut]"
        :aria-label="`${puan} yıldız`"
    >
        <span class="text-yildiz">{{ '★'.repeat(puan) }}</span
        ><span class="text-muted-foreground/40">{{
            '★'.repeat(5 - puan)
        }}</span>
    </span>
</template>
