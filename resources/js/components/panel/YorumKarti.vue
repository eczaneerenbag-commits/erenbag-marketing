<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Bot, Loader2, RefreshCw, Send, UserRound, Users } from '@lucide/vue';
import { nextTick, onMounted, ref } from 'vue';
import Rozet from '@/components/panel/Rozet.vue';
import Yildizlar from '@/components/vitrin/Yildizlar.vue';
import type { YorumKaydi } from '@/types/bagbot';

const props = defineProps<{
    yorum: YorumKaydi;
    onaylayabilir: boolean;
    secili?: boolean;
}>();

const kok = ref<HTMLElement>();
const acik = ['onay_bekliyor', 'yayin_hatasi', 'ekipte', 'yeni'].includes(
    props.yorum.durum,
);
const form = useForm({ metin: props.yorum.taslak?.metin ?? '' });
const ekipNotu = ref('');
const ekipAcik = ref(false);
const yazdiriliyor = ref(false);

function onayla() {
    form.post(`/panel/yorumlar/${props.yorum.id}/onayla`, {
        preserveScroll: true,
    });
}
function ekibe() {
    router.post(
        `/panel/yorumlar/${props.yorum.id}/ekibe`,
        { not: ekipNotu.value },
        { preserveScroll: true, onSuccess: () => (ekipAcik.value = false) },
    );
}
function yenidenYaz() {
    yazdiriliyor.value = true;
    router.post(
        `/panel/yorumlar/${props.yorum.id}/yeniden-yaz`,
        {},
        {
            preserveScroll: true,
            onSuccess: (p) => {
                const y = (
                    p.props.yorumlar as { data: YorumKaydi[] } | undefined
                )?.data.find((x) => x.id === props.yorum.id);
                if (y?.taslak) form.metin = y.taslak.metin;
            },
            onFinish: () => (yazdiriliyor.value = false),
        },
    );
}

onMounted(async () => {
    if (props.secili) {
        await nextTick();
        kok.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<template>
    <article
        ref="kok"
        :class="[
            'overflow-hidden kart',
            secili ? 'ring-2 ring-primary' : '',
            yorum.kotu && acik ? 'border-l-4 border-l-mercan' : '',
        ]"
    >
        <div class="flex items-start gap-3 p-5">
            <img
                v-if="yorum.foto"
                :src="yorum.foto"
                alt=""
                class="size-10 rounded-full object-cover"
                referrerpolicy="no-referrer"
            />
            <span
                v-else
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground"
                ><UserRound class="size-5"
            /></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-semibold">{{ yorum.yazar }}</span>
                    <Yildizlar :puan="yorum.puan" />
                    <span class="text-xs text-muted-foreground"
                        >{{ yorum.tarih }} · {{ yorum.once }}</span
                    >
                    <Rozet
                        class="ml-auto"
                        :durum="yorum.durum"
                        :etiket="yorum.durum_etiket"
                    />
                </div>
                <p
                    v-if="yorum.metin"
                    class="mt-2 leading-relaxed whitespace-pre-line"
                >
                    {{ yorum.metin }}
                </p>
                <p v-else class="mt-2 text-sm text-muted-foreground italic">
                    Yalnızca puan verilmiş
                </p>
            </div>
        </div>

        <!-- Yanıtlanmış -->
        <div
            v-if="yorum.yanit"
            class="border-t border-border bg-muted/50 px-5 py-4"
        >
            <p class="text-xs font-semibold text-muted-foreground">
                İşletmenin yanıtı · {{ yorum.yanit_tarihi }}
            </p>
            <p class="mt-1 text-sm whitespace-pre-line">{{ yorum.yanit }}</p>
        </div>

        <!-- Taslak / onay -->
        <div
            v-else-if="acik"
            class="border-t border-border bg-sis/60 px-5 py-4 dark:bg-gece-2/60"
        >
            <div
                v-if="yorum.durum === 'yeni'"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Loader2 class="size-4 animate-spin" /> Bağbot yanıt taslağını
                hazırlıyor…
            </div>
            <template v-else>
                <div
                    class="flex items-center gap-2 text-xs font-semibold text-primary"
                >
                    <Bot class="size-4" />
                    {{
                        yorum.taslak?.kaynak === 'elle'
                            ? 'Düzenlenmiş yanıt'
                            : 'Bağbot’un taslağı'
                    }}
                    <span
                        v-if="yorum.durum === 'ekipte'"
                        class="font-normal text-muted-foreground"
                        >· ekibimiz ilgileniyor</span
                    >
                </div>
                <p
                    v-if="yorum.taslak?.hata"
                    class="mt-2 rounded-xl bg-vurgu px-3 py-2 text-sm text-vurgu-yazi"
                >
                    {{ yorum.taslak.hata }}
                </p>
                <label :for="`taslak-${yorum.id}`" class="sr-only"
                    >Yanıt metni</label
                >
                <textarea
                    :id="`taslak-${yorum.id}`"
                    v-model="form.metin"
                    :readonly="!onaylayabilir"
                    rows="4"
                    maxlength="4000"
                    class="mt-2 alan resize-y bg-card"
                />
                <p
                    v-if="form.errors.metin"
                    class="mt-1 text-sm text-destructive"
                >
                    {{ form.errors.metin }}
                </p>

                <div
                    v-if="onaylayabilir"
                    class="mt-3 flex flex-wrap items-center gap-2"
                >
                    <button
                        type="button"
                        class="dugme-ana"
                        :disabled="form.processing || !form.metin.trim()"
                        @click="onayla"
                    >
                        <Send class="size-4" />
                        {{
                            form.isDirty
                                ? 'Düzenleyip yayınla'
                                : 'Onayla ve yayınla'
                        }}
                    </button>
                    <button
                        type="button"
                        class="dugme-cizgi"
                        :disabled="yazdiriliyor"
                        @click="yenidenYaz"
                    >
                        <RefreshCw
                            :class="['size-4', yazdiriliyor && 'animate-spin']"
                        />
                        Yeniden yaz
                    </button>
                    <button
                        v-if="yorum.durum !== 'ekipte'"
                        type="button"
                        class="dugme-cizgi"
                        @click="ekipAcik = !ekipAcik"
                    >
                        <Users class="size-4" /> Ekibe bırak
                    </button>
                    <span class="ml-auto text-xs text-muted-foreground"
                        >{{ form.metin.length }}/4000</span
                    >
                </div>
                <p v-else class="mt-2 text-xs text-muted-foreground">
                    Yanıtları işletme sahibi ya da yöneticisi onaylar.
                </p>

                <div
                    v-if="ekipAcik"
                    class="mt-3 flex flex-col gap-2 sm:flex-row"
                >
                    <input
                        v-model="ekipNotu"
                        maxlength="500"
                        class="alan bg-card"
                        placeholder="Ekibe not (isteğe bağlı): ör. müşteriyi tanıyoruz, arayıp konuşalım"
                    />
                    <button
                        type="button"
                        class="dugme-mercan shrink-0"
                        @click="ekibe"
                    >
                        Ekibe gönder
                    </button>
                </div>
            </template>
        </div>
    </article>
</template>
