<script setup lang="ts">
import BagbotIkon from '@/components/marka/BagbotIkon.vue';

defineOptions({ inheritAttrs: false });
</script>

<template>
    <BagbotIkon :boyut="40" v-bind="$attrs" />
</template>
