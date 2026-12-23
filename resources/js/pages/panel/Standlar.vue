<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Copy, Download, Nfc, Plus, QrCode, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import BosDurum from '@/components/panel/BosDurum.vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';

type Link = {
    id: number;
    kod: string;
    etiket: string;
    tur: string;
    tur_etiket: string;
    hedef: string;
    aktif: boolean;
    tarama: number;
    son_tarama: string | null;
    qr_adres: string;
    nfc_adres: string;
    qr_svg: string;
};

const props = defineProps<{
    linkler: Link[];
    turler: Record<string, string>;
    oneriler: Record<string, string | null>;
    son30: number;
}>();

const form = useForm({
    etiket: 'Tezgâh standı',
    hedef_turu: 'google_yorum',
    hedef: props.oneriler.google_yorum ?? '',
});
const yeni = ref(!props.linkler.length);
const duzenlenen = ref<number | null>(null);
const hedefDuzen = ref('');

function turDegisti() {
    form.hedef = props.oneriler[form.hedef_turu] ?? '';
}
function ekle() {
    form.post('/panel/standlar', {
        preserveScroll: true,
        onSuccess: () => (yeni.value = false),
    });
}
function kopyala(metin: string) {
    navigator.clipboard
        ?.writeText(metin)
        .then(() => toast.success('Kopyalandı'));
}
function aktifDegistir(l: Link) {
    router.patch(
        `/panel/standlar/${l.id}`,
        { aktif: !l.aktif },
        { preserveScroll: true },
    );
}
function hedefKaydet(l: Link) {
    router.patch(
        `/panel/standlar/${l.id}`,
        { hedef: hedefDuzen.value, hedef_turu: l.tur },
        { preserveScroll: true, onSuccess: () => (duzenlenen.value = null) },
    );
}
function sil(l: Link) {
    if (
        confirm(
            `“${l.etiket}” silinsin mi? Bu linkle basılmış standlar ana sayfamıza yönlenir.`,
        )
    )
        router.delete(`/panel/standlar/${l.id}`, { preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="Standlar"
            :aciklama="`QR ve NFC yorum standların · son 30 günde ${son30} tarama`"
        >
            <button type="button" class="dugme-ana" @click="yeni = !yeni">
                <Plus class="size-4" /> Yeni stand linki
            </button>
        </SayfaUst>

        <div
            class="rounded-[var(--radius)] bg-sis p-5 text-sm leading-relaxed dark:bg-gece-2"
        >
            <b>Nasıl çalışır?</b> Standdaki QR’ın ve NFC çipinin içine Google
            linki yerine bu kısa link yazılır. Hedef değişirse (ör. Instagram
            hesabın) burada güncellersin, stand yeniden basılmaz; her okutma
            sayılır. Google kuralı gereği standı <b>her müşteriye</b> göster;
            yorum karşılığında indirim ya da hediye verme.
        </div>

        <form
            v-if="yeni"
            class="grid gap-4 kart p-5 md:grid-cols-[1fr_200px_1.4fr_auto] md:items-end"
            @submit.prevent="ekle"
        >
            <div>
                <label class="alan-etiket" for="s-etiket">Adı</label>
                <input
                    id="s-etiket"
                    v-model="form.etiket"
                    class="alan"
                    maxlength="80"
                    placeholder="Tezgâh standı, Masa 4…"
                />
                <p
                    v-if="form.errors.etiket"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ form.errors.etiket }}
                </p>
            </div>
            <div>
                <label class="alan-etiket" for="s-tur">Hedef</label>
                <select
                    id="s-tur"
                    v-model="form.hedef_turu"
                    class="alan"
                    @change="turDegisti"
                >
                    <option v-for="(a, k) in turler" :key="k" :value="k">
                        {{ a }}
                    </option>
                </select>
            </div>
            <div>
                <label class="alan-etiket" for="s-hedef">{{
                    form.hedef_turu === 'instagram'
                        ? 'Instagram kullanıcı adı'
                        : 'Bağlantı'
                }}</label>
                <input
                    id="s-hedef"
                    v-model="form.hedef"
                    class="alan"
                    maxlength="500"
                    :placeholder="
                        form.hedef_turu === 'instagram'
                            ? '@isletmen'
                            : 'https://'
                    "
                />
                <p
                    v-if="form.errors.hedef"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ form.errors.hedef }}
                </p>
                <p
                    v-if="
                        form.hedef_turu === 'google_yorum' &&
                        !oneriler.google_yorum
                    "
                    class="mt-1 text-xs text-muted-foreground"
                >
                    Google profilin bağlanınca yorum linki otomatik gelir.
                </p>
            </div>
            <button type="submit" class="dugme-ana" :disabled="form.processing">
                Oluştur
            </button>
        </form>

        <div class="grid gap-5 lg:grid-cols-2">
            <article
                v-for="l in linkler"
                :key="l.id"
                :class="[
                    'flex flex-col gap-5 kart p-5 sm:flex-row',
                    !l.aktif && 'opacity-60',
                ]"
            >
                <img
                    :src="l.qr_svg"
                    :alt="`${l.etiket} QR kodu`"
                    class="size-36 shrink-0 self-center rounded-2xl border border-border bg-white p-2"
                    loading="lazy"
                />
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display text-lg font-bold">
                                {{ l.etiket }}
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                {{ l.tur_etiket }} ·
                                {{ l.aktif ? 'Aktif' : 'Pasif' }}
                            </p>
                        </div>
                        <p class="text-right">
                            <span class="font-display text-2xl font-bold">{{
                                l.tarama
                            }}</span
                            ><span class="block text-xs text-muted-foreground"
                                >tarama</span
                            >
                        </p>
                    </div>
                    <p
                        v-if="duzenlenen !== l.id"
                        class="mt-2 truncate text-sm"
                        :title="l.hedef"
                    >
                        → {{ l.hedef }}
                        <button
                            type="button"
                            class="ml-1 text-xs font-semibold text-primary"
                            @click="
                                ((duzenlenen = l.id), (hedefDuzen = l.hedef))
                            "
                        >
                            değiştir
                        </button>
                    </p>
                    <div v-else class="mt-2 flex gap-2">
                        <input
                            v-model="hedefDuzen"
                            class="alan py-1.5"
                        /><button
                            type="button"
                            class="dugme-ana px-3 py-1.5"
                            @click="hedefKaydet(l)"
                        >
                            Kaydet
                        </button>
                    </div>
                    <p
                        v-if="l.son_tarama"
                        class="mt-1 text-xs text-muted-foreground"
                    >
                        Son tarama {{ l.son_tarama }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a
                            :href="`${l.qr_svg}?indir=1`"
                            class="dugme-cizgi px-3 py-1.5 text-xs"
                            ><Download class="size-3.5" /> QR (SVG)</a
                        >
                        <button
                            type="button"
                            class="dugme-cizgi px-3 py-1.5 text-xs"
                            @click="kopyala(l.nfc_adres)"
                        >
                            <Nfc class="size-3.5" /> NFC linki
                        </button>
                        <button
                            type="button"
                            class="dugme-cizgi px-3 py-1.5 text-xs"
                            @click="kopyala(l.qr_adres)"
                        >
                            <Copy class="size-3.5" /> QR linki
                        </button>
                        <button
                            type="button"
                            class="dugme-cizgi px-3 py-1.5 text-xs"
                            @click="aktifDegistir(l)"
                        >
                            {{ l.aktif ? 'Durdur' : 'Etkinleştir' }}
                        </button>
                        <button
                            type="button"
                            class="dugme-cizgi px-3 py-1.5 text-xs text-destructive"
                            aria-label="Sil"
                            @click="sil(l)"
                        >
                            <Trash2 class="size-3.5" />
                        </button>
                    </div>
                </div>
            </article>
        </div>
        <BosDurum
            v-if="!linkler.length && !yeni"
            baslik="Henüz stand linkin yok"
            metin="Tezgâh ya da masa standı için Google yorum linki oluştur, QR’ı indirip baskıya gönder."
        >
            <QrCode class="mx-auto size-6 text-muted-foreground" />
        </BosDurum>
        <p class="text-xs text-muted-foreground">
            NFC çipini telefonundaki ücretsiz “NFC Tools” uygulamasıyla
            programlayabilirsin: “Yaz → URL” seçip NFC linkini yapıştır,
            yazdıktan sonra kilitle. Yıllık peşin ödemede stant seti bizden
            hediye.
        </p>
    </div>
</template>
