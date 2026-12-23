<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Marka from '@/components/marka/Marka.vue';

const page = usePage();
const f = computed(
    () => page.props.site?.firma ?? { unvan: 'Erenbağ Marketing' },
);
const yil = new Date().getFullYear();
</script>

<template>
    <footer class="bg-gece text-[#c9c6e6]">
        <div
            class="mx-auto grid max-w-7xl gap-10 px-5 py-14 md:grid-cols-[1.4fr_1fr_1fr_1.2fr] lg:px-8"
        >
            <div>
                <span class="text-white"><Marka :boyut="40" /></span>
                <p class="mt-5 max-w-xs text-sm leading-relaxed">
                    Yerel işletmeler için Google profil yönetimi. Bağbot izler,
                    Sandıklı’daki ekibimiz sahiplenir.
                </p>
            </div>
            <div>
                <h2 class="font-display text-sm font-semibold text-white">
                    Hizmet
                </h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>
                        <Link href="/bagbot" class="hover:text-white"
                            >Bağbot nasıl çalışır?</Link
                        >
                    </li>
                    <li>
                        <Link href="/paketler" class="hover:text-white"
                            >Paketler</Link
                        >
                    </li>
                    <li>
                        <Link href="/sektorler" class="hover:text-white"
                            >Sektörler</Link
                        >
                    </li>
                    <li>
                        <Link href="/sss" class="hover:text-white"
                            >Sıkça sorulanlar</Link
                        >
                    </li>
                </ul>
            </div>
            <div>
                <h2 class="font-display text-sm font-semibold text-white">
                    Yasal
                </h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>
                        <Link href="/yasal/kvkk" class="hover:text-white"
                            >KVKK aydınlatma</Link
                        >
                    </li>
                    <li>
                        <Link href="/yasal/gizlilik" class="hover:text-white"
                            >Gizlilik</Link
                        >
                    </li>
                    <li>
                        <Link href="/yasal/cerez" class="hover:text-white"
                            >Çerezler</Link
                        >
                    </li>
                    <li>
                        <Link
                            href="/yasal/hizmet-sozlesmesi"
                            class="hover:text-white"
                            >Hizmet sözleşmesi</Link
                        >
                    </li>
                </ul>
            </div>
            <div>
                <h2 class="font-display text-sm font-semibold text-white">
                    İletişim
                </h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li v-if="f.telefon">
                        <a
                            :href="`tel:${f.telefon.replace(/\s/g, '')}`"
                            class="hover:text-white"
                            >{{ f.telefon }}</a
                        >
                    </li>
                    <li v-if="f.eposta">
                        <a
                            :href="`mailto:${f.eposta}`"
                            class="hover:text-white"
                            >{{ f.eposta }}</a
                        >
                    </li>
                    <li v-if="f.instagram">
                        <a
                            :href="`https://instagram.com/${f.instagram}`"
                            target="_blank"
                            rel="noopener"
                            class="hover:text-white"
                            >@{{ f.instagram }}</a
                        >
                    </li>
                    <li>
                        {{
                            [f.adres, f.ilce, f.il]
                                .filter(Boolean)
                                .join(', ') || 'Sandıklı, Afyonkarahisar'
                        }}
                    </li>
                    <li v-if="f.calisma_saatleri" class="text-[#9f9cc4]">
                        {{ f.calisma_saatleri }}
                    </li>
                </ul>
                <Link href="/teklif-al" class="dugme-mercan mt-5"
                    >Teklif alın</Link
                >
            </div>
        </div>
        <div class="border-t border-white/10">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-xs text-[#9f9cc4] sm:flex-row sm:justify-between lg:px-8"
            >
                <span>© {{ yil }} {{ f.unvan }}</span>
                <span
                    >Erenbağ Marketing, Google ile bağlantılı ya da Google
                    tarafından onaylanmış değildir.</span
                >
            </div>
        </div>
    </footer>
</template>
