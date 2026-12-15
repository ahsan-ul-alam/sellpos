<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    computed,
    defineAsyncComponent,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import CustomerModal from '@/components/CustomerModal.vue';
import Icon from '@/components/Icon.vue';
import Modal from '@/components/Modal.vue';
import ProductThumb from '@/components/ProductThumb.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    formatDateTime,
    paymentMethods,
    qty,
    round2,
    useMoney,
} from '@/lib/format';
import { beep, findByCode, useBarcodeScanner } from '@/lib/scanner';
import type { Category, Customer, PaymentMethod, Product } from '@/types';

defineOptions({ layout: AppLayout });

// The camera reader is large; load it only when the camera is opened.
const CameraScanner = defineAsyncComponent(
    () => import('@/components/CameraScanner.vue'),
);

const props = defineProps<{
    products: Product[];
    categories: Category[];
    customers: Customer[];
}>();

type CartLine = {
    product_id: number;
    name: string;
    sku: string | null;
    image: string | null;
    unit: string;
    stock: number;
    quantity: number;
    unit_price: number;
    list_price: number;
};

type HeldSale = {
    id: number;
    at: string;
    customer_id: number | null;
    lines: CartLine[];
    discountValue: number;
    discountType: 'amount' | 'percent';
};

const page = usePage();
const money = useMoney();
const taxRate = computed(() => Number(page.props.store.tax_rate) || 0);

const cart = ref<CartLine[]>([]);
const selectedId = ref<number | null>(null);
const discountValue = ref(0);
const discountType = ref<'amount' | 'percent'>('amount');
const showCustomerModal = ref(false);

const form = useForm({
    items: [] as { product_id: number; quantity: number; unit_price: number }[],
    customer_id: null as number | null,
    discount: 0,
    received: 0,
    payment_method: 'cash' as PaymentMethod,
    note: '',
});

const methodIcons: Record<string, string> = {
    cash: 'cash',
    card: 'card',
    mobile: 'mobile',
    bank: 'bank',
};
const methodNames: Record<string, string> = {
    cash: 'Cash',
    card: 'Card',
    mobile: 'Mobile',
    bank: 'Bank',
};

// --- Totals -----------------------------------------------------------------

const subtotal = computed(() =>
    round2(cart.value.reduce((s, l) => s + l.quantity * l.unit_price, 0)),
);
const discount = computed(() => {
    const value = Math.max(Number(discountValue.value) || 0, 0);
    const amount =
        discountType.value === 'percent'
            ? (subtotal.value * value) / 100
            : value;

    return round2(Math.min(amount, subtotal.value));
});
const tax = computed(() =>
    round2(((subtotal.value - discount.value) * taxRate.value) / 100),
);
const total = computed(() =>
    round2(subtotal.value - discount.value + tax.value),
);
const itemCount = computed(() =>
    cart.value.reduce((s, l) => s + l.quantity, 0),
);
const overStock = computed(() =>
    cart.value.filter((l) => l.quantity > l.stock),
);
const selected = computed(
    () => cart.value.find((l) => l.product_id === selectedId.value) ?? null,
);

// --- Cart -------------------------------------------------------------------

function inCart(productId: number): number {
    return cart.value.find((l) => l.product_id === productId)?.quantity ?? 0;
}

function add(product: Product): boolean {
    const line = cart.value.find((l) => l.product_id === product.id);

    if (product.stock - (line?.quantity ?? 0) <= 0) {
        return false;
    }

    if (line) {
        line.quantity = round2(line.quantity + 1);
    } else {
        cart.value.push({
            product_id: product.id,
            name: product.name,
            sku: product.sku,
            image: product.image_url,
            unit: product.unit,
            stock: product.stock,
            quantity: 1,
            unit_price: product.sell_price,
            list_price: product.sell_price,
        });
    }

    selectedId.value = product.id;
    scrollToSelected();

    return true;
}

const tableBody = ref<HTMLElement | null>(null);

function scrollToSelected() {
    nextTick(() =>
        tableBody.value
            ?.querySelector('[data-selected="true"]')
            ?.scrollIntoView({ block: 'nearest' }),
    );
}

function changeQty(delta: number) {
    const line = selected.value;

    if (!line) {
        return;
    }

    line.quantity = round2(line.quantity + delta);

    if (line.quantity <= 0) {
        voidLine();
    }
}

function voidLine() {
    const index = cart.value.findIndex(
        (l) => l.product_id === selectedId.value,
    );

    if (index === -1) {
        return;
    }

    cart.value.splice(index, 1);
    const next = cart.value[Math.min(index, cart.value.length - 1)];
    selectedId.value = next?.product_id ?? null;
}

function moveSelection(step: number) {
    if (!cart.value.length) {
        return;
    }

    const index = cart.value.findIndex(
        (l) => l.product_id === selectedId.value,
    );
    const next = Math.min(Math.max(index + step, 0), cart.value.length - 1);
    selectedId.value = cart.value[next].product_id;
    scrollToSelected();
}

function clearCart() {
    cart.value = [];
    selectedId.value = null;
    discountValue.value = 0;
    discountType.value = 'amount';
    form.reset();
    form.clearErrors();
}

// --- Number prompt (qty, price, discounts) ---------------------------------

type Ask = {
    title: string;
    label: string;
    hint?: string;
    value: string;
    apply: (raw: string) => void;
};
const ask = ref<Ask | null>(null);

function submitAsk() {
    if (ask.value) {
        ask.value.apply(ask.value.value.trim());
    }

    ask.value = null;
}

function askQty() {
    const line = selected.value;

    if (!line) {
        return;
    }

    ask.value = {
        title: `Quantity · ${line.name}`,
        label: `Quantity (${line.unit})`,
        value: String(line.quantity),
        apply: (raw) => {
            const n = Number(raw);

            if (Number.isFinite(n)) {
                line.quantity = round2(Math.max(n, 0));

                if (line.quantity === 0) {
                    voidLine();
                }
            }
        },
    };
}

function askPrice() {
    const line = selected.value;

    if (!line) {
        return;
    }

    ask.value = {
        title: `Price override · ${line.name}`,
        label: 'New unit price',
        hint: `List price ${money(line.list_price)}`,
        value: String(line.unit_price),
        apply: (raw) => {
            const n = Number(raw);

            if (Number.isFinite(n) && n >= 0) {
                line.unit_price = round2(n);
            }
        },
    };
}

function askLineDiscount() {
    const line = selected.value;

    if (!line) {
        return;
    }

    ask.value = {
        title: `Line discount · ${line.name}`,
        label: 'Discount per unit',
        hint: 'Type an amount, or a percent like 10%',
        value: '',
        apply: (raw) => {
            const n = parseFloat(raw);

            if (!Number.isFinite(n) || n < 0) {
                return;
            }

            const off = raw.endsWith('%')
                ? (line.list_price * Math.min(n, 100)) / 100
                : n;
            line.unit_price = round2(Math.max(line.list_price - off, 0));
        },
    };
}

function askSaleDiscount() {
    let current = '';

    if (discount.value) {
        current =
            discountType.value === 'percent'
                ? `${discountValue.value}%`
                : String(discountValue.value);
    }

    ask.value = {
        title: 'Discount on the whole sale',
        label: 'Discount',
        hint: 'Type an amount, or a percent like 5%',
        value: current,
        apply: (raw) => {
            const n = parseFloat(raw);
            discountType.value = raw.endsWith('%') ? 'percent' : 'amount';
            discountValue.value = Number.isFinite(n) && n > 0 ? n : 0;
        },
    };
}

// --- Search with results dropdown -------------------------------------------

const search = ref('');
const searchInput = ref<HTMLInputElement | null>(null);
const highlighted = ref(0);

const results = computed(() => {
    const q = search.value.trim().toLowerCase();

    if (!q) {
        return [];
    }

    return props.products
        .filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.sku ?? '').toLowerCase().includes(q),
        )
        .slice(0, 8);
});

watch(search, () => (highlighted.value = 0));

function onSearchKey(event: KeyboardEvent) {
    if (event.key === 'ArrowDown' && results.value.length) {
        event.preventDefault();
        highlighted.value = (highlighted.value + 1) % results.value.length;
    } else if (event.key === 'ArrowUp' && results.value.length) {
        event.preventDefault();
        highlighted.value =
            (highlighted.value - 1 + results.value.length) %
            results.value.length;
    } else if (event.key === 'Escape') {
        search.value = '';
    }
}

/** Enter adds an exact SKU/barcode match, otherwise the highlighted result. */
function onSearchEnter() {
    const q = search.value.trim();

    if (!q) {
        return;
    }

    const pick =
        findByCode(props.products, q) ??
        results.value[highlighted.value] ??
        null;

    if (pick) {
        addWithFeedback(pick);
        search.value = '';
    } else {
        beep(false);
        notify({ ok: false, text: `No product matches "${q}".`, code: q });
    }
}

function pickResult(product: Product) {
    addWithFeedback(product);
    search.value = '';
    searchInput.value?.focus();
}

// --- Scanner and status line ------------------------------------------------

type ScanNotice = { ok: boolean; text: string; code?: string };
const scanNotice = ref<ScanNotice | null>(null);
const showCamera = ref(false);

function notify(notice: ScanNotice) {
    scanNotice.value = notice;
}

function addByCode(code: string) {
    const product = findByCode(props.products, code);

    if (!product) {
        beep(false);
        notify({ ok: false, text: `No product has barcode ${code}.`, code });

        return;
    }

    addWithFeedback(product);
}

function addWithFeedback(product: Product) {
    if (!add(product)) {
        beep(false);
        notify({ ok: false, text: `${product.name} is out of stock.` });

        return;
    }

    beep(true);
    notify({
        ok: true,
        text: `${product.name}   ${qty(inCart(product.id))} × ${money(product.sell_price)}`,
    });
}

// --- Quick access (photo tiles) ---------------------------------------------

const showQuick = ref(false);
const quickCategory = ref<number | null>(null);
const quickProducts = computed(() =>
    props.products.filter(
        (p) =>
            quickCategory.value === null ||
            p.category_id === quickCategory.value,
    ),
);
const quickPreview = computed(() =>
    props.products.filter((p) => p.image_url).slice(0, 4),
);

// --- Hold / recall ----------------------------------------------------------

const HELD_KEY = 'sellpos.held';
const held = ref<HeldSale[]>([]);
const showRecall = ref(false);

onMounted(() => {
    try {
        held.value = JSON.parse(
            localStorage.getItem(HELD_KEY) ?? '[]',
        ) as HeldSale[];
    } catch {
        held.value = [];
    }
});

watch(held, (list) => localStorage.setItem(HELD_KEY, JSON.stringify(list)), {
    deep: true,
});

function hold() {
    if (!cart.value.length) {
        return;
    }

    held.value.push({
        id: Date.now(),
        at: new Date().toISOString(),
        customer_id: form.customer_id,
        lines: cart.value.map((l) => ({ ...l })),
        discountValue: discountValue.value,
        discountType: discountType.value,
    });
    clearCart();
    notify({ ok: true, text: 'Sale put on hold. Press F5 to recall it.' });
}

function recall(sale: HeldSale) {
    if (cart.value.length) {
        hold();
    }

    cart.value = sale.lines;
    form.customer_id = sale.customer_id;
    discountValue.value = sale.discountValue;
    discountType.value = sale.discountType;
    selectedId.value = sale.lines[sale.lines.length - 1]?.product_id ?? null;
    held.value = held.value.filter((h) => h.id !== sale.id);
    showRecall.value = false;
}

function discardHeld(id: number) {
    held.value = held.value.filter((h) => h.id !== id);
}

function heldTotal(sale: HeldSale): number {
    return sale.lines.reduce((s, l) => s + l.quantity * l.unit_price, 0);
}

function customerName(id: number | null): string {
    return props.customers.find((c) => c.id === id)?.name ?? 'Walk-in';
}

// --- Payment ----------------------------------------------------------------

const showPay = ref(false);
const payAmount = ref(0);
const payInput = ref<HTMLInputElement | null>(null);
const received = computed(() => Math.max(Number(payAmount.value) || 0, 0));
const change = computed(() =>
    round2(Math.max(received.value - total.value, 0)),
);
const due = computed(() => round2(Math.max(total.value - received.value, 0)));

const quickAmounts = computed(() => {
    const t = total.value;
    const set = new Set<number>([t]);

    for (const step of [100, 500, 1000]) {
        if (t > 0) {
            set.add(Math.ceil(t / step) * step);
        }
    }

    return [...set].sort((a, b) => a - b).slice(0, 4);
});

const canPay = computed(
    () => cart.value.length > 0 && overStock.value.length === 0,
);
const canComplete = computed(
    () =>
        canPay.value &&
        !form.processing &&
        !(due.value > 0 && !form.customer_id),
);

function openPay() {
    if (!canPay.value) {
        return;
    }

    payAmount.value = total.value;
    form.clearErrors();
    showPay.value = true;
    nextTick(() => payInput.value?.select());
}

function checkout() {
    if (!canComplete.value) {
        return;
    }

    form.items = cart.value.map((l) => ({
        product_id: l.product_id,
        quantity: l.quantity,
        unit_price: l.unit_price,
    }));
    form.discount = discount.value;
    form.received = received.value;

    form.post('/pos', {
        onSuccess: () => {
            showPay.value = false;
            clearCart();
        },
    });
}

function onCustomerSaved(id: number | null) {
    if (id) {
        form.customer_id = id;
    }
}

// --- Keyboard ---------------------------------------------------------------

const anyModal = computed(
    () =>
        showPay.value ||
        showQuick.value ||
        showRecall.value ||
        showCustomerModal.value ||
        ask.value !== null ||
        showCamera.value,
);

useBarcodeScanner((code) => {
    if (showPay.value) {
        beep(false);

        return;
    }

    addByCode(code);
    search.value = '';

    if (!anyModal.value) {
        searchInput.value?.focus();
    }
});

function onKey(event: KeyboardEvent) {
    const target = event.target as HTMLElement | null;
    // An empty search box doesn't count as typing, so line keys still work after a scan.
    const typing =
        !!target?.closest('input, select, textarea') &&
        !(target === searchInput.value && !search.value);

    if (event.key === 'F2') {
        event.preventDefault();
        searchInput.value?.focus();
    } else if (event.key === 'F4') {
        event.preventDefault();

        if (!anyModal.value) {
            hold();
        }
    } else if (event.key === 'F5') {
        event.preventDefault();

        if (!anyModal.value && held.value.length) {
            showRecall.value = true;
        }
    } else if (event.key === 'F10' || event.key === 'F9') {
        event.preventDefault();

        if (showPay.value) {
            checkout();
        } else if (!anyModal.value) {
            openPay();
        }
    } else if (anyModal.value || typing) {
        // Keys belong to the open dialog or the field being typed in.
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        moveSelection(event.key === 'ArrowDown' ? 1 : -1);
    } else if (event.key === '+' || event.key === '-') {
        event.preventDefault();
        changeQty(event.key === '+' ? 1 : -1);
    } else if (event.key === 'Delete') {
        event.preventDefault();
        voidLine();
    }
}

onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Head title="Checkout" />

    <div
        class="grid gap-3 lg:h-[calc(100vh-6rem)] lg:grid-cols-[minmax(0,1fr)_360px] xl:grid-cols-[minmax(0,1fr)_400px]"
    >
        <!-- Left: search, cart table, line actions -->
        <section class="flex min-h-0 min-w-0 flex-col gap-3">
            <!-- Toolbar -->
            <div class="card flex flex-wrap items-center gap-2 p-2.5">
                <div class="relative min-w-56 flex-1">
                    <Icon
                        name="search"
                        :size="16"
                        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-400"
                    />
                    <input
                        ref="searchInput"
                        v-model="search"
                        v-focus
                        class="input h-11 border-indigo-500/60 pl-9 text-[15px]"
                        placeholder="Scan or search (F2)"
                        autocomplete="off"
                        @keydown="onSearchKey"
                        @keydown.enter.prevent="onSearchEnter"
                    />

                    <!-- Results -->
                    <div
                        v-if="results.length"
                        class="absolute inset-x-0 top-full z-30 mt-1 overflow-hidden rounded-lg border border-slate-300 bg-panel shadow-lift"
                    >
                        <button
                            v-for="(p, i) in results"
                            :key="p.id"
                            class="flex w-full items-center gap-3 px-3 py-2 text-left"
                            :class="
                                i === highlighted
                                    ? 'bg-indigo-600 text-white'
                                    : 'hover:bg-slate-100'
                            "
                            @mouseenter="highlighted = i"
                            @mousedown.prevent="pickResult(p)"
                        >
                            <ProductThumb
                                :name="p.name"
                                :image="p.image_url"
                                size="sm"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block truncate text-sm font-medium"
                                    >{{ p.name }}</span
                                >
                                <span
                                    class="block text-xs"
                                    :class="
                                        i === highlighted
                                            ? 'text-white/75'
                                            : 'text-slate-500'
                                    "
                                    >{{ p.sku ?? 'No barcode' }} ·
                                    {{ qty(p.stock) }} {{ p.unit }} in
                                    stock</span
                                >
                            </span>
                            <span class="text-sm font-semibold tabular-nums">{{
                                money(p.sell_price)
                            }}</span>
                        </button>
                    </div>
                </div>
                <button class="btn h-11" :disabled="!cart.length" @click="hold">
                    Hold (F4)
                </button>
                <button
                    class="btn relative h-11"
                    :disabled="!held.length"
                    @click="showRecall = true"
                >
                    Recall (F5)
                    <span
                        v-if="held.length"
                        class="absolute -top-1.5 -right-1.5 flex size-5 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-slate-950"
                        >{{ held.length }}</span
                    >
                </button>
                <button class="btn h-11" @click="askSaleDiscount">
                    Discount
                </button>
                <button
                    class="btn h-11"
                    title="Scan with camera"
                    @click="showCamera = true"
                >
                    <Icon name="camera" :size="17" />
                </button>
            </div>

            <!-- Cart table -->
            <div class="card flex min-h-64 flex-1 flex-col overflow-hidden">
                <div ref="tableBody" class="min-h-0 flex-1 overflow-auto">
                    <table class="w-full text-sm">
                        <thead
                            class="sticky top-0 z-10 bg-slate-100 text-left text-xs font-semibold text-slate-600"
                        >
                            <tr>
                                <th class="w-12 px-4 py-3">#</th>
                                <th class="px-2 py-3">Name</th>
                                <th class="px-3 py-3 text-right">Qty</th>
                                <th class="px-3 py-3 text-right">Price</th>
                                <th class="px-4 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(line, i) in cart"
                                :key="line.product_id"
                                :data-selected="line.product_id === selectedId"
                                class="cursor-pointer border-b border-slate-200/70 transition-colors"
                                :class="
                                    line.product_id === selectedId
                                        ? 'bg-indigo-600 text-white'
                                        : 'text-slate-800 even:bg-slate-100/30 hover:bg-slate-100/70'
                                "
                                @click="selectedId = line.product_id"
                                @dblclick="askQty"
                            >
                                <td class="px-4 py-2.5 tabular-nums opacity-70">
                                    {{ i + 1 }}
                                </td>
                                <td class="px-2 py-2">
                                    <div class="flex items-center gap-3">
                                        <ProductThumb
                                            :name="line.name"
                                            :image="line.image"
                                            size="sm"
                                        />
                                        <div class="min-w-0">
                                            <div class="truncate font-semibold">
                                                {{ line.name }}
                                            </div>
                                            <div
                                                class="text-xs"
                                                :class="
                                                    line.product_id ===
                                                    selectedId
                                                        ? 'text-white/70'
                                                        : 'text-slate-500'
                                                "
                                            >
                                                {{ line.sku ?? line.unit }}
                                                <span
                                                    v-if="
                                                        line.unit_price !==
                                                        line.list_price
                                                    "
                                                    class="ml-1 font-medium"
                                                    :class="
                                                        line.product_id ===
                                                        selectedId
                                                            ? 'text-white'
                                                            : 'text-amber-600'
                                                    "
                                                    >· was
                                                    {{
                                                        money(line.list_price)
                                                    }}</span
                                                >
                                                <span
                                                    v-if="
                                                        line.quantity >
                                                        line.stock
                                                    "
                                                    class="ml-1 font-semibold"
                                                    :class="
                                                        line.product_id ===
                                                        selectedId
                                                            ? 'text-white'
                                                            : 'text-red-400'
                                                    "
                                                    >· only
                                                    {{ qty(line.stock) }} in
                                                    stock</span
                                                >
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td
                                    class="px-3 py-2 text-right font-medium tabular-nums"
                                >
                                    {{ qty(line.quantity) }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">
                                    {{ money(line.unit_price) }}
                                </td>
                                <td
                                    class="px-4 py-2 text-right font-semibold tabular-nums"
                                >
                                    {{ money(line.quantity * line.unit_price) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div
                        v-if="!cart.length"
                        class="flex flex-col items-center justify-center gap-3 py-16 text-center"
                    >
                        <span
                            class="flex size-14 items-center justify-center rounded-lg bg-slate-100 text-slate-400"
                        >
                            <Icon name="barcode" :size="28" />
                        </span>
                        <div>
                            <div class="font-medium text-slate-700">
                                Ready for the next customer
                            </div>
                            <div class="mt-1 text-sm text-slate-500">
                                Scan a barcode, search above, or open Quick
                                access.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Line actions -->
            <div class="flex flex-wrap gap-2">
                <button
                    class="btn h-11 w-12"
                    :disabled="!selected"
                    aria-label="Less"
                    @click="changeQty(-1)"
                >
                    <Icon name="minus" :size="18" />
                </button>
                <button
                    class="btn h-11 w-12"
                    :disabled="!selected"
                    aria-label="More"
                    @click="changeQty(1)"
                >
                    <Icon name="plus" :size="18" />
                </button>
                <button class="btn h-11" :disabled="!selected" @click="askQty">
                    Qty
                </button>
                <button
                    class="btn h-11"
                    :disabled="!selected"
                    @click="askLineDiscount"
                >
                    Line discount
                </button>
                <button
                    class="btn h-11"
                    :disabled="!selected"
                    @click="askPrice"
                >
                    Price override
                </button>
                <button
                    class="btn h-11"
                    :disabled="!selected"
                    @click="voidLine"
                >
                    Void line
                </button>
                <button
                    class="btn ml-auto h-11 text-red-400"
                    :disabled="!cart.length"
                    @click="clearCart"
                >
                    Clear sale
                </button>
            </div>

            <!-- Status line -->
            <div
                class="flex min-h-11 items-center gap-3 rounded-md border px-3 py-2 text-sm"
                :class="
                    !scanNotice
                        ? 'border-slate-200 bg-panel text-slate-500'
                        : scanNotice.ok
                          ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                          : 'border-red-200 bg-red-50 text-red-800'
                "
                role="status"
            >
                <template v-if="scanNotice">
                    <Icon
                        :name="scanNotice.ok ? 'check' : 'alert'"
                        :size="16"
                    />
                    <span class="flex-1 truncate whitespace-pre">{{
                        scanNotice.text
                    }}</span>
                    <Link
                        v-if="scanNotice.code"
                        :href="`/products?new=${encodeURIComponent(scanNotice.code)}`"
                        class="btn btn-sm"
                        >Add as new product</Link
                    >
                </template>
                <template v-else>
                    <span class="size-2 rounded-full bg-emerald-500" />
                    Scanner ready
                    <span class="ml-auto hidden gap-3 text-xs md:flex">
                        <span>↑ ↓ select line</span>
                        <span>+ − quantity</span>
                        <span>Del void</span>
                    </span>
                </template>
            </div>
        </section>

        <!-- Right: customer, totals, quick access, payment -->
        <aside class="flex min-h-0 flex-col gap-3">
            <div class="card flex items-center gap-2 p-2.5">
                <select
                    v-model="form.customer_id"
                    class="input h-11 flex-1 border-transparent bg-transparent text-[15px] font-medium"
                    aria-label="Customer"
                >
                    <option :value="null">Walk-in customer</option>
                    <option v-for="c in customers" :key="c.id" :value="c.id">
                        {{ c.name }}{{ c.phone ? ` · ${c.phone}` : '' }}
                    </option>
                </select>
                <button
                    class="btn size-11 px-0"
                    title="New customer"
                    @click="showCustomerModal = true"
                >
                    <Icon name="user-plus" :size="18" />
                </button>
            </div>

            <!-- Totals -->
            <div class="card p-4">
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <dt>Subtotal</dt>
                        <dd class="tabular-nums">{{ money(subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <dt>Discount</dt>
                        <dd class="text-emerald-400 tabular-nums">
                            {{ discount ? `− ${money(discount)}` : money(0) }}
                        </dd>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <dt>VAT {{ taxRate ? `(${taxRate}%)` : '' }}</dt>
                        <dd class="tabular-nums">{{ money(tax) }}</dd>
                    </div>
                </dl>
                <div class="mt-3 border-t border-slate-200 pt-3">
                    <div
                        class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        Total to pay
                    </div>
                    <div
                        class="mt-1 text-right text-5xl font-bold tracking-tight tabular-nums"
                    >
                        {{ money(total) }}
                    </div>
                    <div class="mt-1 text-right text-xs text-slate-500">
                        {{ qty(itemCount) }} items · {{ cart.length }} lines
                    </div>
                </div>
            </div>

            <!-- Quick access -->
            <button
                class="card group flex items-center gap-4 p-4 text-left transition-colors hover:border-slate-300 hover:bg-slate-100/60"
                @click="showQuick = true"
            >
                <span
                    v-if="quickPreview.length >= 4"
                    class="grid size-12 shrink-0 grid-cols-2 gap-0.5 overflow-hidden rounded-md"
                >
                    <img
                        v-for="p in quickPreview"
                        :key="p.id"
                        :src="p.image_url ?? ''"
                        alt=""
                        class="size-full object-cover"
                    />
                </span>
                <span
                    v-else
                    class="flex size-12 shrink-0 items-center justify-center rounded-md text-indigo-400"
                >
                    <Icon name="grid" :size="34" :stroke="1.5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-lg font-semibold"
                        >Quick access</span
                    >
                    <span class="block text-xs text-slate-500"
                        >{{ products.length }} products, tap to add</span
                    >
                </span>
                <Icon
                    name="expand"
                    :size="16"
                    class="text-slate-500 group-hover:text-slate-900"
                />
            </button>

            <div class="flex-1 max-lg:hidden" />

            <!-- Payment -->
            <div class="grid grid-cols-4 gap-2">
                <button
                    v-for="m in paymentMethods"
                    :key="m.value"
                    class="btn h-12 flex-col gap-0.5 px-1 text-xs"
                    :class="
                        form.payment_method === m.value
                            ? 'border-indigo-500 bg-indigo-100 text-indigo-800'
                            : ''
                    "
                    @click="form.payment_method = m.value"
                >
                    <Icon :name="methodIcons[m.value]" :size="17" />
                    {{ methodNames[m.value] }}
                </button>
            </div>
            <button
                class="sticky bottom-[4.5rem] flex h-16 w-full items-center justify-center gap-3 rounded-lg bg-emerald-600 text-xl font-semibold text-white shadow-lift transition-colors hover:bg-emerald-500 active:translate-y-px disabled:cursor-not-allowed disabled:opacity-40 lg:static lg:h-20 lg:shadow-none"
                :disabled="!canPay"
                @click="openPay"
            >
                PAY (F10)
                <span
                    v-if="cart.length"
                    class="text-base font-medium opacity-80"
                    >· {{ money(total) }}</span
                >
            </button>
        </aside>
    </div>

    <!-- Payment dialog -->
    <Modal
        :show="showPay"
        :title="`Payment · ${methodNames[form.payment_method]}`"
        @close="showPay = false"
    >
        <form class="space-y-4" @submit.prevent="checkout">
            <div
                class="flex items-baseline justify-between rounded-lg bg-slate-100 px-4 py-3"
            >
                <span class="text-sm text-slate-600">Total to pay</span>
                <span class="text-3xl font-bold tabular-nums">{{
                    money(total)
                }}</span>
            </div>

            <div class="grid grid-cols-4 gap-2">
                <button
                    v-for="m in paymentMethods"
                    :key="m.value"
                    type="button"
                    class="btn h-11 text-xs"
                    :class="
                        form.payment_method === m.value
                            ? 'border-indigo-500 bg-indigo-100 text-indigo-800'
                            : ''
                    "
                    @click="form.payment_method = m.value"
                >
                    <Icon :name="methodIcons[m.value]" :size="16" />
                    {{ methodNames[m.value] }}
                </button>
            </div>

            <div>
                <label class="label" for="pay-received">Amount received</label>
                <div class="relative">
                    <span
                        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-lg text-slate-500"
                        >{{ page.props.store.currency }}</span
                    >
                    <input
                        id="pay-received"
                        ref="payInput"
                        v-model.number="payAmount"
                        type="number"
                        min="0"
                        step="any"
                        class="input no-spin h-14 pl-9 text-2xl font-bold tabular-nums"
                    />
                </div>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button
                        v-for="amount in quickAmounts"
                        :key="amount"
                        type="button"
                        class="btn btn-sm tabular-nums"
                        @click="payAmount = amount"
                    >
                        {{ money(amount) }}
                    </button>
                    <button
                        type="button"
                        class="btn btn-sm text-red-400"
                        @click="payAmount = 0"
                    >
                        Full due
                    </button>
                </div>
            </div>

            <div
                class="flex items-center justify-between rounded-lg px-4 py-3"
                :class="
                    due > 0
                        ? 'bg-red-50 text-red-700'
                        : 'bg-emerald-50 text-emerald-700'
                "
            >
                <span class="text-sm font-medium">{{
                    due > 0 ? 'Due (on credit)' : 'Change to return'
                }}</span>
                <span class="text-2xl font-bold tabular-nums">{{
                    money(due > 0 ? due : change)
                }}</span>
            </div>

            <div v-if="due > 0">
                <label class="label" for="pay-customer"
                    >Customer (needed for due)</label
                >
                <select
                    id="pay-customer"
                    v-model="form.customer_id"
                    class="input"
                >
                    <option :value="null">Choose a customer…</option>
                    <option v-for="c in customers" :key="c.id" :value="c.id">
                        {{ c.name }}{{ c.phone ? ` · ${c.phone}` : '' }}
                    </option>
                </select>
                <p v-if="form.errors.customer_id" class="field-error">
                    {{ form.errors.customer_id }}
                </p>
            </div>

            <input
                v-model="form.note"
                class="input"
                placeholder="Note (optional)"
            />

            <p v-if="form.errors.items" class="field-error">
                {{ form.errors.items }}
            </p>

            <button
                type="submit"
                class="btn btn-success h-14 w-full text-lg font-semibold"
                :disabled="!canComplete"
            >
                <Icon name="check" :size="20" :stroke="2.5" />
                Complete sale (Enter)
            </button>
        </form>
    </Modal>

    <!-- Quick access -->
    <Modal
        :show="showQuick"
        title="Quick access"
        width="max-w-5xl"
        @close="showQuick = false"
    >
        <div class="-mx-1 mb-4 flex gap-1.5 overflow-x-auto px-1 pb-1">
            <button
                class="chip shrink-0"
                :class="quickCategory === null ? 'chip-active' : ''"
                @click="quickCategory = null"
            >
                All
            </button>
            <button
                v-for="c in categories"
                :key="c.id"
                class="chip shrink-0"
                :class="quickCategory === c.id ? 'chip-active' : ''"
                @click="quickCategory = c.id"
            >
                {{ c.name }}
            </button>
        </div>
        <div
            class="grid max-h-[62vh] grid-cols-2 gap-3 overflow-y-auto pr-1 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5"
        >
            <button
                v-for="p in quickProducts"
                :key="p.id"
                class="relative flex flex-col overflow-hidden rounded-lg border bg-slate-100/50 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                :class="
                    inCart(p.id)
                        ? 'border-indigo-500 ring-1 ring-indigo-500'
                        : 'border-slate-200 hover:border-slate-400'
                "
                :disabled="p.stock - inCart(p.id) <= 0"
                @click="addWithFeedback(p)"
            >
                <ProductThumb :name="p.name" :image="p.image_url" size="lg" />
                <span
                    v-if="inCart(p.id)"
                    class="absolute top-2 right-2 flex h-6 min-w-6 items-center justify-center rounded-md bg-indigo-600 px-1.5 text-xs font-bold text-white tabular-nums"
                    >{{ qty(inCart(p.id)) }}</span
                >
                <span class="flex flex-1 flex-col p-2.5">
                    <span
                        class="line-clamp-2 text-sm leading-snug font-medium"
                        >{{ p.name }}</span
                    >
                    <span
                        class="mt-auto flex items-baseline justify-between gap-2 pt-1.5"
                    >
                        <span
                            class="font-semibold text-indigo-400 tabular-nums"
                            >{{ money(p.sell_price) }}</span
                        >
                        <span
                            class="text-xs tabular-nums"
                            :class="
                                p.stock <= 0
                                    ? 'text-red-400'
                                    : p.stock <= p.alert_quantity
                                      ? 'text-amber-600'
                                      : 'text-slate-500'
                            "
                            >{{ qty(p.stock) }} {{ p.unit }}</span
                        >
                    </span>
                </span>
            </button>
        </div>
        <div
            class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4"
        >
            <span class="text-sm text-slate-500"
                >{{ qty(itemCount) }} items · {{ money(total) }}</span
            >
            <button class="btn btn-primary" @click="showQuick = false">
                Done
            </button>
        </div>
    </Modal>

    <!-- Recall held sales -->
    <Modal :show="showRecall" title="Held sales" @close="showRecall = false">
        <ul
            class="divide-y divide-slate-200 overflow-hidden rounded-lg border border-slate-200"
        >
            <li
                v-for="h in held"
                :key="h.id"
                class="flex items-center gap-3 px-4 py-3"
            >
                <div class="min-w-0 flex-1">
                    <div class="font-medium">
                        {{ customerName(h.customer_id) }}
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ formatDateTime(h.at) }} · {{ h.lines.length }} lines
                        · {{ money(heldTotal(h)) }}
                    </div>
                </div>
                <button
                    class="btn btn-sm btn-danger"
                    title="Discard"
                    @click="discardHeld(h.id)"
                >
                    <Icon name="trash" :size="14" />
                </button>
                <button class="btn btn-sm btn-primary" @click="recall(h)">
                    Recall
                </button>
            </li>
            <li
                v-if="!held.length"
                class="px-4 py-8 text-center text-sm text-slate-500"
            >
                No sales on hold.
            </li>
        </ul>
    </Modal>

    <!-- Number prompt -->
    <Modal
        :show="ask !== null"
        :title="ask?.title ?? ''"
        width="max-w-sm"
        @close="ask = null"
    >
        <form v-if="ask" class="space-y-4" @submit.prevent="submitAsk">
            <div>
                <label class="label" for="ask-value">{{ ask.label }}</label>
                <input
                    id="ask-value"
                    v-model="ask.value"
                    v-focus
                    class="input h-12 text-xl font-semibold tabular-nums"
                    inputmode="decimal"
                />
                <p v-if="ask.hint" class="mt-1.5 text-xs text-slate-500">
                    {{ ask.hint }}
                </p>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn" @click="ask = null">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>
    </Modal>

    <CustomerModal
        :show="showCustomerModal"
        @close="showCustomerModal = false"
        @saved="onCustomerSaved"
    />

    <CameraScanner
        v-if="showCamera"
        :show="showCamera"
        title="Scan items with camera"
        continuous
        @close="showCamera = false"
        @detected="addByCode"
    />
</template>
