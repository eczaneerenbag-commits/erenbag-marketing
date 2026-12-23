<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MailOpen } from '@lucide/vue';

defineProps<{
    davetler: { kod: string; isletme: string; davet_eden: string }[];
}>();
</script>

<template>
    <div
        v-for="d in davetler"
        :key="d.kod"
        class="flex flex-col gap-3 rounded-[var(--radius)] border border-primary/30 bg-primary/5 p-4 text-left sm:flex-row sm:items-center"
    >
        <MailOpen class="size-5 shrink-0 text-primary" />
        <p class="flex-1 text-sm">
            <b>{{ d.isletme }}</b> seni paneline davet etti{{
                d.davet_eden ? ` (${d.davet_eden})` : ''
            }}.
        </p>
        <div class="flex gap-2">
            <button
                type="button"
                class="dugme-ana px-4 py-2"
                @click="router.post(`/invitations/${d.kod}/accept`)"
            >
                Kabul et
            </button>
            <button
                type="button"
                class="dugme-cizgi px-4 py-2"
                @click="router.delete(`/invitations/${d.kod}`)"
            >
                Reddet
            </button>
        </div>
    </div>
</template>
