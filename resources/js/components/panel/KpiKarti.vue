<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    etiket: string;
    deger: string | number;
    degisim?: number | null;
    ek?: string;
}>();
const yon = computed(() =>
    props.degisim == null ? null : props.degisim >= 0 ? 'artis' : 'azalis',
);
</script>

<template>
    <div class="kart p-5">
        <p class="text-sm text-muted-foreground">{{ etiket }}</p>
        <p class="mt-2 font-display text-3xl font-bold tabular-nums">
            {{ deger
            }}<span
                v-if="ek"
                class="ml-1 text-base font-medium text-muted-foreground"
                >{{ ek }}</span
            >
        </p>
        <p
            v-if="yon"
            :class="[
                'mt-1 text-xs font-semibold',
                yon === 'artis' ? 'text-basari-yazi' : 'text-vurgu-yazi',
            ]"
        >
            {{ yon === 'artis' ? '▲' : '▼' }} %{{ Math.abs(degisim!) }}
            <span class="font-normal text-muted-foreground"
                >önceki döneme göre</span
            >
        </p>
        <slot />
    </div>
</template>
