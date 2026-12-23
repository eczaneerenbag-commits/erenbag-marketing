<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Check, CircleDashed } from '@lucide/vue';
import { computed } from 'vue';
import BagbotIkon from '@/components/marka/BagbotIkon.vue';
import BosDurum from '@/components/panel/BosDurum.vue';
import Davetler from '@/components/panel/Davetler.vue';
import CizgiGrafik from '@/components/panel/CizgiGrafik.vue';
import GoogleUyarisi from '@/components/panel/GoogleUyarisi.vue';
import KpiKarti from '@/components/panel/KpiKarti.vue';
import SaglikHalkasi from '@/components/panel/SaglikHalkasi.vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';
import YorumKarti from '@/components/panel/YorumKarti.vue';
import type {
    DonemOzeti,
    GoogleOzet,
    ProfilSagligi,
    YorumKaydi,
} from '@/types/bagbot';

const props = defineProps<{
    ozet: DonemOzeti;
    saglik: ProfilSagligi;
    google: GoogleOzet;
    bekleyenYorumlar: YorumKaydi[];
    bekleyenSayilari: { yorum: number; icerik: number };
    gunluk: { etiket: string; kim: string; zaman: string }[];
    davetler: { kod: string; isletme: string; davet_eden: string }[];
}>();

const page = usePage();
const ad = computed(() => (page.props.auth.user?.name ?? '').split(' ')[0]);
const selam = computed(() => {
    const s = new Date().getHours();
    return s < 6
        ? 'İyi geceler'
        : s < 12
          ? 'Günaydın'
          : s < 18
            ? 'İyi günler'
            : 'İyi akşamlar';
});
const seri = computed(() =>
    props.ozet.gunluk.map((g) => ({ etiket: g.tarih, deger: g.goruntulenme })),
);
const p = computed(() => props.ozet.performans);
</script>

<template>
    <div class="flex flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            :baslik="`${selam}, ${ad}`"
            :aciklama="`Son 7 gün · ${ozet.donem.baslangic} – ${ozet.donem.bitis}`"
        >
            <Link href="/panel/raporlar" class="dugme-cizgi"
                >Ayrıntılı rapor</Link
            >
        </SayfaUst>

        <Davetler :davetler="davetler" />
        <GoogleUyarisi :google="google" />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <KpiKarti
                etiket="Genel puan"
                :deger="
                    ozet.yorum.genel_puan
                        ? ozet.yorum.genel_puan.toLocaleString('tr-TR')
                        : '—'
                "
                ek="★"
            >
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ ozet.yorum.toplam }} yorum · yanıt oranı %{{
                        ozet.yorum.yanit_orani
                    }}
                </p>
            </KpiKarti>
            <KpiKarti
                etiket="Görüntülenme"
                :deger="p.goruntulenme.deger.toLocaleString('tr-TR')"
                :degisim="p.goruntulenme.degisim"
            />
            <KpiKarti
                etiket="Arama + yol tarifi"
                :deger="(p.arama.deger + p.yol.deger).toLocaleString('tr-TR')"
                :degisim="null"
            >
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ p.arama.deger }} arama · {{ p.yol.deger }} yol tarifi
                </p>
            </KpiKarti>
            <KpiKarti etiket="Bu hafta yeni yorum" :deger="ozet.yorum.yeni">
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ ozet.yorum.kotu }} tanesi 3★ ve altı · stant
                    {{ ozet.stand }} tarama
                </p>
            </KpiKarti>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
            <section class="flex flex-col gap-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold">Onayını bekleyenler</h2>
                    <Link
                        v-if="bekleyenSayilari.yorum > 3"
                        href="/panel/yorumlar?durum=onay_bekliyor"
                        class="text-sm font-semibold text-primary"
                        >Tümü ({{ bekleyenSayilari.yorum }}) →</Link
                    >
                </div>
                <YorumKarti
                    v-for="y in bekleyenYorumlar"
                    :key="y.id"
                    :yorum="y"
                    :onaylayabilir="!!page.props.isletme?.onaylayabilir"
                />
                <BosDurum
                    v-if="!bekleyenYorumlar.length"
                    baslik="Bekleyen yanıt yok"
                    metin="Tüm yorumlar yanıtlanmış. Yeni yorum geldiğinde Bağbot taslağı hazırlayıp sana e-posta gönderir."
                />
                <Link
                    v-if="bekleyenSayilari.icerik"
                    href="/panel/icerik"
                    class="flex items-center gap-3 kart p-4 transition hover:bg-muted"
                >
                    <span
                        class="flex size-9 items-center justify-center rounded-full bg-uyari-zemin font-display font-bold text-uyari-yazi"
                        >{{ bekleyenSayilari.icerik }}</span
                    >
                    <span class="flex-1 font-medium"
                        >Ekibimizin hazırladığı içerik onayını bekliyor</span
                    ><ArrowRight class="size-4" />
                </Link>

                <div class="kart p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-lg font-bold">
                            Profil görüntülenmesi
                        </h2>
                        <span class="text-xs text-muted-foreground"
                            >günlük · Google’dan ~2 gün gecikmeli</span
                        >
                    </div>
                    <CizgiGrafik
                        v-if="seri.length"
                        class="mt-4"
                        :seri="seri"
                        ad="görüntülenme"
                    />
                    <p
                        v-else
                        class="py-10 text-center text-sm text-muted-foreground"
                    >
                        Google bağlandıktan sonra burada görünecek.
                    </p>
                </div>
            </section>

            <aside class="flex flex-col gap-6">
                <div class="kart p-5">
                    <h2 class="font-display text-lg font-bold">
                        Profil sağlığı
                    </h2>
                    <div class="mt-4 flex items-center gap-5">
                        <SaglikHalkasi :puan="saglik.puan" />
                        <ul class="flex-1 space-y-2 text-sm">
                            <li
                                v-for="m in saglik.maddeler"
                                :key="m.ad"
                                class="flex gap-2"
                                :title="m.tamam ? '' : m.oneri"
                            >
                                <Check
                                    v-if="m.tamam"
                                    class="mt-0.5 size-4 shrink-0 text-basari-yazi"
                                />
                                <CircleDashed
                                    v-else
                                    class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                />
                                <span
                                    :class="
                                        m.tamam ? '' : 'text-muted-foreground'
                                    "
                                    >{{ m.ad }}</span
                                >
                            </li>
                        </ul>
                    </div>
                    <p
                        v-if="saglik.maddeler.find((m) => !m.tamam)"
                        class="mt-4 rounded-xl bg-muted px-3 py-2 text-sm"
                    >
                        <b>Öneri:</b>
                        {{ saglik.maddeler.find((m) => !m.tamam)!.oneri }}
                    </p>
                </div>

                <div class="rounded-[var(--radius)] bg-gece p-5 text-white">
                    <div class="flex items-center gap-3">
                        <BagbotIkon :boyut="34" />
                        <h2 class="font-display text-lg font-bold">
                            Bağbot’un günlüğü
                        </h2>
                    </div>
                    <ul v-if="gunluk.length" class="mt-4 space-y-3 text-sm">
                        <li
                            v-for="(g, i) in gunluk"
                            :key="i"
                            class="flex gap-3"
                        >
                            <Check class="mt-0.5 size-4 shrink-0 text-mercan" />
                            <span class="flex-1 text-[#c9c6e6]"
                                ><b class="text-white">{{ g.etiket }}</b> ·
                                {{ g.kim }}</span
                            >
                            <span class="shrink-0 text-xs text-[#9f9cc4]">{{
                                g.zaman
                            }}</span>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-[#c9c6e6]">
                        Bağbot çalışmaya başladığında yaptığı her iş burada
                        listelenir.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</template>
