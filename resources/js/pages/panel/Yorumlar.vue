<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { RefreshCw, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import BosDurum from '@/components/panel/BosDurum.vue';
import GoogleUyarisi from '@/components/panel/GoogleUyarisi.vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';
import YorumKarti from '@/components/panel/YorumKarti.vue';
import type { GoogleOzet, Sayfalama, YorumKaydi } from '@/types/bagbot';

const props = defineProps<{
    yorumlar: Sayfalama<YorumKaydi>;
    filtre: {
        durum: string;
        puan: string | null;
        ara: string | null;
        yorum: number | null;
    };
    sayilar: {
        acik: number;
        onay_bekliyor: number;
        ekipte: number;
        yanitlandi: number;
    };
    onaylayabilir: boolean;
    google: GoogleOzet;
}>();

const sekmeler = [
    { k: 'acik', ad: 'Yanıt bekleyen', s: () => props.sayilar.acik },
    {
        k: 'onay_bekliyor',
        ad: 'Onay bekliyor',
        s: () => props.sayilar.onay_bekliyor,
    },
    { k: 'ekipte', ad: 'Ekipte', s: () => props.sayilar.ekipte },
    { k: 'yanitlandi', ad: 'Yanıtlandı', s: () => props.sayilar.yanitlandi },
];
const ara = ref(props.filtre.ara ?? '');
const puan = ref(props.filtre.puan ?? '');

function git(degisen: Record<string, string | null>) {
    router.get(
        '/panel/yorumlar',
        {
            durum: props.filtre.durum,
            puan: puan.value || null,
            ara: ara.value || null,
            ...degisen,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
let zaman: ReturnType<typeof setTimeout>;
watch(ara, () => {
    clearTimeout(zaman);
    zaman = setTimeout(() => git({}), 350);
});
const senkronlaniyor = ref(false);
function senkronla() {
    senkronlaniyor.value = true;
    router.post(
        '/panel/yorumlar/senkronla',
        {},
        {
            preserveScroll: true,
            onFinish: () => (senkronlaniyor.value = false),
        },
    );
}
</script>

<template>
    <div class="flex flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="Yorumlar"
            :aciklama="
                google?.son_senkron
                    ? `Son kontrol: ${google.son_senkron}`
                    : 'Bağbot yorumları 5 dakikada bir kontrol eder.'
            "
        >
            <button
                v-if="google?.hazir"
                type="button"
                class="dugme-cizgi"
                :disabled="senkronlaniyor"
                @click="senkronla"
            >
                <RefreshCw
                    :class="['size-4', senkronlaniyor && 'animate-spin']"
                />
                Şimdi kontrol et
            </button>
        </SayfaUst>

        <GoogleUyarisi :google="google" />

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <nav
                class="flex gap-1 overflow-x-auto rounded-full border border-border bg-card p-1"
                aria-label="Yorum durumu"
            >
                <button
                    v-for="s in sekmeler"
                    :key="s.k"
                    type="button"
                    :class="[
                        'shrink-0 rounded-full px-4 py-2 text-sm font-medium transition',
                        filtre.durum === s.k
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:text-foreground',
                    ]"
                    :aria-current="filtre.durum === s.k ? 'page' : undefined"
                    @click="git({ durum: s.k })"
                >
                    {{ s.ad }} <span class="ml-1 opacity-75">{{ s.s() }}</span>
                </button>
            </nav>
            <div class="flex flex-1 gap-2">
                <label class="relative flex-1">
                    <span class="sr-only">Yorumlarda ara</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="ara"
                        type="search"
                        placeholder="Yorum ya da isim ara"
                        class="alan pl-9"
                    />
                </label>
                <label class="sr-only" for="puan">Puan</label>
                <select
                    id="puan"
                    v-model="puan"
                    class="alan w-36"
                    @change="git({})"
                >
                    <option value="">Tüm puanlar</option>
                    <option value="kotu">3★ ve altı</option>
                    <option value="iyi">4–5★</option>
                    <option
                        v-for="n in [5, 4, 3, 2, 1]"
                        :key="n"
                        :value="String(n)"
                    >
                        {{ n }}★
                    </option>
                </select>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            <YorumKarti
                v-for="y in yorumlar.data"
                :key="`${y.id}-${y.durum}-${y.taslak?.id}`"
                :yorum="y"
                :onaylayabilir="onaylayabilir"
                :secili="filtre.yorum === y.id"
            />
            <BosDurum
                v-if="!yorumlar.data.length"
                :baslik="
                    filtre.durum === 'acik'
                        ? 'Yanıt bekleyen yorum yok'
                        : 'Bu filtrede yorum yok'
                "
                metin="Yeni yorum geldiğinde Bağbot taslağı hazırlar, kötü yorumda sana anında e-posta gönderir."
            />
        </div>

        <nav
            v-if="yorumlar.last_page > 1"
            class="flex flex-wrap justify-center gap-1"
            aria-label="Sayfalar"
        >
            <template v-for="l in yorumlar.links" :key="l.label">
                <Link
                    v-if="l.url"
                    :href="l.url"
                    preserve-scroll
                    :class="[
                        'rounded-full px-3.5 py-2 text-sm',
                        l.active
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted',
                    ]"
                    v-html="l.label"
                />
                <span
                    v-else
                    class="px-3.5 py-2 text-sm text-muted-foreground"
                    v-html="l.label"
                />
            </template>
        </nav>
    </div>
</template>
