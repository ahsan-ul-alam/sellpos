<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, methodLabel, qty, today, useMoney } from '@/lib/format';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    filters: { from: string; to: string };
    summary: {
        count: number;
        revenue: number;
        discount: number;
        tax: number;
        cost: number;
        gross_profit: number;
        expenses: number;
        net_profit: number;
        collected: number;
        new_due: number;
    };
    daily: {
        date: string;
        count: number;
        sales: number;
        collected: number;
        due: number;
        expenses: number;
    }[];
    topProducts: {
        name: string;
        quantity: number;
        revenue: number;
        profit: number;
    }[];
    methods: { method: string; amount: number; count: number }[];
    expenseCategories: { category: string; amount: number }[];
}>();

const money = useMoney();
const range = reactive({ ...props.filters });

function apply() {
    router.get('/reports', range, {
        preserveState: true,
        preserveScroll: true,
    });
}

function preset(kind: 'today' | 'week' | 'month' | 'lastMonth') {
    const now = new Date();
    const iso = (d: Date) =>
        `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    if (kind === 'today') {
        range.from = today();
        range.to = today();
    } else if (kind === 'week') {
        range.from = iso(
            new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6),
        );
        range.to = today();
    } else if (kind === 'month') {
        range.from = iso(new Date(now.getFullYear(), now.getMonth(), 1));
        range.to = today();
    } else {
        range.from = iso(new Date(now.getFullYear(), now.getMonth() - 1, 1));
        range.to = iso(new Date(now.getFullYear(), now.getMonth(), 0));
    }

    apply();
}

function print() {
    window.print();
}
</script>

<template>
    <Head title="Reports" />

    <PageHeader
        title="Reports"
        :subtitle="`${formatDate(filters.from)} – ${formatDate(filters.to)}`"
    >
        <button class="btn" @click="print">
            <Icon name="print" :size="16" /> Print
        </button>
    </PageHeader>

    <div class="card mb-6 flex flex-wrap items-end gap-3 p-4 print:hidden">
        <div>
            <label class="label" for="r-from">From</label>
            <input id="r-from" v-model="range.from" type="date" class="input" />
        </div>
        <div>
            <label class="label" for="r-to">To</label>
            <input id="r-to" v-model="range.to" type="date" class="input" />
        </div>
        <button class="btn btn-primary" @click="apply">Apply</button>
        <div class="ml-auto flex flex-wrap gap-1.5">
            <button class="btn btn-sm" @click="preset('today')">Today</button>
            <button class="btn btn-sm" @click="preset('week')">
                Last 7 days
            </button>
            <button class="btn btn-sm" @click="preset('month')">
                This month
            </button>
            <button class="btn btn-sm" @click="preset('lastMonth')">
                Last month
            </button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
            label="Sales"
            :value="money(summary.revenue)"
            :hint="`${summary.count} invoices`"
            icon="receipt"
            tone="indigo"
        />
        <StatCard
            label="Gross profit"
            :value="money(summary.gross_profit)"
            :hint="`Cost of goods ${money(summary.cost)}`"
            icon="chart"
            tone="emerald"
        />
        <StatCard
            label="Expenses"
            :value="money(summary.expenses)"
            icon="cash"
            tone="amber"
        />
        <StatCard
            label="Net profit"
            :value="money(summary.net_profit)"
            hint="Gross profit minus expenses"
            icon="wallet"
            :tone="summary.net_profit >= 0 ? 'emerald' : 'rose'"
        />
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">Money collected</div>
            <div class="font-semibold text-emerald-700 tabular-nums">
                {{ money(summary.collected) }}
            </div>
            <div class="text-xs text-slate-400">
                All payments received, incl. old dues
            </div>
        </div>
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">Still due from these sales</div>
            <div class="font-semibold text-red-700 tabular-nums">
                {{ money(summary.new_due) }}
            </div>
        </div>
        <div class="card px-4 py-3">
            <div class="text-xs text-slate-500">
                Discounts given · Tax collected
            </div>
            <div class="font-semibold tabular-nums">
                {{ money(summary.discount) }} · {{ money(summary.tax) }}
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="px-5 py-4">
                <h2 class="font-semibold">Top products</h2>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-right">Qty sold</th>
                        <th class="text-right">Revenue</th>
                        <th class="text-right">Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in topProducts" :key="p.name">
                        <td>{{ p.name }}</td>
                        <td class="text-right">{{ qty(p.quantity) }}</td>
                        <td class="text-right tabular-nums">
                            {{ money(p.revenue) }}
                        </td>
                        <td class="text-right text-emerald-700 tabular-nums">
                            {{ money(p.profit) }}
                        </td>
                    </tr>
                    <tr v-if="!topProducts.length">
                        <td colspan="4" class="py-8 text-center text-slate-400">
                            No sales in this period.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="px-5 py-4">
                    <h2 class="font-semibold">Collections by method</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    <li
                        v-for="m in methods"
                        :key="m.method"
                        class="flex justify-between px-5 py-2.5 text-sm"
                    >
                        <span
                            >{{ methodLabel(m.method) }}
                            <span class="text-xs text-slate-400"
                                >({{ m.count }})</span
                            ></span
                        >
                        <span class="font-medium tabular-nums">{{
                            money(m.amount)
                        }}</span>
                    </li>
                    <li
                        v-if="!methods.length"
                        class="px-5 py-4 text-center text-sm text-slate-400"
                    >
                        No payments.
                    </li>
                </ul>
            </div>
            <div class="card">
                <div class="px-5 py-4">
                    <h2 class="font-semibold">Expenses by category</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    <li
                        v-for="e in expenseCategories"
                        :key="e.category"
                        class="flex justify-between px-5 py-2.5 text-sm"
                    >
                        <span>{{ e.category }}</span>
                        <span class="font-medium tabular-nums">{{
                            money(e.amount)
                        }}</span>
                    </li>
                    <li
                        v-if="!expenseCategories.length"
                        class="px-5 py-4 text-center text-sm text-slate-400"
                    >
                        No expenses.
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="px-5 py-4"><h2 class="font-semibold">Day by day</h2></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="text-right">Invoices</th>
                        <th class="text-right">Sales</th>
                        <th class="text-right">Collected</th>
                        <th class="text-right">Due</th>
                        <th class="text-right">Expenses</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="d in daily"
                        :key="d.date"
                        :class="
                            d.count === 0 &&
                            d.expenses === 0 &&
                            d.collected === 0
                                ? 'text-slate-400'
                                : ''
                        "
                    >
                        <td>{{ formatDate(d.date) }}</td>
                        <td class="text-right">{{ d.count }}</td>
                        <td class="text-right tabular-nums">
                            {{ money(d.sales) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(d.collected) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(d.due) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(d.expenses) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
