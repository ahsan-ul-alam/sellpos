<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import ProductPicker from '@/components/ProductPicker.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { qty, round2, today, useMoney } from '@/lib/format';
import type { Product } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{ products: Product[] }>();

type Line = {
    product_id: number;
    name: string;
    unit: string;
    stock: number;
    quantity: number;
    unit_cost: number;
};

const money = useMoney();
const form = useForm({
    supplier: '',
    reference_no: '',
    purchased_at: today(),
    note: '',
    items: [] as Line[],
});

const total = computed(() =>
    round2(form.items.reduce((s, l) => s + l.quantity * l.unit_cost, 0)),
);

function addProduct(picked: { id: number }) {
    const product = props.products.find((p) => p.id === picked.id);

    if (!product) {
        return;
    }

    const line = form.items.find((l) => l.product_id === product.id);

    if (line) {
        line.quantity += 1;
    } else {
        form.items.push({
            product_id: product.id,
            name: product.name,
            unit: product.unit,
            stock: product.stock,
            quantity: 1,
            unit_cost: product.cost_price,
        });
    }
}

function submit() {
    form.post('/purchases');
}
</script>

<template>
    <Head title="New purchase" />

    <PageHeader
        title="New purchase"
        subtitle="Received stock is added to products right away"
        back="/purchases"
    />

    <form class="grid gap-6 lg:grid-cols-[1fr_320px]" @submit.prevent="submit">
        <div class="card p-5">
            <h2 class="mb-3 font-semibold">Products received</h2>
            <ProductPicker :products="products" @pick="addProduct" />
            <p v-if="form.errors.items" class="field-error">
                {{ form.errors.items }}
            </p>

            <div class="mt-4 overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="w-28">Qty</th>
                            <th class="w-32">Unit cost</th>
                            <th class="text-right">Total</th>
                            <th class="w-10" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(line, i) in form.items"
                            :key="line.product_id"
                        >
                            <td>
                                {{ line.name }}
                                <div class="text-xs text-slate-400">
                                    Stock {{ qty(line.stock) }} →
                                    {{
                                        qty(
                                            line.stock +
                                                (Number(line.quantity) || 0),
                                        )
                                    }}
                                    {{ line.unit }}
                                </div>
                            </td>
                            <td>
                                <input
                                    v-model.number="line.quantity"
                                    type="number"
                                    min="0"
                                    step="any"
                                    class="input py-1"
                                />
                            </td>
                            <td>
                                <input
                                    v-model.number="line.unit_cost"
                                    type="number"
                                    min="0"
                                    step="any"
                                    class="input py-1"
                                />
                            </td>
                            <td class="text-right tabular-nums">
                                {{ money(line.quantity * line.unit_cost) }}
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="text-slate-400 hover:text-red-600"
                                    aria-label="Remove"
                                    @click="form.items.splice(i, 1)"
                                >
                                    <Icon name="trash" :size="16" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!form.items.length">
                            <td
                                colspan="5"
                                class="py-8 text-center text-slate-400"
                            >
                                Search above to add products.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card h-fit space-y-4 p-5">
            <div>
                <label class="label" for="pu-supplier">Supplier</label>
                <input id="pu-supplier" v-model="form.supplier" class="input" />
            </div>
            <div>
                <label class="label" for="pu-ref">Reference / bill no</label>
                <input id="pu-ref" v-model="form.reference_no" class="input" />
            </div>
            <div>
                <label class="label" for="pu-date">Date *</label>
                <input
                    id="pu-date"
                    v-model="form.purchased_at"
                    type="date"
                    class="input"
                />
                <p v-if="form.errors.purchased_at" class="field-error">
                    {{ form.errors.purchased_at }}
                </p>
            </div>
            <div>
                <label class="label" for="pu-note">Note</label>
                <textarea
                    id="pu-note"
                    v-model="form.note"
                    rows="2"
                    class="input"
                />
            </div>
            <div
                class="flex justify-between border-t border-slate-200 pt-3 font-semibold"
            >
                <span>Total cost</span
                ><span class="tabular-nums">{{ money(total) }}</span>
            </div>
            <button
                type="submit"
                class="btn btn-primary w-full"
                :disabled="form.processing || !form.items.length"
            >
                Save purchase &amp; add stock
            </button>
        </div>
    </form>
</template>
