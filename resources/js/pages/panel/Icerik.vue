<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Check,
    ImagePlus,
    Megaphone,
    Upload,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import BosDurum from '@/components/panel/BosDurum.vue';
import Rozet from '@/components/panel/Rozet.vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';

type Gonderi = {
    id: number;
    tur: string;
    tur_etiket: string;
    baslik: string | null;
    metin: string;
    gorsel: string | null;
    eylem: string | null;
    planlanan: string | null;
    yayinlandi: string | null;
    durum: string;
    durum_etiket: string;
    hata: string | null;
};
type Foto = {
    id: number;
    url: string;
    kategori: string;
    aciklama: string | null;
    planlanan: string | null;
    yayinlandi: string | null;
    durum: string;
    durum_etiket: string;
    hata: string | null;
};

const props = defineProps<{
    gonderiler: Gonderi[];
    fotograflar: Foto[];
    turler: Record<string, string>;
    eylemler: Record<string, string>;
    kategoriler: Record<string, string>;
    onaylayabilir: boolean;
}>();

const sekme = ref<'gonderi' | 'fotograf'>('gonderi');
const gonderiFormu = ref(false);
const g = useForm({
    tur: 'guncelleme',
    baslik: '',
    metin: '',
    eylem: '',
    eylem_linki: '',
    planlanan_at: '',
    gorsel: null as File | null,
});
const f = useForm({
    dosyalar: [] as File[],
    kategori: 'ic_mekan',
    aciklama: '',
});
const onizleme = computed(() => f.dosyalar.map((d) => URL.createObjectURL(d)));

function gonderiKaydet() {
    g.transform((v) => ({
        ...v,
        eylem: v.eylem || null,
        eylem_linki: v.eylem_linki || null,
        planlanan_at: v.planlanan_at || null,
    })).post('/panel/icerik/gonderi', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            g.reset();
            gonderiFormu.value = false;
        },
    });
}
function fotoSec(e: Event) {
    f.dosyalar = Array.from((e.target as HTMLInputElement).files ?? []).slice(
        0,
        10,
    );
}
function fotoYukle() {
    f.post('/panel/icerik/fotograf', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => f.reset(),
    });
}
function islem(tur: string, id: number, eylem: 'onayla' | 'reddet') {
    if (
        eylem === 'reddet' &&
        !confirm('Bu içerik yayınlanmayacak. Emin misin?')
    )
        return;
    router.post(
        `/panel/icerik/${tur}/${id}/${eylem}`,
        {},
        { preserveScroll: true },
    );
}
const bekleyen = computed(
    () =>
        props.gonderiler.filter((x) => x.durum === 'onay_bekliyor').length +
        props.fotograflar.filter((x) => x.durum === 'onay_bekliyor').length,
);
</script>

<template>
    <div class="flex flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="İçerik"
            aciklama="Google profiline giden gönderi ve fotoğraflar. Onayın olmadan hiçbiri yayınlanmaz."
        >
            <button
                v-if="onaylayabilir"
                type="button"
                class="dugme-ana"
                @click="((sekme = 'gonderi'), (gonderiFormu = !gonderiFormu))"
            >
                <Megaphone class="size-4" /> Yeni gönderi
            </button>
        </SayfaUst>

        <p
            v-if="bekleyen"
            class="rounded-[var(--radius)] bg-uyari-zemin px-4 py-3 text-sm text-uyari-yazi"
        >
            Ekibimizin hazırladığı <b>{{ bekleyen }}</b> içerik onayını
            bekliyor.
        </p>

        <nav
            class="flex w-fit gap-1 rounded-full border border-border bg-card p-1"
        >
            <button
                v-for="s in [
                    ['gonderi', 'Gönderiler'],
                    ['fotograf', 'Fotoğraflar'],
                ]"
                :key="s[0]"
                type="button"
                :class="[
                    'rounded-full px-5 py-2 text-sm font-medium',
                    sekme === s[0]
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground',
                ]"
                @click="sekme = s[0] as 'gonderi' | 'fotograf'"
            >
                {{ s[1] }}
            </button>
        </nav>

        <!-- Gönderiler -->
        <template v-if="sekme === 'gonderi'">
            <form
                v-if="gonderiFormu"
                class="grid gap-4 kart p-5 md:grid-cols-2"
                @submit.prevent="gonderiKaydet"
            >
                <div>
                    <label class="alan-etiket" for="g-tur">Tür</label>
                    <select id="g-tur" v-model="g.tur" class="alan">
                        <option v-for="(a, k) in turler" :key="k" :value="k">
                            {{ a }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="alan-etiket" for="g-baslik"
                        >Başlık
                        {{
                            g.tur === 'guncelleme' ? '(isteğe bağlı)' : ''
                        }}</label
                    >
                    <input
                        id="g-baslik"
                        v-model="g.baslik"
                        class="alan"
                        maxlength="58"
                    />
                </div>
                <div class="md:col-span-2">
                    <label class="alan-etiket" for="g-metin">Metin</label>
                    <textarea
                        id="g-metin"
                        v-model="g.metin"
                        class="min-h-28 alan"
                        maxlength="1500"
                        required
                    />
                    <p
                        class="mt-1 flex justify-between text-xs text-muted-foreground"
                    >
                        <span>{{ g.errors.metin }}</span
                        ><span>{{ g.metin.length }}/1500</span>
                    </p>
                </div>
                <div>
                    <label class="alan-etiket" for="g-eylem">Düğme</label>
                    <select id="g-eylem" v-model="g.eylem" class="alan">
                        <option value="">Düğme yok</option>
                        <option v-for="(a, k) in eylemler" :key="k" :value="k">
                            {{ a }}
                        </option>
                    </select>
                </div>
                <div v-if="g.eylem && g.eylem !== 'CALL'">
                    <label class="alan-etiket" for="g-link"
                        >Düğme bağlantısı</label
                    >
                    <input
                        id="g-link"
                        v-model="g.eylem_linki"
                        type="url"
                        class="alan"
                        placeholder="https://"
                    />
                    <p
                        v-if="g.errors.eylem_linki"
                        class="mt-1 text-sm text-destructive"
                    >
                        {{ g.errors.eylem_linki }}
                    </p>
                </div>
                <div>
                    <label class="alan-etiket" for="g-plan">Yayın zamanı</label>
                    <input
                        id="g-plan"
                        v-model="g.planlanan_at"
                        type="datetime-local"
                        class="alan"
                    />
                    <p class="mt-1 text-xs text-muted-foreground">
                        Boş bırakırsan birkaç dakika içinde yayınlanır.
                    </p>
                </div>
                <div>
                    <label class="alan-etiket" for="g-gorsel">Görsel</label>
                    <input
                        id="g-gorsel"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="alan file:mr-3 file:rounded-full file:border-0 file:bg-muted file:px-3 file:py-1"
                        @change="
                            g.gorsel =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <p
                        v-if="g.errors.gorsel"
                        class="mt-1 text-sm text-destructive"
                    >
                        {{ g.errors.gorsel }}
                    </p>
                </div>
                <div class="flex gap-2 md:col-span-2">
                    <button
                        type="submit"
                        class="dugme-ana"
                        :disabled="g.processing"
                    >
                        {{ g.planlanan_at ? 'Planla' : 'Yayınla' }}
                    </button>
                    <button
                        type="button"
                        class="dugme-cizgi"
                        @click="gonderiFormu = false"
                    >
                        Vazgeç
                    </button>
                </div>
            </form>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="x in gonderiler"
                    :key="x.id"
                    class="flex flex-col overflow-hidden kart"
                >
                    <img
                        v-if="x.gorsel"
                        :src="x.gorsel"
                        alt=""
                        class="aspect-[16/9] w-full object-cover"
                        loading="lazy"
                    />
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="text-xs font-semibold text-muted-foreground"
                                >{{ x.tur_etiket }}</span
                            ><Rozet :durum="x.durum" :etiket="x.durum_etiket" />
                        </div>
                        <h3
                            v-if="x.baslik"
                            class="mt-2 font-display text-lg font-bold"
                        >
                            {{ x.baslik }}
                        </h3>
                        <p
                            class="mt-2 line-clamp-5 text-sm whitespace-pre-line"
                        >
                            {{ x.metin }}
                        </p>
                        <p
                            v-if="x.eylem"
                            class="mt-2 text-xs font-semibold text-primary"
                        >
                            Düğme: {{ x.eylem }}
                        </p>
                        <p
                            v-if="x.hata"
                            class="mt-2 rounded-lg bg-vurgu px-2 py-1 text-xs text-vurgu-yazi"
                        >
                            {{ x.hata }}
                        </p>
                        <p class="mt-auto pt-4 text-xs text-muted-foreground">
                            <CalendarClock class="mr-1 inline size-3.5" />{{
                                x.yayinlandi
                                    ? `Yayınlandı: ${x.yayinlandi}`
                                    : x.planlanan
                                      ? `Planlı: ${x.planlanan}`
                                      : 'İlk fırsatta'
                            }}
                        </p>
                        <div
                            v-if="
                                onaylayabilir &&
                                ['onay_bekliyor', 'planlandi', 'hata'].includes(
                                    x.durum,
                                )
                            "
                            class="mt-3 flex gap-2"
                        >
                            <button
                                v-if="x.durum === 'onay_bekliyor'"
                                type="button"
                                class="dugme-ana px-4 py-2"
                                @click="islem('gonderi', x.id, 'onayla')"
                            >
                                <Check class="size-4" /> Onayla
                            </button>
                            <button
                                type="button"
                                class="dugme-cizgi px-4 py-2"
                                @click="islem('gonderi', x.id, 'reddet')"
                            >
                                <X class="size-4" />
                                {{
                                    x.durum === 'onay_bekliyor'
                                        ? 'Reddet'
                                        : 'İptal et'
                                }}
                            </button>
                        </div>
                    </div>
                </article>
            </div>
            <BosDurum
                v-if="!gonderiler.length"
                baslik="Henüz gönderi yok"
                metin="Kampanya, duyuru ya da etkinliklerini Google profilinde paylaş; ekibimiz de haftalık gönderi hazırlayıp onayına sunar."
            />
        </template>

        <!-- Fotoğraflar -->
        <template v-else>
            <form
                v-if="onaylayabilir"
                class="grid gap-4 kart p-5 md:grid-cols-[1fr_220px_1fr_auto] md:items-end"
                @submit.prevent="fotoYukle"
            >
                <div>
                    <label class="alan-etiket" for="f-dosya"
                        >Fotoğraflar (en fazla 10, en az 720×720)</label
                    >
                    <label
                        for="f-dosya"
                        class="flex alan cursor-pointer items-center gap-2 text-muted-foreground"
                        ><ImagePlus class="size-4" />{{
                            f.dosyalar.length
                                ? `${f.dosyalar.length} dosya seçildi`
                                : 'Dosya seç'
                        }}</label
                    >
                    <input
                        id="f-dosya"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="fotoSec"
                    />
                </div>
                <div>
                    <label class="alan-etiket" for="f-kat">Kategori</label>
                    <select id="f-kat" v-model="f.kategori" class="alan">
                        <option
                            v-for="(a, k) in kategoriler"
                            :key="k"
                            :value="k"
                        >
                            {{ a }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="alan-etiket" for="f-acik">Açıklama</label>
                    <input
                        id="f-acik"
                        v-model="f.aciklama"
                        class="alan"
                        maxlength="200"
                    />
                </div>
                <button
                    type="submit"
                    class="dugme-ana"
                    :disabled="f.processing || !f.dosyalar.length"
                >
                    <Upload class="size-4" /> Yükle
                </button>
                <div
                    v-if="onizleme.length"
                    class="flex gap-2 overflow-x-auto md:col-span-4"
                >
                    <img
                        v-for="u in onizleme"
                        :key="u"
                        :src="u"
                        alt=""
                        class="size-20 shrink-0 rounded-xl object-cover"
                    />
                </div>
                <p
                    v-for="(h, k) in f.errors"
                    :key="k"
                    class="text-sm text-destructive md:col-span-4"
                >
                    {{ h }}
                </p>
            </form>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                <figure
                    v-for="x in fotograflar"
                    :key="x.id"
                    class="overflow-hidden kart"
                >
                    <img
                        :src="x.url"
                        :alt="x.aciklama ?? x.kategori"
                        class="aspect-square w-full object-cover"
                        loading="lazy"
                    />
                    <figcaption class="space-y-2 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="truncate text-xs text-muted-foreground"
                                >{{ x.kategori }}</span
                            ><Rozet :durum="x.durum" :etiket="x.durum_etiket" />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{
                                x.yayinlandi
                                    ? `Yüklendi ${x.yayinlandi}`
                                    : x.planlanan
                                      ? `Planlı ${x.planlanan}`
                                      : 'İlk fırsatta'
                            }}
                        </p>
                        <div
                            v-if="
                                onaylayabilir &&
                                ['onay_bekliyor', 'planlandi', 'hata'].includes(
                                    x.durum,
                                )
                            "
                            class="flex gap-1.5"
                        >
                            <button
                                v-if="x.durum === 'onay_bekliyor'"
                                type="button"
                                class="dugme-ana flex-1 px-2 py-1.5 text-xs"
                                @click="islem('fotograf', x.id, 'onayla')"
                            >
                                Onayla
                            </button>
                            <button
                                type="button"
                                class="dugme-cizgi flex-1 px-2 py-1.5 text-xs"
                                @click="islem('fotograf', x.id, 'reddet')"
                            >
                                {{
                                    x.durum === 'onay_bekliyor'
                                        ? 'Reddet'
                                        : 'İptal'
                                }}
                            </button>
                        </div>
                    </figcaption>
                </figure>
            </div>
            <BosDurum
                v-if="!fotograflar.length"
                baslik="Henüz fotoğraf yok"
                metin="Güncel fotoğraflar profilin güvenilir görünmesini sağlar. Fotoğrafları yükle, Bağbot günlere yayarak Google’a göndersin."
            />
        </template>
    </div>
</template>
