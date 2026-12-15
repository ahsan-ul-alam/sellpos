<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import Modal from '@/components/Modal.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    formatDate,
    formatDateTime,
    methodLabel,
    paymentMethods,
    qty,
    round2,
    useMoney,
} from '@/lib/format';
import type { Order, OrderStatus, PaymentMethod } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{ order: Order }>();

const page = usePage();
const money = useMoney();
const isOpen = computed(
    () => !['completed', 'cancelled'].includes(props.order.status),
);
const balance = computed(() =>
    round2(Math.max(props.order.total - props.order.advance, 0)),
);

const steps: { value: OrderStatus; label: string }[] = [
    { value: 'pending', label: 'Pending' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'ready', label: 'Ready' },
];

function setStatus(status: OrderStatus) {
    if (status === 'cancelled' && !confirm('Cancel this order?')) {
        return;
    }

    router.patch(
        `/orders/${props.order.id}/status`,
        { status },
        { preserveScroll: true },
    );
}

const showDeliver = ref(false);
const deliver = useForm({
    received: balance.value,
    method: 'cash' as PaymentMethod,
});

// Stock or state problems come back under keys that are not form fields.
const deliverError = computed(() => {
    const errors = deliver.errors as Record<string, string | undefined>;

    return errors.items ?? errors.status ?? null;
});

function print() {
    window.print();
}

function complete() {
    deliver.post(`/orders/${props.order.id}/complete`);
}
</script>

<template>
    <Head :title="`Order ${order.order_no}`" />

    <PageHeader
        :title="`Order ${order.order_no}`"
        :subtitle="`Created ${formatDateTime(order.created_at)}${order.user ? ' by ' + order.user.name : ''}`"
        back="/orders"
    >
        <StatusBadge :status="order.status" />
        <button class="btn" @click="print">
            <Icon name="print" :size="16" /> Print
        </button>
        <Link v-if="isOpen" :href="`/orders/${order.id}/edit`" class="btn">
            <Icon name="edit" :size="16" /> Edit
        </Link>
        <button
            v-if="isOpen"
            class="btn btn-success"
            @click="showDeliver = true"
        >
            <Icon name="check" :size="16" /> Deliver &amp; bill
        </button>
        <Link
            v-if="order.sale"
            :href="`/sales/${order.sale.id}`"
            class="btn btn-primary"
        >
            <Icon name="receipt" :size="16" /> Invoice
            {{ order.sale.invoice_no }}
        </Link>
    </PageHeader>

    <div
        v-if="isOpen"
        class="card mb-6 flex flex-wrap items-center gap-2 p-4 print:hidden"
    >
        <span class="mr-2 text-sm text-slate-500">Move to:</span>
        <button
            v-for="s in steps"
            :key="s.value"
            class="btn btn-sm"
            :class="order.status === s.value ? 'btn-primary' : ''"
            :disabled="order.status === s.value"
            @click="setStatus(s.value)"
        >
            {{ s.label }}
        </button>
        <button
            class="btn btn-sm btn-danger ml-auto"
            @click="setStatus('cancelled')"
        >
            Cancel order
        </button>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
        <div class="card overflow-hidden">
            <div class="hidden px-5 pt-5 print:block">
                <div class="text-lg font-bold">
                    {{ page.props.store.store_name }}
                </div>
                <div class="text-sm">
                    {{ page.props.store.store_address }}
                    {{ page.props.store.store_phone }}
                </div>
                <div class="mt-2 font-semibold">
                    Order slip {{ order.order_no }}
                </div>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in order.items" :key="item.id">
                        <td>{{ item.name }}</td>
                        <td class="text-right">
                            {{ qty(item.quantity) }} {{ item.unit }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(item.unit_price) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(item.total) }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <dl class="space-y-1 border-t border-slate-200 px-5 py-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Subtotal</dt>
                    <dd class="tabular-nums">{{ money(order.subtotal) }}</dd>
                </div>
                <div v-if="order.discount" class="flex justify-between">
                    <dt class="text-slate-500">Discount</dt>
                    <dd class="tabular-nums">− {{ money(order.discount) }}</dd>
                </div>
                <div class="flex justify-between font-semibold">
                    <dt>Total</dt>
                    <dd class="tabular-nums">{{ money(order.total) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">
                        Advance ({{ methodLabel(order.advance_method) }})
                    </dt>
                    <dd class="tabular-nums">{{ money(order.advance) }}</dd>
                </div>
                <div class="flex justify-between font-semibold text-amber-700">
                    <dt>Balance on delivery</dt>
                    <dd class="tabular-nums">{{ money(balance) }}</dd>
                </div>
            </dl>
        </div>

        <div class="space-y-4">
            <div class="card space-y-1 p-5 text-sm">
                <h2 class="mb-2 font-semibold">Customer</h2>
                <div class="font-medium">{{ order.customer?.name }}</div>
                <div v-if="order.customer?.phone">
                    {{ order.customer.phone }}
                </div>
                <div v-if="order.customer?.address" class="text-slate-500">
                    {{ order.customer.address }}
                </div>
                <Link
                    v-if="order.customer"
                    :href="`/customers/${order.customer.id}`"
                    class="inline-block pt-1 text-indigo-600 hover:underline print:hidden"
                >
                    Customer ledger →
                </Link>
            </div>
            <div class="card space-y-1 p-5 text-sm">
                <h2 class="mb-2 font-semibold">Delivery</h2>
                <div class="flex items-center gap-2">
                    <Icon name="calendar" :size="16" />
                    {{ formatDate(order.delivery_date) }}
                </div>
                <p
                    v-if="order.note"
                    class="pt-1 whitespace-pre-line text-slate-600"
                >
                    {{ order.note }}
                </p>
            </div>
        </div>
    </div>

    <Modal
        :show="showDeliver"
        title="Deliver order and create invoice"
        @close="showDeliver = false"
    >
        <form class="space-y-4" @submit.prevent="complete">
            <p class="text-sm text-slate-600">
                This takes the items out of stock and creates a sale. The
                advance of {{ money(order.advance) }} is counted as paid.
                Anything not collected now stays as due for
                {{ order.customer?.name }}.
            </p>
            <div
                class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm font-semibold"
            >
                <span>Balance to collect</span
                ><span class="tabular-nums">{{ money(balance) }}</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="d-received">Received now</label>
                    <input
                        id="d-received"
                        v-model.number="deliver.received"
                        type="number"
                        min="0"
                        step="any"
                        class="input"
                    />
                    <p v-if="deliver.errors.received" class="field-error">
                        {{ deliver.errors.received }}
                    </p>
                </div>
                <div>
                    <label class="label" for="d-method">Method</label>
                    <select
                        id="d-method"
                        v-model="deliver.method"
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
            <p v-if="deliverError" class="field-error">{{ deliverError }}</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn" @click="showDeliver = false">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-success"
                    :disabled="deliver.processing"
                >
                    Deliver &amp; create invoice
                </button>
            </div>
        </form>
    </Modal>
</template>
