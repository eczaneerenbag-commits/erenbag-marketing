<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import Marka from '@/components/marka/Marka.vue';
import TemaDugmesi from '@/components/vitrin/TemaDugmesi.vue';

const page = usePage();
const acik = ref(false);
watch(
    () => page.url,
    () => (acik.value = false),
);

const menu = [
    { ad: 'Bağbot', href: '/bagbot' },
    { ad: 'Paketler', href: '/paketler' },
    { ad: 'Sektörler', href: '/sektorler' },
    { ad: 'SSS', href: '/sss' },
];
const aktif = (href: string) => page.url.startsWith(href);
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-border/70 bg-background/85 backdrop-blur-md"
    >
        <a
            href="#icerik"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-card focus:px-4 focus:py-2"
            >İçeriğe geç</a
        >
        <div
            class="mx-auto flex h-[72px] max-w-7xl items-center gap-6 px-5 lg:px-8"
        >
            <Link
                href="/"
                class="shrink-0 text-foreground"
                aria-label="Erenbağ Marketing ana sayfa"
            >
                <Marka :boyut="36" />
            </Link>

            <nav
                class="hidden items-center gap-1 md:flex"
                aria-label="Ana menü"
            >
                <Link
                    v-for="m in menu"
                    :key="m.href"
                    :href="m.href"
                    :class="[
                        'rounded-full px-4 py-2 text-sm font-medium transition',
                        aktif(m.href)
                            ? 'bg-muted text-foreground'
                            : 'text-muted-foreground hover:text-foreground',
                    ]"
                >
                    {{ m.ad }}
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-2">
                <TemaDugmesi />
                <Link
                    v-if="page.props.auth.user"
                    href="/panel"
                    class="dugme-cizgi hidden sm:inline-flex"
                    >Panelim</Link
                >
                <Link
                    v-else
                    href="/login"
                    class="dugme-cizgi hidden sm:inline-flex"
                    >Giriş</Link
                >
                <Link
                    href="/ucretsiz-analiz"
                    class="dugme-mercan hidden sm:inline-flex"
                    >Ücretsiz analiz</Link
                >
                <button
                    type="button"
                    class="inline-flex size-10 items-center justify-center rounded-full border border-border md:hidden"
                    :aria-expanded="acik"
                    aria-controls="mobil-menu"
                    aria-label="Menü"
                    @click="acik = !acik"
                >
                    <X v-if="acik" class="size-5" />
                    <Menu v-else class="size-5" />
                </button>
            </div>
        </div>

        <div
            v-if="acik"
            id="mobil-menu"
            class="border-t border-border bg-background px-5 pb-6 md:hidden"
        >
            <nav class="flex flex-col py-3" aria-label="Mobil menü">
                <Link
                    v-for="m in menu"
                    :key="m.href"
                    :href="m.href"
                    class="border-b border-border/60 py-3.5 font-display text-lg font-medium"
                    >{{ m.ad }}</Link
                >
            </nav>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <Link
                    :href="page.props.auth.user ? '/panel' : '/login'"
                    class="dugme-cizgi"
                    >{{ page.props.auth.user ? 'Panelim' : 'Giriş' }}</Link
                >
                <Link href="/ucretsiz-analiz" class="dugme-mercan"
                    >Ücretsiz analiz</Link
                >
            </div>
        </div>
    </header>
</template>
