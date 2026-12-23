<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, ref } from 'vue';

// Tek seri çizgi/alan grafiği: 2px çizgi, soluk alan, geri planda ızgara, üzerine gelince imleç + ipucu.
const props = withDefaults(
    defineProps<{
        seri: { etiket: string; deger: number }[];
        ad: string;
        tur?: 'cizgi' | 'cubuk';
        yukseklik?: number;
    }>(),
    {
        tur: 'cizgi',
        yukseklik: 220,
    },
);

const kutu = ref<HTMLElement>();
const { width } = useElementSize(kutu);
const P = { s: 36, sa: 8, u: 12, a: 26 };
const g = computed(() => Math.max(width.value, 280));
const ic = computed(() => ({
    w: g.value - P.s - P.sa,
    h: props.yukseklik - P.u - P.a,
}));
const enBuyuk = computed(() => {
    const m = Math.max(1, ...props.seri.map((s) => s.deger));
    const adim = Math.pow(10, Math.floor(Math.log10(m)));
    return Math.ceil(m / adim) * adim;
});
const x = (i: number) =>
    P.s +
    (props.seri.length <= 1
        ? ic.value.w / 2
        : (i / (props.seri.length - 1)) * ic.value.w);
const y = (v: number) => P.u + ic.value.h - (v / enBuyuk.value) * ic.value.h;
const cizgi = computed(() =>
    props.seri
        .map(
            (s, i) =>
                `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(s.deger).toFixed(1)}`,
        )
        .join(' '),
);
const alan = computed(() =>
    props.seri.length
        ? `${cizgi.value} L${x(props.seri.length - 1)},${P.u + ic.value.h} L${x(0)},${P.u + ic.value.h} Z`
        : '',
);
const izgara = computed(() =>
    [0, 0.5, 1].map((o) => ({
        y: P.u + ic.value.h * (1 - o),
        d: Math.round(enBuyuk.value * o),
    })),
);
const cubukG = computed(() =>
    Math.max(3, Math.min(22, ic.value.w / Math.max(1, props.seri.length) - 4)),
);
const cx = (i: number) =>
    P.s + ((i + 0.5) / Math.max(1, props.seri.length)) * ic.value.w;
const xEtiketleri = computed(() => {
    const n = props.seri.length;
    if (!n) return [];
    const idx = [...new Set([0, Math.floor((n - 1) / 2), n - 1])];
    return idx.map((i) => ({
        i,
        e: props.seri[i].etiket,
        x: props.tur === 'cubuk' ? cx(i) : x(i),
    }));
});

const secili = ref<number | null>(null);
function izle(e: PointerEvent) {
    const r = (e.currentTarget as SVGElement).getBoundingClientRect();
    const px = e.clientX - r.left - P.s;
    const n = props.seri.length;
    if (!n) return;
    const i =
        props.tur === 'cubuk'
            ? Math.floor((px / ic.value.w) * n)
            : Math.round((px / ic.value.w) * (n - 1));
    secili.value = Math.min(n - 1, Math.max(0, i));
}
const nokta = computed(() =>
    secili.value == null
        ? null
        : {
              ...props.seri[secili.value],
              x: props.tur === 'cubuk' ? cx(secili.value) : x(secili.value),
              y: y(props.seri[secili.value].deger),
          },
);
</script>

<template>
    <div ref="kutu" class="relative w-full">
        <svg
            :width="g"
            :height="yukseklik"
            class="block touch-none select-none"
            role="img"
            :aria-label="`${ad} grafiği`"
            @pointermove="izle"
            @pointerleave="secili = null"
        >
            <g class="text-muted-foreground">
                <template v-for="c in izgara" :key="c.y">
                    <line
                        :x1="P.s"
                        :x2="g - P.sa"
                        :y1="c.y"
                        :y2="c.y"
                        stroke="currentColor"
                        stroke-opacity=".15"
                        stroke-dasharray="3 4"
                    />
                    <text
                        :x="P.s - 8"
                        :y="c.y + 4"
                        text-anchor="end"
                        font-size="11"
                        fill="currentColor"
                    >
                        {{ c.d.toLocaleString('tr-TR') }}
                    </text>
                </template>
                <text
                    v-for="e in xEtiketleri"
                    :key="e.i"
                    :x="e.x"
                    :y="yukseklik - 6"
                    :text-anchor="
                        e.i === 0
                            ? 'start'
                            : e.i === seri.length - 1
                              ? 'end'
                              : 'middle'
                    "
                    font-size="11"
                    fill="currentColor"
                >
                    {{ e.e }}
                </text>
            </g>
            <template v-if="tur === 'cizgi'">
                <path :d="alan" fill="var(--chart-1)" fill-opacity=".12" />
                <path
                    :d="cizgi"
                    fill="none"
                    stroke="var(--chart-1)"
                    stroke-width="2"
                    stroke-linejoin="round"
                    stroke-linecap="round"
                />
            </template>
            <template v-else>
                <rect
                    v-for="(s, i) in seri"
                    :key="i"
                    :x="cx(i) - cubukG / 2"
                    :y="y(s.deger)"
                    :width="cubukG"
                    :height="Math.max(0, P.u + ic.h - y(s.deger))"
                    rx="4"
                    :fill="secili === i ? 'var(--chart-3)' : 'var(--chart-1)'"
                />
            </template>
            <g v-if="nokta">
                <line
                    :x1="nokta.x"
                    :x2="nokta.x"
                    :y1="P.u"
                    :y2="P.u + ic.h"
                    stroke="currentColor"
                    class="text-muted-foreground"
                    stroke-opacity=".35"
                />
                <circle
                    v-if="tur === 'cizgi'"
                    :cx="nokta.x"
                    :cy="nokta.y"
                    r="5"
                    fill="var(--chart-1)"
                    stroke="var(--card)"
                    stroke-width="2"
                />
            </g>
        </svg>
        <div
            v-if="nokta"
            class="pointer-events-none absolute top-0 rounded-xl border border-border bg-popover px-3 py-2 text-xs shadow-lg"
            :style="{ left: `${Math.min(nokta.x + 10, g - 130)}px` }"
        >
            <p class="text-muted-foreground">{{ nokta.etiket }}</p>
            <p class="font-display text-sm font-bold">
                {{ nokta.deger.toLocaleString('tr-TR') }}
                <span class="font-normal text-muted-foreground">{{ ad }}</span>
            </p>
        </div>
    </div>
</template>
