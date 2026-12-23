<script setup lang="ts">
// Giriş ve şifre sayfaları: solda Bağbot tanıtımı, sağda form. Açık ve koyu temayla.
import { Link } from '@inertiajs/vue3';
import { BellRing, KeyRound, PenLine, ShieldCheck } from '@lucide/vue';
import { Toaster } from '@/components/ui/sonner';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import Marka from '@/components/marka/Marka.vue';
import TemaDugmesi from '@/components/vitrin/TemaDugmesi.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
    yan?: boolean;
}>();

const maddeler = [
    {
        ikon: BellRing,
        b: 'Kötü yorumda anında e-posta',
        t: 'Yanıt taslağıyla birlikte; tek tıkla onayla.',
    },
    {
        ikon: PenLine,
        b: 'Onaysız yayın yok',
        t: 'Bağbot hazırlar, son sözü sen söylersin.',
    },
    {
        ikon: KeyRound,
        b: 'Google şifren bizde değil',
        t: 'Bağlantı Google’ın izin ekranıyla kurulur.',
    },
];
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.05fr]">
        <aside
            class="relative hidden flex-col justify-between overflow-hidden bg-gece p-12 text-white lg:flex"
        >
            <div
                aria-hidden="true"
                class="absolute -right-24 -bottom-24 size-[420px] rounded-full bg-menekse/30 blur-3xl"
            />
            <Link href="/" class="relative w-fit"><Marka :boyut="40" /></Link>
            <div class="relative">
                <BagbotIkon :boyut="88" />
                <h2 class="mt-6 max-w-md text-4xl leading-tight font-bold">
                    Google profilin gece gündüz takipte.
                </h2>
                <ul class="mt-8 space-y-5">
                    <li v-for="m in maddeler" :key="m.b" class="flex gap-4">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gece-2 text-mercan"
                            ><component :is="m.ikon" class="size-5"
                        /></span>
                        <span
                            ><b class="block font-display">{{ m.b }}</b
                            ><span class="text-sm text-[#aba8cc]">{{
                                m.t
                            }}</span></span
                        >
                    </li>
                </ul>
            </div>
            <p class="relative flex items-center gap-2 text-xs text-[#9f9cc4]">
                <ShieldCheck class="size-4" /> Bağlantı şifreli; tüm onaylar
                denetim kaydına yazılır.
            </p>
        </aside>

        <main class="flex flex-col px-5 py-6 sm:px-10">
            <div class="flex items-center justify-between">
                <Link href="/" class="lg:invisible"><Marka :boyut="34" /></Link>
                <TemaDugmesi />
            </div>
            <div
                class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10"
            >
                <h1 v-if="title" class="text-3xl font-bold">{{ title }}</h1>
                <p v-if="description" class="mt-2 text-muted-foreground">
                    {{ description }}
                </p>
                <div :class="(title || description) && 'mt-8'"><slot /></div>
            </div>
            <p class="text-center text-xs text-muted-foreground">
                <Link href="/yasal/kvkk" class="underline">KVKK</Link> ·
                <Link href="/yasal/gizlilik" class="underline">Gizlilik</Link> ·
                <Link href="/yasal/kullanim" class="underline"
                    >Kullanım koşulları</Link
                >
            </p>
        </main>
        <Toaster position="top-center" rich-colors />
    </div>
</template>
