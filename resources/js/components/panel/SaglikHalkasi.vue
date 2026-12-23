<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ puan: number }>();
const r = 52;
const cevre = 2 * Math.PI * r;
const renk = computed(() =>
    props.puan >= 80
        ? 'var(--chart-1)'
        : props.puan >= 50
          ? 'var(--chart-4)'
          : 'var(--chart-2)',
);
</script>

<template>
    <div
        class="relative size-36"
        role="meter"
        :aria-valuenow="puan"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="Profil sağlığı"
    >
        <svg viewBox="0 0 120 120" class="size-full -rotate-90">
            <circle
                cx="60"
                cy="60"
                :r="r"
                fill="none"
                stroke="var(--muted)"
                stroke-width="10"
            />
            <circle
                cx="60"
                cy="60"
                :r="r"
                fill="none"
                :stroke="renk"
                stroke-width="10"
                stroke-linecap="round"
                :stroke-dasharray="cevre"
                :stroke-dashoffset="cevre * (1 - puan / 100)"
                class="transition-[stroke-dashoffset] duration-700"
            />
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center">
            <span class="font-display text-4xl font-bold">{{ puan }}</span>
            <span class="text-xs text-muted-foreground">/ 100</span>
        </div>
    </div>
</template>
