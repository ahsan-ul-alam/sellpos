<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { defineAsyncComponent, onMounted, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import Modal from '@/components/Modal.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import ProductThumb from '@/components/ProductThumb.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { qty, useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Category, Paginated, Product } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    products: Paginated<Product>;
    categories: Category[];
    filters: { search: string; category: string; stock: string };
    summary: { count: number; stock_value: number; low: number };
}>();

const money = useMoney();
const { filters } = useFilters('/products', props.filters);

// Product create / edit
const showProduct = ref(false);
const editing = ref<Product | null>(null);
const form = useForm({
    name: '',
    sku: '',
    category_id: null as number | null,
    unit: 'pcs',
    cost_price: 0,
    sell_price: 0,
    stock: 0,
    alert_quantity: 5,
    is_active: true,
    photo: null as File | null,
    remove_photo: false,
});

// What the photo box shows: a fresh pick, the saved photo, or nothing.
const photoPreview = ref<string | null>(null);

function onPhoto(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.photo = file;
    form.remove_photo = false;

    if (photoPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(photoPreview.value);
    }

    photoPreview.value = file ? URL.createObjectURL(file) : null;
}

function clearPhoto() {
    form.photo = null;
    form.remove_photo = true;
    photoPreview.value = null;
}

function openProduct(product: Product | null) {
    editing.value = product;
    form.clearErrors();
    form.photo = null;
    form.remove_photo = false;
    photoPreview.value = product?.image_url ?? null;
    form.name = product?.name ?? '';
    form.sku = product?.sku ?? '';
    form.category_id = product?.category_id ?? null;
    form.unit = product?.unit ?? 'pcs';
    form.cost_price = product?.cost_price ?? 0;
    form.sell_price = product?.sell_price ?? 0;
    form.stock = product?.stock ?? 0;
    form.alert_quantity = product?.alert_quantity ?? 5;
    form.is_active = product?.is_active ?? true;
    showProduct.value = true;
}

function saveProduct() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (showProduct.value = false),
    };

    if (editing.value) {
        // Files can't go with PUT; send POST and let Laravel treat it as PUT.
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            `/products/${editing.value.id}`,
            { ...options, forceFormData: true },
        );
    } else {
        form.transform((data) => data).post('/products', options);
    }
}

function deleteProduct(product: Product) {
    if (confirm(`Delete ${product.name}?`)) {
        router.delete(`/products/${product.id}`, { preserveScroll: true });
    }
}

// One-click photo from the list: pick a file and it uploads straight away.
const uploadingId = ref<number | null>(null);

function quickPhoto(product: Product, event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    uploadingId.value = product.id;
    router.post(
        `/products/${product.id}/photo`,
        { photo: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) =>
                alert(errors.photo ?? 'Could not upload the photo.'),
            onFinish: () => {
                uploadingId.value = null;
                input.value = '';
            },
        },
    );
}

function stockStatus(p: Product): string | null {
    if (!p.is_active) {
        return 'inactive';
    }

    if (p.stock <= 0) {
        return 'out';
    }

    return p.stock <= p.alert_quantity ? 'low' : null;
}

// Categories
// Barcode: fill the SKU from the camera, or from "Add as new product" on the till.
const showSkuCamera = ref(false);
const CameraScanner = defineAsyncComponent(
    () => import('@/components/CameraScanner.vue'),
);

onMounted(() => {
    const code = new URLSearchParams(window.location.search).get('new');

    if (code) {
        openProduct(null);
        form.sku = code;
    }
});

const showCategories = ref(false);
const categoryForm = useForm({ name: '' });

function addCategory() {
    categoryForm.post('/categories', {
        preserveScroll: true,
        onSuccess: () => categoryForm.reset(),
    });
}

function renameCategory(category: Category) {
    const name = prompt('New name', category.name);

    if (name && name !== category.name) {
        router.put(
            `/categories/${category.id}`,
            { name },
            { preserveScroll: true },
        );
    }
}

function deleteCategory(category: Category) {
    if (
        confirm(
            `Delete category ${category.name}? Its products stay, uncategorised.`,
        )
    ) {
        router.delete(`/categories/${category.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Products" />

    <PageHeader
        title="Products & stock"
        subtitle="Catalogue, prices and stock levels"
    >
        <button class="btn" @click="showCategories = true">Categories</button>
        <Link href="/purchases/create" class="btn"
            ><Icon name="truck" :size="16" /> Stock in</Link
        >
        <button class="btn btn-primary" @click="openProduct(null)">
            <Icon name="plus" :size="16" /> New product
        </button>
    </PageHeader>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard
            label="Products"
            :value="summary.count"
            icon="box"
            tone="indigo"
        />
        <StatCard
            label="Stock value (at cost)"
            :value="money(summary.stock_value)"
            icon="cash"
            tone="emerald"
        />
        <StatCard
            label="Low or out of stock"
            :value="summary.low"
            icon="alert"
            tone="amber"
        />
    </div>

    <div class="card overflow-hidden">
        <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-3">
            <input
                v-model="filters.search"
                class="input"
                placeholder="Search name or SKU"
            />
            <select v-model="filters.category" class="input">
                <option value="">All categories</option>
                <option
                    v-for="c in categories"
                    :key="c.id"
                    :value="String(c.id)"
                >
                    {{ c.name }}
                </option>
            </select>
            <select v-model="filters.stock" class="input">
                <option value="">Any stock level</option>
                <option value="low">Low stock</option>
                <option value="out">Out of stock</option>
            </select>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-right">Cost</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Margin</th>
                        <th class="text-right">Stock</th>
                        <th />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="p in products.data"
                        :key="p.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <div class="flex items-center gap-3">
                                <label
                                    class="group relative block cursor-pointer"
                                    :title="
                                        p.image_url
                                            ? 'Change photo'
                                            : 'Add photo'
                                    "
                                >
                                    <ProductThumb
                                        :name="p.name"
                                        :image="p.image_url"
                                        size="md"
                                    />
                                    <span
                                        class="absolute inset-0 flex items-center justify-center rounded-md bg-black/55 text-white opacity-0 transition-opacity group-hover:opacity-100"
                                        :class="
                                            uploadingId === p.id
                                                ? 'opacity-100'
                                                : ''
                                        "
                                    >
                                        <Icon
                                            :name="
                                                uploadingId === p.id
                                                    ? 'clock'
                                                    : 'camera'
                                            "
                                            :size="16"
                                        />
                                    </span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="sr-only"
                                        @change="quickPhoto(p, $event)"
                                    />
                                </label>
                                <div>
                                    <div class="font-medium text-slate-900">
                                        {{ p.name }}
                                    </div>
                                    <div class="text-xs text-slate-400">
                                        {{ p.sku ?? 'No SKU' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-slate-500">
                            {{ p.category?.name ?? '—' }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(p.cost_price) }}
                        </td>
                        <td class="text-right font-medium tabular-nums">
                            {{ money(p.sell_price) }}
                        </td>
                        <td class="text-right text-slate-500 tabular-nums">
                            {{
                                p.sell_price > 0
                                    ? Math.round(
                                          ((p.sell_price - p.cost_price) /
                                              p.sell_price) *
                                              100,
                                      )
                                    : 0
                            }}%
                        </td>
                        <td class="text-right">
                            <div class="tabular-nums">
                                {{ qty(p.stock) }} {{ p.unit }}
                            </div>
                            <StatusBadge
                                v-if="stockStatus(p)"
                                :status="stockStatus(p)!"
                            />
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <button
                                class="btn btn-sm"
                                title="Edit"
                                @click="openProduct(p)"
                            >
                                <Icon name="edit" :size="14" />
                            </button>
                            <button
                                class="btn btn-sm btn-danger ml-1"
                                title="Delete"
                                @click="deleteProduct(p)"
                            >
                                <Icon name="trash" :size="14" />
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!products.data.length">
                        <td
                            colspan="7"
                            class="py-10 text-center text-slate-400"
                        >
                            No products found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="products" />
    </div>

    <Modal
        :show="showProduct"
        :title="editing ? 'Edit product' : 'New product'"
        width="max-w-2xl"
        @close="showProduct = false"
    >
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="saveProduct">
            <!-- Photo -->
            <div class="flex items-center gap-4 sm:col-span-2">
                <label
                    class="group relative flex size-24 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-lg border border-dashed border-slate-300 bg-slate-50 text-slate-400 transition-colors hover:border-indigo-500 hover:text-indigo-600"
                    title="Choose photo"
                >
                    <img
                        v-if="photoPreview"
                        :src="photoPreview"
                        alt="Product photo"
                        class="size-full object-cover"
                    />
                    <Icon v-else name="image" :size="28" />
                    <input
                        type="file"
                        accept="image/*"
                        class="sr-only"
                        @change="onPhoto"
                    />
                </label>
                <div class="text-sm">
                    <div class="font-bold text-slate-800">Product photo</div>
                    <div class="text-xs text-slate-500">
                        Optional. Shows on the till. JPG or PNG, up to 4 MB.
                    </div>
                    <button
                        v-if="photoPreview"
                        type="button"
                        class="mt-2 text-xs font-bold text-red-600 hover:underline"
                        @click="clearPhoto"
                    >
                        Remove photo
                    </button>
                    <p v-if="form.errors.photo" class="field-error">
                        {{ form.errors.photo }}
                    </p>
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="p-name">Name *</label>
                <input id="p-name" v-model="form.name" v-focus class="input" />
                <p v-if="form.errors.name" class="field-error">
                    {{ form.errors.name }}
                </p>
            </div>
            <div>
                <label class="label" for="p-sku">SKU / barcode</label>
                <div class="flex gap-2">
                    <!-- Enter is blocked so a scanner's Enter doesn't save the form early. -->
                    <input
                        id="p-sku"
                        v-model="form.sku"
                        class="input"
                        placeholder="Scan or type"
                        @keydown.enter.prevent
                    />
                    <button
                        type="button"
                        class="btn"
                        title="Scan barcode with camera"
                        @click="showSkuCamera = true"
                    >
                        <Icon name="camera" :size="16" />
                    </button>
                </div>
                <p v-if="form.errors.sku" class="field-error">
                    {{ form.errors.sku }}
                </p>
            </div>
            <div>
                <label class="label" for="p-cat">Category</label>
                <select id="p-cat" v-model="form.category_id" class="input">
                    <option :value="null">Uncategorised</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">
                        {{ c.name }}
                    </option>
                </select>
            </div>
            <div>
                <label class="label" for="p-cost">Cost price *</label>
                <input
                    id="p-cost"
                    v-model.number="form.cost_price"
                    type="number"
                    min="0"
                    step="any"
                    class="input"
                />
                <p v-if="form.errors.cost_price" class="field-error">
                    {{ form.errors.cost_price }}
                </p>
            </div>
            <div>
                <label class="label" for="p-price">Selling price *</label>
                <input
                    id="p-price"
                    v-model.number="form.sell_price"
                    type="number"
                    min="0"
                    step="any"
                    class="input"
                />
                <p v-if="form.errors.sell_price" class="field-error">
                    {{ form.errors.sell_price }}
                </p>
            </div>
            <div>
                <label class="label" for="p-unit">Unit</label>
                <select id="p-unit" v-model="form.unit" class="input">
                    <option
                        v-for="u in [
                            'pcs',
                            'kg',
                            'g',
                            'litre',
                            'ml',
                            'box',
                            'pack',
                            'dozen',
                            'metre',
                        ]"
                        :key="u"
                        :value="u"
                    >
                        {{ u }}
                    </option>
                </select>
            </div>
            <div>
                <label class="label" for="p-stock">Current stock</label>
                <input
                    id="p-stock"
                    v-model.number="form.stock"
                    type="number"
                    step="any"
                    class="input"
                />
                <p class="mt-1 text-xs text-slate-400">
                    Use Purchases to add new stock with a record.
                </p>
            </div>
            <div>
                <label class="label" for="p-alert">Low stock alert at</label>
                <input
                    id="p-alert"
                    v-model.number="form.alert_quantity"
                    type="number"
                    min="0"
                    step="any"
                    class="input"
                />
            </div>
            <label class="flex items-center gap-2 self-end pb-2 text-sm">
                <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="rounded border-slate-300"
                />
                Available for sale
            </label>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <button type="button" class="btn" @click="showProduct = false">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-primary"
                    :disabled="form.processing"
                >
                    Save product
                </button>
            </div>
        </form>
    </Modal>

    <Modal
        :show="showCategories"
        title="Categories"
        @close="showCategories = false"
    >
        <form class="mb-4 flex gap-2" @submit.prevent="addCategory">
            <input
                v-model="categoryForm.name"
                class="input"
                placeholder="New category name"
            />
            <button class="btn btn-primary" :disabled="categoryForm.processing">
                Add
            </button>
        </form>
        <p v-if="categoryForm.errors.name" class="field-error -mt-2 mb-3">
            {{ categoryForm.errors.name }}
        </p>
        <ul
            class="divide-y divide-slate-100 rounded-lg border border-slate-200"
        >
            <li
                v-for="c in categories"
                :key="c.id"
                class="flex items-center justify-between px-3 py-2 text-sm"
            >
                <span
                    >{{ c.name }}
                    <span class="text-xs text-slate-400"
                        >({{ c.products_count }})</span
                    ></span
                >
                <span class="flex gap-1">
                    <button class="btn btn-sm" @click="renameCategory(c)">
                        <Icon name="edit" :size="14" />
                    </button>
                    <button
                        class="btn btn-sm btn-danger"
                        @click="deleteCategory(c)"
                    >
                        <Icon name="trash" :size="14" />
                    </button>
                </span>
            </li>
            <li
                v-if="!categories.length"
                class="px-3 py-4 text-center text-sm text-slate-400"
            >
                No categories yet.
            </li>
        </ul>
    </Modal>

    <CameraScanner
        v-if="showSkuCamera"
        :show="showSkuCamera"
        title="Scan product barcode"
        @close="showSkuCamera = false"
        @detected="(code) => (form.sku = code)"
    />
</template>
