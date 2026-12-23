<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import VitrinLayout from '@/layouts/VitrinLayout.vue';

defineProps<{
    slug: string;
    metin: {
        baslik: string;
        surum: number;
        taslak: boolean;
        yururluk: string;
        icerik: string;
    } | null;
    liste: { slug: string; baslik: string }[];
}>();
</script>

<template>
    <VitrinLayout :baslik="metin?.baslik ?? 'Yasal bilgiler'">
        <section
            class="mx-auto grid max-w-6xl gap-10 px-5 py-14 lg:grid-cols-[240px_1fr] lg:px-8"
        >
            <nav
                aria-label="Yasal metinler"
                class="lg:sticky lg:top-24 lg:self-start"
            >
                <ul class="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
                    <li v-for="l in liste" :key="l.slug">
                        <Link
                            :href="`/yasal/${l.slug}`"
                            :class="[
                                'block rounded-xl px-3 py-2 text-sm transition',
                                l.slug === slug
                                    ? 'bg-muted font-semibold'
                                    : 'text-muted-foreground hover:text-foreground',
                            ]"
                            >{{ l.baslik }}</Link
                        >
                    </li>
                </ul>
            </nav>
            <article>
                <template v-if="metin">
                    <p
                        v-if="metin.taslak"
                        class="mb-6 rounded-2xl bg-uyari-zemin px-4 py-3 text-sm text-uyari-yazi"
                    >
                        Bu metin taslaktır; hukuki inceleme sonrası
                        yayınlanacaktır.
                    </p>
                    <h1 class="text-4xl font-bold">{{ metin.baslik }}</h1>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Sürüm {{ metin.surum }} · Yürürlük {{ metin.yururluk }}
                    </p>
                    <div class="yasal-metin mt-8" v-html="metin.icerik" />
                </template>
                <p v-else class="text-muted-foreground">
                    Bu metin henüz yayınlanmadı.
                </p>
            </article>
        </section>
    </VitrinLayout>
</template>

<style scoped>
.yasal-metin :deep(h2) {
    margin-top: 2rem;
    font-size: 1.35rem;
    font-weight: 700;
}
.yasal-metin :deep(p),
.yasal-metin :deep(li) {
    margin-top: 0.75rem;
    line-height: 1.7;
    color: var(--muted-foreground);
}
.yasal-metin :deep(ul) {
    list-style: disc;
    padding-left: 1.25rem;
}
.yasal-metin :deep(a) {
    color: var(--primary);
    text-decoration: underline;
}
.yasal-metin :deep(strong) {
    color: var(--foreground);
}
.yasal-metin :deep(table) {
    margin-top: 1rem;
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}
.yasal-metin :deep(th),
.yasal-metin :deep(td) {
    border: 1px solid var(--border);
    padding: 0.6rem 0.8rem;
    text-align: left;
}
.yasal-metin :deep(mark) {
    background: var(--uyari-zemin);
    color: var(--uyari-yazi);
    padding: 0 0.25rem;
    border-radius: 4px;
}
</style>
