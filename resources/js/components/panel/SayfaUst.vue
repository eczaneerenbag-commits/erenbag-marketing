<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ baslik: string; aciklama?: string }>();
</script>

<template>
    <Head :title="baslik" />
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
        <div>
            <h1 class="text-3xl font-bold">{{ baslik }}</h1>
            <p v-if="aciklama" class="mt-1 text-muted-foreground">
                {{ aciklama }}
            </p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap gap-2"><slot /></div>
    </div>
</template>
