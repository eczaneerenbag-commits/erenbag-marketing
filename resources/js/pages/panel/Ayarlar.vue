<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Link2, Plus, Trash2, Unplug } from '@lucide/vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';
import type { GoogleOzet } from '@/types/bagbot';

type Isletme = {
    name: string;
    sektor: string | null;
    telefon: string | null;
    eposta: string | null;
    adres: string | null;
    ilce: string | null;
    il: string | null;
    web_sitesi: string | null;
    instagram: string | null;
    google_yorum_linki: string | null;
    yanit_tonu: string;
    yanit_imzasi: string | null;
    yanit_notlari: string | null;
    bildirim_alicilari: string[];
    bildirim_tercihleri: Record<string, boolean>;
};

const props = defineProps<{
    bilgiler: Isletme;
    sektorler: Record<string, string>;
    bildirimTurleri: Record<string, string>;
    google: GoogleOzet;
    googleKonumlari: {
        hesapAdi: string;
        konumAdi: string;
        baslik: string;
        adres: string | null;
    }[];
    duzenleyebilir: boolean;
}>();

const bilgi = useForm({
    name: props.bilgiler.name,
    sektor: props.bilgiler.sektor ?? '',
    telefon: props.bilgiler.telefon ?? '',
    eposta: props.bilgiler.eposta ?? '',
    adres: props.bilgiler.adres ?? '',
    ilce: props.bilgiler.ilce ?? '',
    il: props.bilgiler.il ?? '',
    web_sitesi: props.bilgiler.web_sitesi ?? '',
    instagram: props.bilgiler.instagram ?? '',
});
const yanit = useForm({
    yanit_tonu: props.bilgiler.yanit_tonu,
    yanit_imzasi: props.bilgiler.yanit_imzasi ?? '',
    yanit_notlari: props.bilgiler.yanit_notlari ?? '',
});
const bildirim = useForm({
    tercihler: { ...props.bilgiler.bildirim_tercihleri },
    alicilar: [...props.bilgiler.bildirim_alicilari],
});
const konum = useForm({ konum: props.googleKonumlari[0]?.konumAdi ?? '' });

const bos = (v: string) => v || null;
function baglantiKes() {
    if (
        confirm(
            'Google bağlantısı kesilsin mi? Bağbot yorumları izlemeyi bırakır.',
        )
    ) {
        router.delete('/panel/google');
    }
}
const tonlar = [
    {
        k: 'samimi',
        ad: 'Samimi',
        ornek: 'Ayşe, güzel yorumun için çok teşekkür ederiz! Seni yeniden aramızda görmek için sabırsızlanıyoruz.',
    },
    {
        k: 'resmi',
        ad: 'Resmi',
        ornek: 'Sayın Ayşe, değerli yorumunuz için teşekkür ederiz. Sizi yeniden ağırlamaktan memnuniyet duyarız.',
    },
    { k: 'kisa', ad: 'Kısa', ornek: 'Teşekkürler Ayşe, yine bekleriz!' },
];
</script>

<template>
    <div class="flex max-w-5xl flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="Ayarlar"
            aciklama="Google bağlantısı, işletme bilgileri, yanıt tonu ve e-posta bildirimleri."
        />
        <p
            v-if="!duzenleyebilir"
            class="rounded-[var(--radius)] bg-muted px-4 py-3 text-sm"
        >
            Ayarları yalnızca işletme sahibi veya yöneticisi değiştirebilir.
        </p>

        <!-- Google -->
        <section id="google" class="kart p-6">
            <h2 class="text-xl font-bold">Google İşletme Profili</h2>
            <div
                v-if="google?.hazir"
                class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center"
            >
                <CheckCircle2 class="size-8 shrink-0 text-basari-yazi" />
                <div class="flex-1">
                    <p class="font-semibold">{{ google.konum }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ google.eposta }} hesabıyla bağlı{{
                            google.son_senkron
                                ? ` · son kontrol ${google.son_senkron}`
                                : ''
                        }}
                    </p>
                    <p v-if="google.hata" class="mt-1 text-sm text-destructive">
                        {{ google.hata }}
                    </p>
                </div>
                <div v-if="duzenleyebilir" class="flex gap-2">
                    <a href="/panel/google/baglan" class="dugme-cizgi"
                        >Yeniden bağlan</a
                    >
                    <button
                        type="button"
                        class="dugme-cizgi text-destructive"
                        @click="baglantiKes"
                    >
                        <Unplug class="size-4" /> Kes
                    </button>
                </div>
            </div>
            <form
                v-else-if="googleKonumlari.length"
                class="mt-4 space-y-3"
                @submit.prevent="konum.post('/panel/google/konum')"
            >
                <p class="text-sm text-muted-foreground">
                    {{ google?.eposta }} hesabının yönettiği işletmeler.
                    Bağbot’un izleyeceği işletmeyi seç:
                </p>
                <label
                    v-for="k in googleKonumlari"
                    :key="k.konumAdi"
                    :class="[
                        'flex cursor-pointer items-center gap-3 rounded-2xl border p-4 transition',
                        konum.konum === k.konumAdi
                            ? 'border-primary bg-primary/5'
                            : 'border-border hover:bg-muted',
                    ]"
                >
                    <input
                        v-model="konum.konum"
                        type="radio"
                        :value="k.konumAdi"
                        class="accent-[var(--primary)]"
                    />
                    <span
                        ><span class="block font-semibold">{{ k.baslik }}</span
                        ><span class="text-sm text-muted-foreground">{{
                            k.adres
                        }}</span></span
                    >
                </label>
                <button
                    type="submit"
                    class="dugme-ana"
                    :disabled="konum.processing || !konum.konum"
                >
                    Bu işletmeyi bağla
                </button>
            </form>
            <div
                v-else
                class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center"
            >
                <p class="flex-1 text-sm text-muted-foreground">
                    Google hesabınla giriş yapıp Bağbot’a profilini yönetme izni
                    ver. Şifreni istemiyoruz; izni istediğin an buradan ya da
                    Google hesabının güvenlik ayarlarından kaldırabilirsin.
                </p>
                <a
                    v-if="duzenleyebilir"
                    href="/panel/google/baglan"
                    class="dugme-ana shrink-0"
                    ><Link2 class="size-4" /> Google ile bağlan</a
                >
            </div>
        </section>

        <!-- İşletme -->
        <form
            class="grid gap-4 kart p-6 sm:grid-cols-2"
            @submit.prevent="
                bilgi
                    .transform((v) => ({
                        ...v,
                        sektor: bos(v.sektor),
                        web_sitesi: bos(v.web_sitesi),
                        instagram: bos(v.instagram),
                        eposta: bos(v.eposta),
                    }))
                    .patch('/panel/ayarlar/isletme', { preserveScroll: true })
            "
        >
            <h2 class="text-xl font-bold sm:col-span-2">İşletme bilgileri</h2>
            <div>
                <label class="alan-etiket" for="a-ad">İşletme adı</label
                ><input
                    id="a-ad"
                    v-model="bilgi.name"
                    class="alan"
                    :disabled="!duzenleyebilir"
                />
                <p
                    v-if="bilgi.errors.name"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ bilgi.errors.name }}
                </p>
            </div>
            <div>
                <label class="alan-etiket" for="a-sektor">Sektör</label
                ><select
                    id="a-sektor"
                    v-model="bilgi.sektor"
                    class="alan"
                    :disabled="!duzenleyebilir"
                >
                    <option value="">Seç</option>
                    <option v-for="(a, k) in sektorler" :key="k" :value="k">
                        {{ a }}
                    </option>
                </select>
            </div>
            <div>
                <label class="alan-etiket" for="a-tel">Telefon</label
                ><input
                    id="a-tel"
                    v-model="bilgi.telefon"
                    class="alan"
                    type="tel"
                    :disabled="!duzenleyebilir"
                />
            </div>
            <div>
                <label class="alan-etiket" for="a-eposta">E-posta</label
                ><input
                    id="a-eposta"
                    v-model="bilgi.eposta"
                    class="alan"
                    type="email"
                    :disabled="!duzenleyebilir"
                />
                <p
                    v-if="bilgi.errors.eposta"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ bilgi.errors.eposta }}
                </p>
            </div>
            <div class="sm:col-span-2">
                <label class="alan-etiket" for="a-adres">Adres</label
                ><input
                    id="a-adres"
                    v-model="bilgi.adres"
                    class="alan"
                    :disabled="!duzenleyebilir"
                />
            </div>
            <div>
                <label class="alan-etiket" for="a-ilce">İlçe</label
                ><input
                    id="a-ilce"
                    v-model="bilgi.ilce"
                    class="alan"
                    :disabled="!duzenleyebilir"
                />
            </div>
            <div>
                <label class="alan-etiket" for="a-il">İl</label
                ><input
                    id="a-il"
                    v-model="bilgi.il"
                    class="alan"
                    :disabled="!duzenleyebilir"
                />
            </div>
            <div>
                <label class="alan-etiket" for="a-web">Web sitesi</label
                ><input
                    id="a-web"
                    v-model="bilgi.web_sitesi"
                    class="alan"
                    type="url"
                    placeholder="https://"
                    :disabled="!duzenleyebilir"
                />
                <p
                    v-if="bilgi.errors.web_sitesi"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ bilgi.errors.web_sitesi }}
                </p>
            </div>
            <div>
                <label class="alan-etiket" for="a-ig">Instagram</label
                ><input
                    id="a-ig"
                    v-model="bilgi.instagram"
                    class="alan"
                    placeholder="@kullaniciadi"
                    :disabled="!duzenleyebilir"
                />
                <p
                    v-if="bilgi.errors.instagram"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ bilgi.errors.instagram }}
                </p>
            </div>
            <p class="text-xs text-muted-foreground sm:col-span-2">
                Bu bilgiler panel ve yanıt taslakları içindir; Google
                profilindeki bilgileri ekibimiz ayrıca kontrol eder.
            </p>
            <div v-if="duzenleyebilir" class="sm:col-span-2">
                <button
                    type="submit"
                    class="dugme-ana"
                    :disabled="bilgi.processing"
                >
                    Kaydet
                </button>
            </div>
        </form>

        <!-- Yanıt tonu -->
        <form
            class="space-y-4 kart p-6"
            @submit.prevent="
                yanit.patch('/panel/ayarlar/yanit', { preserveScroll: true })
            "
        >
            <h2 class="text-xl font-bold">Yanıt tonu</h2>
            <div class="grid gap-3 md:grid-cols-3">
                <label
                    v-for="t in tonlar"
                    :key="t.k"
                    :class="[
                        'cursor-pointer rounded-2xl border p-4 transition',
                        yanit.yanit_tonu === t.k
                            ? 'border-primary bg-primary/5'
                            : 'border-border hover:bg-muted',
                    ]"
                >
                    <input
                        v-model="yanit.yanit_tonu"
                        type="radio"
                        :value="t.k"
                        class="sr-only"
                        :disabled="!duzenleyebilir"
                    />
                    <span class="font-display font-semibold">{{ t.ad }}</span>
                    <span class="mt-1 block text-sm text-muted-foreground"
                        >“{{ t.ornek }}”</span
                    >
                </label>
            </div>
            <div>
                <label class="alan-etiket" for="y-imza"
                    >İmza (yanıtın sonuna eklenir)</label
                ><input
                    id="y-imza"
                    v-model="yanit.yanit_imzasi"
                    class="alan"
                    maxlength="120"
                    placeholder="Erenbağ Eczanesi ekibi"
                    :disabled="!duzenleyebilir"
                />
            </div>
            <div>
                <label class="alan-etiket" for="y-not"
                    >Bağbot’un bilmesi gerekenler</label
                ><textarea
                    id="y-not"
                    v-model="yanit.yanit_notlari"
                    class="min-h-24 alan"
                    maxlength="1000"
                    placeholder="Ör. Pazar günleri kapalıyız; şikâyetlerde 0 5xx … numaramızı ver; otopark arka sokakta."
                    :disabled="!duzenleyebilir"
                />
            </div>
            <button
                v-if="duzenleyebilir"
                type="submit"
                class="dugme-ana"
                :disabled="yanit.processing"
            >
                Kaydet
            </button>
        </form>

        <!-- Bildirimler -->
        <form
            class="space-y-4 kart p-6"
            @submit.prevent="
                bildirim.patch('/panel/ayarlar/bildirim', {
                    preserveScroll: true,
                })
            "
        >
            <div>
                <h2 class="text-xl font-bold">E-posta bildirimleri</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Tüm bilgilendirmeler e-postayla gelir. İşletme sahibi ve
                    yöneticilerine gider; aşağıya ek adres ekleyebilirsin.
                </p>
            </div>
            <div
                class="divide-y divide-border rounded-2xl border border-border"
            >
                <label
                    v-for="(ad, k) in bildirimTurleri"
                    :key="k"
                    class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3.5"
                >
                    <span>{{ ad }}</span>
                    <input
                        v-model="bildirim.tercihler[k]"
                        type="checkbox"
                        class="size-5 accent-[var(--primary)]"
                        :disabled="!duzenleyebilir"
                    />
                </label>
            </div>
            <div class="space-y-2">
                <span class="alan-etiket">Ek alıcılar (en fazla 5)</span>
                <div
                    v-for="(_, i) in bildirim.alicilar"
                    :key="i"
                    class="flex gap-2"
                >
                    <input
                        v-model="bildirim.alicilar[i]"
                        type="email"
                        class="alan"
                        :aria-label="`Ek alıcı ${i + 1}`"
                        :disabled="!duzenleyebilir"
                    />
                    <button
                        v-if="duzenleyebilir"
                        type="button"
                        class="dugme-cizgi px-3"
                        aria-label="Kaldır"
                        @click="bildirim.alicilar.splice(i, 1)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </div>
                <p
                    v-for="(h, k) in bildirim.errors"
                    :key="k"
                    class="text-sm text-destructive"
                >
                    {{ h }}
                </p>
                <button
                    v-if="duzenleyebilir && bildirim.alicilar.length < 5"
                    type="button"
                    class="dugme-cizgi px-4 py-2"
                    @click="bildirim.alicilar.push('')"
                >
                    <Plus class="size-4" /> Adres ekle
                </button>
            </div>
            <button
                v-if="duzenleyebilir"
                type="submit"
                class="dugme-ana"
                :disabled="bildirim.processing"
            >
                Kaydet
            </button>
        </form>
    </div>
</template>
