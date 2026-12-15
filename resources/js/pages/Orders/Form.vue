<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CustomerModal from '@/components/CustomerModal.vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import ProductPicker from '@/components/ProductPicker.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { paymentMethods, qty, round2, useMoney } from '@/lib/format';
import type { Customer, Order, PaymentMethod, Product } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    order: Order | null;
    products: Product[];
    customers: Customer[];
}>();

type Line = {
    product_id: number;
    name: string;
    unit: string;
    quantity: number;
    unit_price: number;
};

const money = useMoney();
const showCustomerModal = ref(false);

const form = useForm({
    customer_id: (props.order?.customer_id ?? null) as number | null,
    delivery_date: props.order?.delivery_date ?? '',
    items: (props.order?.items ?? []).map((i) => ({
        product_id: i.product_id ?? 0,
        name: i.name,
        unit: i.unit,
        quantity: i.quantity,
        unit_price: i.unit_price,
    })) as Line[],
    discount: props.order?.discount ?? 0,
    advance: props.order?.advance ?? 0,
    advance_method: (props.order?.advance_method ?? 'cash') as PaymentMethod,
    note: props.order?.note ?? '',
});

const subtotal = computed(() =>
    round2(form.items.reduce((s, l) => s + l.quantity * l.unit_price, 0)),
);
const total = computed(() =>
    round2(Math.max(subtotal.value - (Number(form.discount) || 0), 0)),
);
const balance = computed(() =>
    round2(Math.max(total.value - (Number(form.advance) || 0), 0)),
);

function addProduct(product: { id: number }) {
    const full = props.products.find((p) => p.id === product.id);

    if (!full) {
        return;
    }

    const line = form.items.find((l) => l.product_id === full.id);

    if (line) {
        line.quantity += 1;
    } else {
        form.items.push({
            product_id: full.id,
            name: full.name,
            unit: full.unit,
            quantity: 1,
            unit_price: full.sell_price,
        });
    }
}

function submit() {
    if (props.order) {
        form.put(`/orders/${props.order.id}`);
    } else {
        form.post('/orders');
    }
}
</script>

<template>
    <Head :title="order ? `Edit ${order.order_no}` : 'New order'" />

    <PageHeader
        :title="order ? `Edit order ${order.order_no}` : 'New order'"
        subtitle="Stock is taken out only when the order is delivered"
        :back="order ? `/orders/${order.id}` : '/orders'"
    />

    <form class="grid gap-6 lg:grid-cols-[1fr_340px]" @submit.prevent="submit">
        <div class="card p-5">
            <h2 class="mb-3 font-semibold">Items</h2>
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
                            <th class="w-32">Unit price</th>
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
                                    In stock:
                                    {{
                                        qty(
                                            products.find(
                                                (p) => p.id === line.product_id,
                                            )?.stock ?? 0,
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
                                    v-model.number="line.unit_price"
                                    type="number"
                                    min="0"
                                    step="any"
                                    class="input py-1"
                                />
                            </td>
                            <td class="text-right tabular-nums">
                                {{ money(line.quantity * line.unit_price) }}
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

        <div class="space-y-4">
            <div class="card space-y-4 p-5">
                <div>
                    <label class="label" for="o-customer">Customer *</label>
                    <div class="flex gap-2">
                        <select
                            id="o-customer"
                            v-model="form.customer_id"
                            class="input"
                        >
                            <option :value="null" disabled>
                                Select customer
                            </option>
                            <option
                                v-for="c in customers"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}{{ c.phone ? ` · ${c.phone}` : '' }}
                            </option>
                        </select>
                        <button
                            type="button"
                            class="btn"
                            title="Add customer"
                            @click="showCustomerModal = true"
                        >
                            <Icon name="plus" :size="16" />
                        </button>
                    </div>
                    <p v-if="form.errors.customer_id" class="field-error">
                        {{ form.errors.customer_id }}
                    </p>
                </div>
                <div>
                    <label class="label" for="o-date">Delivery date</label>
                    <input
                        id="o-date"
                        v-model="form.delivery_date"
                        type="date"
                        class="input"
                    />
                </div>
                <div>
                    <label class="label" for="o-note"
                        >Note / delivery instructions</label
                    >
                    <textarea
                        id="o-note"
                        v-model="form.note"
                        rows="3"
                        class="input"
                    />
                </div>
            </div>

            <div class="card space-y-3 p-5">
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="tabular-nums">{{ money(subtotal) }}</span>
                </div>
                <div>
                    <label class="label" for="o-discount">Discount</label>
                    <input
                        id="o-discount"
                        v-model.number="form.discount"
                        type="number"
                        min="0"
                        step="any"
                        class="input"
                    />
                </div>
                <div
                    class="flex justify-between border-t border-slate-200 pt-2 font-semibold"
                >
                    <span>Total</span
                    ><span class="tabular-nums">{{ money(total) }}</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="label" for="o-advance"
                            >Advance paid</label
                        >
                        <input
                            id="o-advance"
                            v-model.number="form.advance"
                            type="number"
                            min="0"
                            step="any"
                            class="input"
                        />
                    </div>
                    <div>
                        <label class="label" for="o-method">Method</label>
                        <select
                            id="o-method"
                            v-model="form.advance_method"
                            class="input"
                        >
                            <option
                                v-for="m in paymentMethods"
                                :key="m.value"
                                :value="m.value"
                            >
                                {{ m.label }}
                            </option>
                        </select>
                    </div>
                </div>
                <div
                    class="flex justify-between rounded-lg bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800"
                >
                    <span>Balance on delivery</span
                    ><span class="tabular-nums">{{ money(balance) }}</span>
                </div>
                <button
                    type="submit"
                    class="btn btn-primary w-full"
                    :disabled="form.processing || !form.items.length"
                >
                    {{ order ? 'Save changes' : 'Create order' }}
                </button>
            </div>
        </div>
    </form>

    <CustomerModal
        :show="showCustomerModal"
        @close="showCustomerModal = false"
        @saved="(id) => id && (form.customer_id = id)"
    />
</template>
