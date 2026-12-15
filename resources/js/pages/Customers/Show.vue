<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import CollectDueModal from '@/components/CollectDueModal.vue';
import CustomerModal from '@/components/CustomerModal.vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    formatDate,
    formatDateTime,
    methodLabel,
    useMoney,
} from '@/lib/format';
import type { Customer, Order, Payment, Sale } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    customer: Customer;
    sales: (Sale & { status: Sale['status'] })[];
    payments: Payment[];
    orders: Order[];
    summary: { total: number; paid: number; due: number; count: number };
}>();

const money = useMoney();
const showEdit = ref(false);
const showCollect = ref(false);
const tab = ref<'sales' | 'payments' | 'orders'>('sales');

function destroy() {
    if (confirm(`Delete ${props.customer.name}?`)) {
        router.delete(`/customers/${props.customer.id}`);
    }
}
</script>

<template>
    <Head :title="customer.name" />

    <PageHeader
        :title="customer.name"
        :subtitle="
            [customer.phone, customer.address].filter(Boolean).join(' · ')
        "
        back="/customers"
    >
        <button class="btn btn-danger" @click="destroy">
            <Icon name="trash" :size="16" />
        </button>
        <button class="btn" @click="showEdit = true">
            <Icon name="edit" :size="16" /> Edit
        </button>
        <button
            v-if="summary.due > 0"
            class="btn btn-success"
            @click="showCollect = true"
        >
            <Icon name="cash" :size="16" /> Collect due
        </button>
    </PageHeader>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Invoices" :value="summary.count" icon="receipt" />
        <StatCard
            label="Total bought"
            :value="money(summary.total)"
            icon="chart"
            tone="indigo"
        />
        <StatCard
            label="Paid"
            :value="money(summary.paid)"
            icon="cash"
            tone="emerald"
        />
        <StatCard
            label="Due"
            :value="money(summary.due)"
            icon="wallet"
            tone="rose"
        />
    </div>

    <p v-if="customer.note" class="card mb-6 p-4 text-sm text-slate-600">
        {{ customer.note }}
    </p>

    <div class="card overflow-hidden">
        <div class="flex gap-1 border-b border-slate-200 px-3">
            <button
                v-for="t in ['sales', 'payments', 'orders'] as const"
                :key="t"
                class="-mb-px border-b-2 px-3 py-3 text-sm font-medium capitalize"
                :class="
                    tab === t
                        ? 'border-indigo-600 text-indigo-600'
                        : 'border-transparent text-slate-500 hover:text-slate-700'
                "
                @click="tab = t"
            >
                {{ t }}
            </button>
        </div>

        <div class="overflow-x-auto">
            <table v-if="tab === 'sales'" class="table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Paid</th>
                        <th class="text-right">Due</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="s in sales"
                        :key="s.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <Link
                                :href="`/sales/${s.id}`"
                                class="font-medium text-indigo-600 hover:underline"
                                >{{ s.invoice_no }}</Link
                            >
                        </td>
                        <td class="text-slate-500">
                            {{ formatDateTime(s.sold_at) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(s.total) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(s.paid) }}
                        </td>
                        <td
                            class="text-right tabular-nums"
                            :class="
                                s.due > 0 ? 'text-red-600' : 'text-slate-400'
                            "
                        >
                            {{ money(s.due) }}
                        </td>
                        <td><StatusBadge :status="s.status" /></td>
                    </tr>
                    <tr v-if="!sales.length">
                        <td colspan="6" class="py-8 text-center text-slate-400">
                            No purchases yet.
                        </td>
                    </tr>
                </tbody>
            </table>

            <table v-else-if="tab === 'payments'" class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Invoice</th>
                        <th>Method</th>
                        <th>Note</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in payments" :key="p.id">
                        <td class="text-slate-500">
                            {{ formatDateTime(p.paid_at) }}
                        </td>
                        <td>
                            <Link
                                v-if="p.sale"
                                :href="`/sales/${p.sale.id}`"
                                class="text-indigo-600 hover:underline"
                                >{{ p.sale.invoice_no }}</Link
                            >
                        </td>
                        <td>{{ methodLabel(p.method) }}</td>
                        <td class="text-slate-500">{{ p.note ?? '' }}</td>
                        <td
                            class="text-right font-medium text-emerald-700 tabular-nums"
                        >
                            {{ money(p.amount) }}
                        </td>
                    </tr>
                    <tr v-if="!payments.length">
                        <td colspan="5" class="py-8 text-center text-slate-400">
                            No payments yet.
                        </td>
                    </tr>
                </tbody>
            </table>

            <table v-else class="table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Created</th>
                        <th>Delivery</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="o in orders"
                        :key="o.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <Link
                                :href="`/orders/${o.id}`"
                                class="font-medium text-indigo-600 hover:underline"
                                >{{ o.order_no }}</Link
                            >
                        </td>
                        <td class="text-slate-500">
                            {{ formatDate(o.created_at) }}
                        </td>
                        <td>{{ formatDate(o.delivery_date) }}</td>
                        <td class="text-right tabular-nums">
                            {{ money(o.total) }}
                        </td>
                        <td><StatusBadge :status="o.status" /></td>
                    </tr>
                    <tr v-if="!orders.length">
                        <td colspan="5" class="py-8 text-center text-slate-400">
                            No orders yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <CustomerModal
        :show="showEdit"
        :customer="customer"
        @close="showEdit = false"
    />
    <CollectDueModal
        :show="showCollect"
        :customer="customer"
        :due="summary.due"
        @close="showCollect = false"
    />
</template>
