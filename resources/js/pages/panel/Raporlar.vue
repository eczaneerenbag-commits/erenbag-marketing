<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { computed } from 'vue';
import CizgiGrafik from '@/components/panel/CizgiGrafik.vue';
import KpiKarti from '@/components/panel/KpiKarti.vue';
import SaglikHalkasi from '@/components/panel/SaglikHalkasi.vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';
import type { DonemOzeti, ProfilSagligi } from '@/types/bagbot';

const props = defineProps<{
    ozet: DonemOzeti;
    saglik: ProfilSagligi;
    donem: string;
    donemler: Record<string, string>;
    puanDagilimi: { puan: number; adet: number }[];
    standlar: { etiket: string; tarama_sayisi: number; hedef_turu: string }[];
}>();

const p = computed(() => props.ozet.performans);
const goruntulenme = computed(() =>
    props.ozet.gunluk.map((g) => ({ etiket: g.tarih, deger: g.goruntulenme })),
);
const etkilesim = computed(() =>
    props.ozet.gunluk.map((g) => ({ etiket: g.tarih, deger: g.etkilesim })),
);
const enCok = computed(() =>
    Math.max(1, ...props.puanDagilimi.map((d) => d.adet)),
);
const tl = (n: number) => n.toLocaleString('tr-TR');
</script>

<template>
    <div class="flex flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="Raporlar"
            :aciklama="`${ozet.donem.baslangic} – ${ozet.donem.bitis} · Google verileri ~2 gün gecikmeli gelir`"
        >
            <label class="sr-only" for="donem">Dönem</label>
            <select
                id="donem"
                :value="donem"
                class="alan w-40"
                @change="
                    router.get(
                        '/panel/raporlar',
                        { donem: ($event.target as HTMLSelectElement).value },
                        { preserveScroll: true },
                    )
                "
            >
                <option v-for="(a, k) in donemler" :key="k" :value="k">
                    {{ a }}
                </option>
            </select>
            <a :href="`/panel/raporlar/pdf?donem=${donem}`" class="dugme-ana"
                ><Download class="size-4" /> PDF indir</a
            >
        </SayfaUst>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <KpiKarti
                etiket="Görüntülenme"
                :deger="tl(p.goruntulenme.deger)"
                :degisim="p.goruntulenme.degisim"
            />
            <KpiKarti
                etiket="Telefon araması"
                :deger="tl(p.arama.deger)"
                :degisim="p.arama.degisim"
            />
            <KpiKarti
                etiket="Yol tarifi"
                :deger="tl(p.yol.deger)"
                :degisim="p.yol.degisim"
            />
            <KpiKarti
                etiket="Web tıklaması"
                :deger="tl(p.web.deger)"
                :degisim="p.web.degisim"
            />
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="kart p-5">
                <h2 class="font-display text-lg font-bold">
                    Görüntülenme (arama + harita)
                </h2>
                <CizgiGrafik
                    v-if="goruntulenme.length"
                    class="mt-4"
                    :seri="goruntulenme"
                    ad="görüntülenme"
                />
                <p
                    v-else
                    class="py-12 text-center text-sm text-muted-foreground"
                >
                    Bu dönem için veri yok.
                </p>
            </section>
            <section class="kart p-5">
                <h2 class="font-display text-lg font-bold">
                    Etkileşim (arama, yol tarifi, web)
                </h2>
                <CizgiGrafik
                    v-if="etkilesim.length"
                    class="mt-4"
                    :seri="etkilesim"
                    ad="etkileşim"
                    tur="cubuk"
                />
                <p
                    v-else
                    class="py-12 text-center text-sm text-muted-foreground"
                >
                    Bu dönem için veri yok.
                </p>
            </section>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="kart p-5">
                <h2 class="font-display text-lg font-bold">Yorumlar</h2>
                <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-2xl bg-muted p-3">
                        <p class="font-display text-2xl font-bold">
                            {{ ozet.yorum.yeni }}
                        </p>
                        <p class="text-xs text-muted-foreground">yeni yorum</p>
                    </div>
                    <div class="rounded-2xl bg-muted p-3">
                        <p class="font-display text-2xl font-bold">
                            {{
                                ozet.yorum.ortalama
                                    ? ozet.yorum.ortalama.toLocaleString(
                                          'tr-TR',
                                      )
                                    : '—'
                            }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            dönem ortalaması
                        </p>
                    </div>
                    <div class="rounded-2xl bg-muted p-3">
                        <p class="font-display text-2xl font-bold">
                            %{{ ozet.yorum.yanit_orani }}
                        </p>
                        <p class="text-xs text-muted-foreground">yanıt oranı</p>
                    </div>
                </div>
                <ul
                    class="mt-5 space-y-2"
                    aria-label="Puan dağılımı (tüm zamanlar)"
                >
                    <li
                        v-for="d in puanDagilimi"
                        :key="d.puan"
                        class="flex items-center gap-3 text-sm"
                    >
                        <span class="w-8 shrink-0 tabular-nums"
                            >{{ d.puan }}★</span
                        >
                        <span
                            class="h-2.5 flex-1 overflow-hidden rounded-full bg-muted"
                            ><span
                                class="block h-full rounded-full"
                                :style="{
                                    width: `${(d.adet / enCok) * 100}%`,
                                    background:
                                        d.puan <= 3
                                            ? 'var(--chart-2)'
                                            : 'var(--chart-1)',
                                }"
                        /></span>
                        <span
                            class="w-8 shrink-0 text-right text-muted-foreground tabular-nums"
                            >{{ d.adet }}</span
                        >
                    </li>
                </ul>
            </section>
            <section class="kart p-5">
                <h2 class="font-display text-lg font-bold">
                    İçerik ve standlar
                </h2>
                <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-2xl bg-muted p-3">
                        <p class="font-display text-2xl font-bold">
                            {{ ozet.icerik.gonderi }}
                        </p>
                        <p class="text-xs text-muted-foreground">gönderi</p>
                    </div>
                    <div class="rounded-2xl bg-muted p-3">
                        <p class="font-display text-2xl font-bold">
                            {{ ozet.icerik.fotograf }}
                        </p>
                        <p class="text-xs text-muted-foreground">fotoğraf</p>
                    </div>
                    <div class="rounded-2xl bg-muted p-3">
                        <p class="font-display text-2xl font-bold">
                            {{ ozet.stand }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            stant taraması
                        </p>
                    </div>
                </div>
                <ul
                    v-if="standlar.length"
                    class="mt-5 divide-y divide-border text-sm"
                >
                    <li
                        v-for="s in standlar"
                        :key="s.etiket"
                        class="flex justify-between py-2.5"
                    >
                        <span>{{ s.etiket }}</span
                        ><span class="text-muted-foreground tabular-nums"
                            >{{ s.tarama_sayisi }} tarama (toplam)</span
                        >
                    </li>
                </ul>
            </section>
            <section class="kart p-5">
                <h2 class="font-display text-lg font-bold">Profil sağlığı</h2>
                <div class="mt-4 flex justify-center">
                    <SaglikHalkasi :puan="saglik.puan" />
                </div>
                <ul class="mt-4 space-y-2 text-sm">
                    <li
                        v-for="m in saglik.maddeler.filter((x) => !x.tamam)"
                        :key="m.ad"
                        class="rounded-xl bg-muted px-3 py-2"
                    >
                        <b>{{ m.ad }}:</b> {{ m.oneri }}
                    </li>
                    <li
                        v-if="saglik.maddeler.every((x) => x.tamam)"
                        class="rounded-xl bg-basari-zemin px-3 py-2 text-basari-yazi"
                    >
                        Tebrikler, tüm maddeler tamam.
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
