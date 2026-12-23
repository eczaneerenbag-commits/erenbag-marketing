<script setup lang="ts">
import { Check, Copy, Gift } from '@lucide/vue';
import { toast } from 'vue-sonner';
import BosDurum from '@/components/panel/BosDurum.vue';
import Rozet from '@/components/panel/Rozet.vue';
import SayfaUst from '@/components/panel/SayfaUst.vue';

defineProps<{
    abonelik: {
        paket: string;
        kapsam: string[];
        donem: string;
        tutar: number;
        durum: string;
        durum_etiket: string;
        baslangic: string;
        sonraki_odeme: string | null;
        stand_hediye: boolean;
        stand_teslim: string | null;
    } | null;
    tahsilatlar: {
        id: number;
        donem: string;
        tutar: number;
        son_odeme: string;
        durum: string;
        durum_etiket: string;
        odendi: string | null;
        fatura_no: string | null;
    }[];
    havale: { banka: string; alici: string; iban: string; vade: number };
}>();

const tl = (n: number) =>
    n.toLocaleString('tr-TR', { style: 'currency', currency: 'TRY' });
function kopyala(m: string) {
    navigator.clipboard
        ?.writeText(m.replace(/\s/g, ''))
        .then(() => toast.success('IBAN kopyalandı'));
}
</script>

<template>
    <div class="flex max-w-5xl flex-col gap-6 p-4 md:p-6">
        <SayfaUst
            baslik="Abonelik"
            aciklama="Paketin, ödemelerin ve havale bilgisi."
        />

        <BosDurum
            v-if="!abonelik"
            baslik="Aboneliğin henüz tanımlanmadı"
            metin="Teklif onaylandığında paketin ve ödeme planın burada görünür. Sorun olursa bize ulaş."
        />

        <template v-else>
            <div class="grid gap-6 md:grid-cols-[1.3fr_1fr]">
                <section class="kart p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-muted-foreground">Paketin</p>
                            <h2 class="text-3xl font-bold">
                                {{ abonelik.paket }}
                            </h2>
                        </div>
                        <Rozet
                            :durum="abonelik.durum"
                            :etiket="abonelik.durum_etiket"
                        />
                    </div>
                    <ul class="mt-5 space-y-2 text-sm">
                        <li
                            v-for="k in abonelik.kapsam"
                            :key="k"
                            class="flex gap-2"
                        >
                            <Check
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />{{ k }}
                        </li>
                    </ul>
                    <dl
                        class="mt-6 grid grid-cols-3 gap-3 border-t border-border pt-5 text-sm"
                    >
                        <div>
                            <dt class="text-muted-foreground">Dönem</dt>
                            <dd class="font-semibold">{{ abonelik.donem }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Tutar</dt>
                            <dd class="font-semibold">
                                {{ tl(abonelik.tutar) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Sonraki ödeme</dt>
                            <dd class="font-semibold">
                                {{ abonelik.sonraki_odeme ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                    <p
                        v-if="abonelik.stand_hediye"
                        class="mt-5 flex items-center gap-2 rounded-xl bg-vurgu px-3 py-2 text-sm text-vurgu-yazi"
                    >
                        <Gift class="size-4" />Yıllık peşin ödemene özel stant
                        seti
                        {{
                            abonelik.stand_teslim
                                ? `${abonelik.stand_teslim} tarihinde teslim edildi`
                                : 'hazırlanıyor'
                        }}.
                    </p>
                </section>
                <section class="kart p-6">
                    <h2 class="text-xl font-bold">Havale / EFT</h2>
                    <dl v-if="havale.iban" class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-muted-foreground">Alıcı</dt>
                            <dd class="font-semibold">{{ havale.alici }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Banka</dt>
                            <dd class="font-semibold">{{ havale.banka }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">IBAN</dt>
                            <dd
                                class="flex items-center gap-2 font-mono font-semibold"
                            >
                                {{ havale.iban }}
                                <button
                                    type="button"
                                    class="text-primary"
                                    aria-label="IBAN’ı kopyala"
                                    @click="kopyala(havale.iban)"
                                >
                                    <Copy class="size-4" />
                                </button>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Açıklama</dt>
                            <dd>İşletme adını yazman yeterli</dd>
                        </div>
                    </dl>
                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        Ödeme bilgisi fatura ile birlikte iletilir.
                    </p>
                    <p class="mt-4 text-xs text-muted-foreground">
                        Fatura kesildikten sonra ödeme süresi
                        {{ havale.vade }} gündür. Ödemeyi yaptıktan sonra kayıt
                        birkaç saat içinde güncellenir.
                    </p>
                </section>
            </div>

            <section class="overflow-hidden kart">
                <h2 class="px-6 pt-6 text-xl font-bold">Ödemeler</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead
                            class="border-y border-border text-muted-foreground"
                        >
                            <tr>
                                <th class="px-6 py-3 font-medium">Dönem</th>
                                <th class="px-6 py-3 font-medium">Tutar</th>
                                <th class="px-6 py-3 font-medium">Son ödeme</th>
                                <th class="px-6 py-3 font-medium">Durum</th>
                                <th class="px-6 py-3 font-medium">Fatura</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="t in tahsilatlar"
                                :key="t.id"
                                class="border-b border-border last:border-0"
                            >
                                <td class="px-6 py-3.5">{{ t.donem }}</td>
                                <td class="px-6 py-3.5 tabular-nums">
                                    {{ tl(t.tutar) }}
                                </td>
                                <td class="px-6 py-3.5">{{ t.son_odeme }}</td>
                                <td class="px-6 py-3.5">
                                    <Rozet
                                        :durum="t.durum"
                                        :etiket="t.durum_etiket"
                                    /><span
                                        v-if="t.odendi"
                                        class="ml-2 text-xs text-muted-foreground"
                                        >{{ t.odendi }}</span
                                    >
                                </td>
                                <td class="px-6 py-3.5 text-muted-foreground">
                                    {{ t.fatura_no ?? '—' }}
                                </td>
                            </tr>
                            <tr v-if="!tahsilatlar.length">
                                <td
                                    colspan="5"
                                    class="px-6 py-8 text-center text-muted-foreground"
                                >
                                    Henüz ödeme kaydı yok.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>
