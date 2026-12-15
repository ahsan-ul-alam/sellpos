<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime, methodLabel, useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Paginated, Sale } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    sales: Paginated<Sale>;
    filters: { search: string; status: string; from: string; to: string };
    totals: { count: number; total: number; paid: number; due: number };
}>();

const money = useMoney();
const { filters, reset } = useFilters('/sales', props.filters);
</script>

<template>
    <Head title="Sales" />

    <PageHeader title="Sales" subtitle="Every invoice, with payment status">
        <Link href="/pos" class="btn btn-primary">
            <Icon name="plus" :size="16" /> New sale
        </Link>
    </PageHeader>

    <div class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <input
            v-model="filters.search"
            class="input lg:col-span-2"
            placeholder="Search invoice, customer or phone"
        />
        <select v-model="filters.status" class="input">
            <option value="">All statuses</option>
            <option value="paid">Fully paid</option>
            <option value="due">Has due</option>
        </select>
        <input v-model="filters.from" type="date" class="input" title="From" />
        <div class="flex gap-2">
            <input v-model="filters.to" type="date" class="input" title="To" />
            <button class="btn" title="Clear filters" @click="reset">
                <Icon name="x" :size="16" />
            </button>
        </div>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">Invoices</div>
            <div class="font-semibold">{{ totals.count }}</div>
        </div>
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">Total sales</div>
            <div class="font-semibold tabular-nums">
                {{ money(totals.total) }}
            </div>
        </div>
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">Paid</div>
            <div class="font-semibold text-emerald-700 tabular-nums">
                {{ money(totals.paid) }}
            </div>
        </div>
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">Due</div>
            <div class="font-semibold text-red-700 tabular-nums">
                {{ money(totals.due) }}
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Method</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Paid</th>
                        <th class="text-right">Due</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="sale in sales.data"
                        :key="sale.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <Link
                                :href="`/sales/${sale.id}`"
                                class="font-medium text-indigo-600 hover:underline"
                                >{{ sale.invoice_no }}</Link
                            >
                        </td>
                        <td class="whitespace-nowrap text-slate-500">
                            {{ formatDateTime(sale.sold_at) }}
                        </td>
                        <td>
                            <div>{{ sale.customer?.name ?? 'Walk-in' }}</div>
                            <div
                                v-if="sale.customer?.phone"
                                class="text-xs text-slate-400"
                            >
                                {{ sale.customer.phone }}
                            </div>
                        </td>
                        <td class="text-slate-500">
                            {{ methodLabel(sale.payment_method) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(sale.total) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(sale.paid) }}
                        </td>
                        <td
                            class="text-right tabular-nums"
                            :class="
                                sale.due > 0
                                    ? 'font-medium text-red-600'
                                    : 'text-slate-400'
                            "
                        >
                            {{ money(sale.due) }}
                        </td>
                        <td><StatusBadge :status="sale.status" /></td>
                    </tr>
                    <tr v-if="!sales.data.length">
                        <td
                            colspan="8"
                            class="py-10 text-center text-slate-400"
                        >
                            No sales found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="sales" />
    </div>
</template>
