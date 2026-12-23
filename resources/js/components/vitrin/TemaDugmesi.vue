<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const sira = ['light', 'dark', 'system'] as const;
const etiket = {
    light: 'Açık tema',
    dark: 'Koyu tema',
    system: 'Sistem teması',
};
const ikon = computed(
    () => ({ light: Sun, dark: Moon, system: Monitor })[appearance.value],
);

function degistir() {
    const i = sira.indexOf(appearance.value as (typeof sira)[number]);
    updateAppearance(sira[(i + 1) % sira.length]);
}
</script>

<template>
    <button
        type="button"
        class="inline-flex size-10 items-center justify-center rounded-full border border-border bg-card text-foreground transition hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        :aria-label="`${etiket[appearance]} · değiştir`"
        :title="etiket[appearance]"
        @click="degistir"
    >
        <component :is="ikon" class="size-[18px]" />
    </button>
</template>
