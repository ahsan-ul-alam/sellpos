<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    points: { label: string; title: string; value: number }[];
    format: (value: number) => string;
}>();

const W = 700;
const H = 220;
const PAD = { top: 16, bottom: 28, left: 8, right: 8 };
const hovered = ref<number | null>(null);

const max = computed(() => {
    const m = Math.max(...props.points.map((p) => p.value), 1);
    // Round the top of the scale up to a tidy number.
    const step = 10 ** Math.floor(Math.log10(m));

    return Math.ceil(m / step) * step;
});

const coords = computed(() => {
    const n = props.points.length;
    const innerW = W - PAD.left - PAD.right;
    const innerH = H - PAD.top - PAD.bottom;

    return props.points.map((p, i) => ({
        x: PAD.left + (n === 1 ? innerW / 2 : (innerW * i) / (n - 1)),
        y: PAD.top + innerH - (p.value / max.value) * innerH,
    }));
});

/** Smooth curve through the points (Catmull-Rom as cubic Béziers). */
const line = computed(() => {
    const c = coords.value;

    if (!c.length) {
        return '';
    }

    let d = `M ${c[0].x} ${c[0].y}`;

    for (let i = 0; i < c.length - 1; i++) {
        const p0 = c[i - 1] ?? c[i];
        const p1 = c[i];
        const p2 = c[i + 1];
        const p3 = c[i + 2] ?? p2;
        const t = 0.18;
        d += ` C ${p1.x + (p2.x - p0.x) * t} ${p1.y + (p2.y - p0.y) * t}, ${p2.x - (p3.x - p1.x) * t} ${p2.y - (p3.y - p1.y) * t}, ${p2.x} ${p2.y}`;
    }

    return d;
});

const area = computed(() => {
    const c = coords.value;
    const base = H - PAD.bottom;

    return c.length
        ? `${line.value} L ${c[c.length - 1].x} ${base} L ${c[0].x} ${base} Z`
        : '';
});

const gridLines = computed(() =>
    [0.5, 1].map((f) => ({
        y: PAD.top + (H - PAD.top - PAD.bottom) * (1 - f),
        label: props.format(max.value * f),
    })),
);

const slot = computed(
    () => (W - PAD.left - PAD.right) / Math.max(props.points.length - 1, 1),
);
</script>

<template>
    <div class="relative">
        <svg
            :viewBox="`0 0 ${W} ${H}`"
            class="h-56 w-full overflow-visible"
            preserveAspectRatio="none"
            role="img"
            aria-label="Sales by day"
        >
            <defs>
                <linearGradient id="area-fill" x1="0" x2="0" y1="0" y2="1">
                    <stop
                        offset="0%"
                        style="stop-color: var(--color-indigo-500)"
                        stop-opacity="0.3"
                    />
                    <stop
                        offset="100%"
                        style="stop-color: var(--color-indigo-500)"
                        stop-opacity="0"
                    />
                </linearGradient>
            </defs>

            <line
                v-for="g in gridLines"
                :key="g.y"
                :x1="PAD.left"
                :x2="W - PAD.right"
                :y1="g.y"
                :y2="g.y"
                style="stroke: var(--color-slate-200)"
                vector-effect="non-scaling-stroke"
            />
            <line
                :x1="PAD.left"
                :x2="W - PAD.right"
                :y1="H - PAD.bottom"
                :y2="H - PAD.bottom"
                style="stroke: var(--color-slate-300)"
                vector-effect="non-scaling-stroke"
            />

            <path :d="area" fill="url(#area-fill)" />
            <path
                :d="line"
                fill="none"
                style="stroke: var(--color-indigo-500)"
                stroke-width="2"
                stroke-linecap="round"
                vector-effect="non-scaling-stroke"
            />

            <line
                v-if="hovered !== null"
                :x1="coords[hovered].x"
                :x2="coords[hovered].x"
                :y1="PAD.top"
                :y2="H - PAD.bottom"
                style="stroke: var(--color-slate-400)"
                vector-effect="non-scaling-stroke"
            />

            <!-- Wide invisible hit areas, one per day -->
            <rect
                v-for="(c, i) in coords"
                :key="i"
                :x="c.x - slot / 2"
                :y="0"
                :width="slot"
                :height="H"
                fill="transparent"
                @mouseenter="hovered = i"
                @mouseleave="hovered = null"
            />
        </svg>

        <!-- Dots are HTML so they stay round when the chart stretches -->
        <div
            v-for="(c, i) in coords"
            :key="`dot-${i}`"
            class="pointer-events-none absolute size-2 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-panel bg-indigo-500 ring-1 ring-indigo-500 transition"
            :class="hovered === i ? 'scale-150' : ''"
            :style="{
                left: `${(c.x / W) * 100}%`,
                top: `${(c.y / H) * 224}px`,
            }"
        />

        <div
            v-if="hovered !== null"
            class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-md border border-slate-300 bg-slate-950 px-2.5 py-1.5 text-xs whitespace-nowrap text-slate-900 shadow-lift"
            :style="{
                left: `${(coords[hovered].x / W) * 100}%`,
                top: `${(coords[hovered].y / H) * 224 - 12}px`,
            }"
        >
            <div class="text-slate-400">{{ points[hovered].title }}</div>
            <div class="font-semibold tabular-nums">
                {{ format(points[hovered].value) }}
            </div>
        </div>

        <div
            class="pointer-events-none absolute top-0 left-0 flex h-56 flex-col text-[11px] font-medium text-slate-400"
        >
            <span
                v-for="g in gridLines"
                :key="g.label"
                class="absolute -translate-y-full pb-0.5"
                :style="{ top: `${(g.y / H) * 224}px` }"
                >{{ g.label }}</span
            >
        </div>

        <div class="mt-1 flex justify-between px-1">
            <span
                v-for="(p, i) in points"
                :key="p.title"
                class="text-xs"
                :class="hovered === i ? 'text-slate-900' : 'text-slate-400'"
                >{{ p.label }}</span
            >
        </div>
    </div>
</template>
