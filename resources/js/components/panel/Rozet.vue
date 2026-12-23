<script setup lang="ts">
const props = defineProps<{ durum: string; etiket: string }>();
const renk: Record<string, string> = {
    onay_bekliyor: 'bg-uyari-zemin text-uyari-yazi',
    yeni: 'bg-muted text-muted-foreground',
    ekipte: 'bg-accent text-accent-foreground',
    yayin_hatasi: 'bg-vurgu text-vurgu-yazi',
    hata: 'bg-vurgu text-vurgu-yazi',
    yanitlandi: 'bg-basari-zemin text-basari-yazi',
    yayinlandi: 'bg-basari-zemin text-basari-yazi',
    planlandi: 'bg-accent text-accent-foreground',
    aktif: 'bg-basari-zemin text-basari-yazi',
    odendi: 'bg-basari-zemin text-basari-yazi',
    bekliyor: 'bg-uyari-zemin text-uyari-yazi',
    odeme_bekliyor: 'bg-uyari-zemin text-uyari-yazi',
    gecikti: 'bg-vurgu text-vurgu-yazi',
    gecikmede: 'bg-vurgu text-vurgu-yazi',
    iptal: 'bg-muted text-muted-foreground',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap',
            renk[props.durum] ?? 'bg-muted text-muted-foreground',
        ]"
        >{{ etiket }}</span
    >
</template>
