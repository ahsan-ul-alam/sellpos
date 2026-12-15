<script setup lang="ts">
import { computed, defineAsyncComponent, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import { qty } from '@/lib/format';
import { beep, findByCode, useBarcodeScanner } from '@/lib/scanner';

// The camera reader is large; load it only when the camera is opened.
const CameraScanner = defineAsyncComponent(
    () => import('@/components/CameraScanner.vue'),
);

type PickerProduct = {
    id: number;
    name: string;
    sku: string | null;
    unit: string;
    stock: number;
};

const props = defineProps<{
    products: PickerProduct[];
    placeholder?: string;
}>();
const emit = defineEmits<{ pick: [product: PickerProduct] }>();

const query = ref('');
const open = ref(false);
const active = ref(0);
const showCamera = ref(false);
const notice = ref<{ ok: boolean; text: string } | null>(null);
let noticeTimer: ReturnType<typeof setTimeout> | undefined;

const matches = computed(() => {
    const q = query.value.trim().toLowerCase();

    if (!q) {
        return props.products.slice(0, 8);
    }

    return props.products
        .filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.sku ?? '').toLowerCase().includes(q),
        )
        .slice(0, 8);
});

function choose(product: PickerProduct | undefined) {
    if (!product) {
        return;
    }

    emit('pick', product);
    query.value = '';
    active.value = 0;
}

function show(ok: boolean, text: string) {
    notice.value = { ok, text };
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => (notice.value = null), 4000);
}

/** Add the product with this exact barcode, with a beep and a message. */
function pickByCode(code: string) {
    const product = findByCode(props.products, code);

    if (product) {
        beep(true);
        choose(product);
        show(true, `Added ${product.name}`);
    } else {
        beep(false);
        show(false, `No product has barcode ${code}.`);
    }
}

// A hardware scanner works anywhere on the page this picker is on.
useBarcodeScanner(pickByCode);

function onKey(event: KeyboardEvent) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        active.value = Math.min(active.value + 1, matches.value.length - 1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        active.value = Math.max(active.value - 1, 0);
    } else if (event.key === 'Enter') {
        event.preventDefault();

        // A typed barcode wins over the highlighted search result.
        const exact = findByCode(props.products, query.value);

        if (exact) {
            choose(exact);
        } else if (matches.value.length) {
            choose(matches.value[active.value]);
        } else if (query.value.trim()) {
            beep(false);
            show(false, `No product matches "${query.value.trim()}".`);
        }
    }
}
</script>

<template>
    <div class="relative">
        <div class="flex gap-2">
            <div class="relative flex-1">
                <span class="absolute top-2.5 left-3 text-slate-400">
                    <Icon name="search" :size="16" />
                </span>
                <input
                    v-model="query"
                    class="input pl-9"
                    :placeholder="
                        placeholder ?? 'Scan a barcode, or search name / SKU…'
                    "
                    @focus="open = true"
                    @blur="open = false"
                    @input="active = 0"
                    @keydown="onKey"
                />
            </div>
            <button
                type="button"
                class="btn"
                title="Scan with camera"
                @click="showCamera = true"
            >
                <Icon name="camera" :size="18" />
            </button>
        </div>
        <ul
            v-if="open && matches.length"
            class="absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-lg border border-slate-200 bg-panel py-1 shadow-lift"
        >
            <li
                v-for="(product, i) in matches"
                :key="product.id"
                class="flex cursor-pointer items-center justify-between px-3 py-2 text-sm"
                :class="i === active ? 'bg-indigo-50' : ''"
                @mousedown.prevent="choose(product)"
                @mouseenter="active = i"
            >
                <span>
                    {{ product.name }}
                    <span v-if="product.sku" class="text-xs text-slate-400">
                        · {{ product.sku }}
                    </span>
                </span>
                <span class="text-xs text-slate-500"
                    >{{ qty(product.stock) }} {{ product.unit }} in stock</span
                >
            </li>
        </ul>
        <p
            v-if="notice"
            class="mt-1.5 text-xs font-medium"
            :class="notice.ok ? 'text-emerald-700' : 'text-red-600'"
            role="status"
        >
            {{ notice.text }}
        </p>

        <CameraScanner
            v-if="showCamera"
            :show="showCamera"
            title="Scan items with camera"
            continuous
            @close="showCamera = false"
            @detected="pickByCode"
        />
    </div>
</template>
