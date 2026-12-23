<script setup lang="ts">
defineProps<{ etiket: string; baslik: string; aciklama?: string }>();
</script>

<template>
    <section class="relative overflow-hidden border-b border-border">
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-32 right-0 size-[420px] rounded-full bg-menekse/12 blur-3xl dark:bg-menekse/20"
        />
        <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
            <p class="ust-etiket">{{ etiket }}</p>
            <h1
                class="mt-4 max-w-4xl text-4xl leading-[1.05] font-bold sm:text-6xl"
            >
                {{ baslik }}
            </h1>
            <p
                v-if="aciklama"
                class="mt-5 max-w-2xl text-lg text-muted-foreground"
            >
                {{ aciklama }}
            </p>
            <slot />
        </div>
    </section>
</template>
