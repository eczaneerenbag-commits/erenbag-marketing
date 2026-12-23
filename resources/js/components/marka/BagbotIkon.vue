<script setup lang="ts">
// Bağbot: harita iğnesi antenli, kontrol işaretli gözlü bot. viewBox 64×64
withDefaults(defineProps<{ boyut?: number | string; baslik?: string }>(), {
    boyut: 40,
    baslik: 'Bağbot',
});
</script>

<template>
    <svg
        :width="boyut"
        :height="boyut"
        viewBox="0 0 64 64"
        role="img"
        :aria-label="baslik"
        class="shrink-0"
    >
        <path
            d="M32 4.5c-3.6 0-6.5 2.8-6.5 6.3 0 4.6 6.5 10.2 6.5 10.2s6.5-5.6 6.5-10.2c0-3.5-2.9-6.3-6.5-6.3Z"
            fill="#FF7759"
        />
        <circle cx="32" cy="10.8" r="2.3" fill="#16142E" />
        <rect x="5" y="33" width="6" height="12" rx="3" fill="#4B3FD6" />
        <rect x="53" y="33" width="6" height="12" rx="3" fill="#4B3FD6" />
        <rect x="9" y="21" width="46" height="38" rx="14" fill="#6C5CFF" />
        <rect x="15" y="29" width="34" height="18" rx="9" fill="#16142E" />
        <circle cx="25" cy="38" r="3.6" fill="#fff" class="bagbot-goz" />
        <path
            d="M35.5 38.2l2.6 2.6 5-5.2"
            stroke="#FF7759"
            stroke-width="3"
            fill="none"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</template>
