<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AreaChart from '@/components/AreaChart.vue';
import Icon from '@/components/Icon.vue';
import ProductThumb from '@/components/ProductThumb.vue';
import StatCard from '@/components/StatCard.vue';
import StoreLogo from '@/components/StoreLogo.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatDateTime, qty, useMoney } from '@/lib/format';
import type { Order, Product, Sale } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    stats: {
        today_sales: number;
        today_count: number;
        today_collected: number;
        month_sales: number;
        total_due: number;
        due_customers: number;
        open_orders: number;
        low_stock: number;
    };
    week: { label: string; date: string; total: number }[];
    recentSales: Sale[];
    lowStock: Product[];
    upcomingOrders: Order[];
}>();

const money = useMoney();
const page = usePage();

const greeting = (() => {
    const h = new Date().getHours();

    return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
})();
const firstName = computed(
    () => page.props.auth.user?.name.split(' ')[0] ?? '',
);
const todayText = new Date().toLocaleDateString('en-GB', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
});
const weekTotal = computed(() => props.week.reduce((s, d) => s + d.total, 0));
const chartPoints = computed(() =>
    props.week.map((d) => ({ label: d.label, title: d.date, value: d.total })),
);
const compactMoney = (v: number) => {
    const n =
        v >= 1000 ? `${Math.round(v / 100) / 10}k` : String(Math.round(v));

    return money(0).replace(/[\d.,]+/, '') + n;
};

const actions = [
    {
        label: 'New sale',
        hint: 'Open the till',
        href: '/pos',
        icon: 'pos',
        tone: 'bg-indigo-600',
    },
    {
        label: 'New order',
        hint: 'Book for later',
        href: '/orders/create',
        icon: 'clipboard',
        tone: 'bg-sky-600',
    },
    {
        label: 'Collect due',
        hint: 'Take a payment',
        href: '/dues',
        icon: 'coins',
        tone: 'bg-red-600',
    },
    {
        label: 'Stock in',
        hint: 'Record a purchase',
        href: '/purchases/create',
        icon: 'box-plus',
        tone: 'bg-emerald-600',
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <!-- Welcome -->
    <section
        class="relative mb-4 flex flex-wrap items-center gap-4 overflow-hidden rounded-xl border border-indigo-200 bg-indigo-50 p-5 sm:p-6"
    >
        <span class="absolute inset-y-0 left-0 w-1.5 bg-indigo-500" />
        <StoreLogo size="size-14 text-xl" />
        <div class="min-w-0 flex-1">
            <div class="text-sm text-slate-600">{{ todayText }}</div>
            <h1 class="text-2xl font-bold tracking-tight">
                {{ greeting }}, {{ firstName }}
            </h1>
            <div class="mt-0.5 text-sm text-slate-600">
                {{ page.props.store.store_name }} has made
                <span class="font-semibold text-slate-900">{{
                    money(stats.today_sales)
                }}</span>
                from {{ stats.today_count }} sales today.
            </div>
        </div>
        <Link href="/pos" class="btn btn-primary btn-lg w-full sm:w-auto">
            <Icon name="cart" :size="18" /> Open checkout
        </Link>
    </section>

    <!-- KPIs -->
    <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <StatCard
            label="Today's sales"
            :value="money(stats.today_sales)"
            :hint="`${stats.today_count} invoices · ${money(stats.today_collected)} collected`"
            icon="receipt"
            tone="indigo"
        />
        <StatCard
            label="This month"
            :value="money(stats.month_sales)"
            hint="Gross sales"
            icon="trend"
            tone="emerald"
        />
        <Link
            href="/dues"
            class="block rounded-lg hover:[&>div]:border-slate-300"
        >
            <StatCard
                label="Due outstanding"
                :value="money(stats.total_due)"
                :hint="`${stats.due_customers} customers owe`"
                icon="wallet"
                tone="rose"
            />
        </Link>
        <Link
            href="/orders"
            class="block rounded-lg hover:[&>div]:border-slate-300"
        >
            <StatCard
                label="Open orders"
                :value="stats.open_orders"
                :hint="`${stats.low_stock} products low on stock`"
                icon="clipboard"
                tone="amber"
            />
        </Link>
    </section>

    <!-- Quick actions -->
    <section class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <Link
            v-for="a in actions"
            :key="a.href"
            :href="a.href"
            class="card group flex items-center gap-3 p-3 transition-colors hover:border-slate-300 sm:p-4"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-lg text-white"
                :class="a.tone"
            >
                <Icon :name="a.icon" :size="19" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold">{{ a.label }}</span>
                <span class="block truncate text-xs text-slate-500">{{
                    a.hint
                }}</span>
            </span>
            <Icon
                name="chevron"
                :size="16"
                class="hidden text-slate-300 transition-colors group-hover:text-slate-500 sm:block"
            />
        </Link>
    </section>
    <section class="mt-4 grid gap-4 xl:grid-cols-3">
        <!-- Chart -->
        <div class="card p-5 xl:col-span-2">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-medium text-slate-500">
                        Sales, last 7 days
                    </h2>
                    <div
                        class="mt-1 text-2xl font-bold tracking-tight tabular-nums"
                    >
                        {{ money(weekTotal) }}
                    </div>
                </div>
            </div>
            <AreaChart :points="chartPoints" :format="compactMoney" />
        </div>

        <!-- Upcoming orders -->
        <div class="card flex flex-col">
            <div
                class="flex h-12 items-center justify-between border-b border-slate-200 px-4"
            >
                <h2 class="text-sm font-semibold">Upcoming orders</h2>
                <Link
                    href="/orders"
                    class="text-sm text-slate-500 hover:text-slate-900"
                >
                    View all
                </Link>
            </div>
            <ul class="flex-1 divide-y divide-slate-100">
                <li v-for="order in upcomingOrders" :key="order.id">
                    <Link
                        :href="`/orders/${order.id}`"
                        class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-slate-50"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">
                                {{ order.customer?.name }}
                            </span>
                            <span class="block text-xs text-slate-500">
                                {{ order.order_no }} ·
                                {{
                                    order.delivery_date
                                        ? formatDate(order.delivery_date)
                                        : 'No date'
                                }}
                            </span>
                        </span>
                        <span class="text-sm font-medium tabular-nums">{{
                            money(order.total)
                        }}</span>
                        <StatusBadge :status="order.status" />
                    </Link>
                </li>
                <li
                    v-if="!upcomingOrders.length"
                    class="px-4 py-10 text-center text-sm text-slate-400"
                >
                    No open orders
                </li>
            </ul>
        </div>
    </section>

    <section class="mt-4 grid gap-4 xl:grid-cols-3">
        <!-- Recent sales -->
        <div class="card overflow-hidden xl:col-span-2">
            <div
                class="flex h-12 items-center justify-between border-b border-slate-200 px-4"
            >
                <h2 class="text-sm font-semibold">Recent sales</h2>
                <Link
                    href="/sales"
                    class="text-sm text-slate-500 hover:text-slate-900"
                >
                    View all
                </Link>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Time</th>
                            <th class="text-right">Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="sale in recentSales" :key="sale.id">
                            <td>
                                <Link
                                    :href="`/sales/${sale.id}`"
                                    class="font-medium text-indigo-600 hover:underline"
                                    >{{ sale.invoice_no }}</Link
                                >
                            </td>
                            <td>{{ sale.customer?.name ?? 'Walk-in' }}</td>
                            <td class="text-slate-500">
                                {{ formatDateTime(sale.sold_at) }}
                            </td>
                            <td class="text-right font-medium tabular-nums">
                                {{ money(sale.total) }}
                            </td>
                            <td><StatusBadge :status="sale.status" /></td>
                        </tr>
                        <tr v-if="!recentSales.length">
                            <td
                                colspan="5"
                                class="py-10 text-center text-slate-400"
                            >
                                No sales yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Low stock -->
        <div class="card flex flex-col">
            <div
                class="flex h-12 items-center justify-between border-b border-slate-200 px-4"
            >
                <h2 class="text-sm font-semibold">
                    Low stock
                    <span
                        v-if="stats.low_stock"
                        class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-medium text-amber-800"
                        >{{ stats.low_stock }}</span
                    >
                </h2>
                <Link
                    href="/purchases/create"
                    class="text-sm text-slate-500 hover:text-slate-900"
                >
                    Restock
                </Link>
            </div>
            <ul class="divide-y divide-slate-100">
                <li
                    v-for="p in lowStock"
                    :key="p.id"
                    class="flex items-center gap-3 px-4 py-2.5"
                >
                    <ProductThumb
                        :name="p.name"
                        :image="p.image_url"
                        size="sm"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">{{
                            p.name
                        }}</span>
                        <span class="block text-xs text-slate-500">
                            Alert at {{ qty(p.alert_quantity) }} {{ p.unit }}
                        </span>
                    </span>
                    <span
                        class="text-sm font-semibold tabular-nums"
                        :class="
                            p.stock <= 0 ? 'text-red-600' : 'text-amber-600'
                        "
                    >
                        {{ qty(p.stock) }}
                        <span class="text-xs font-normal">{{ p.unit }}</span>
                    </span>
                </li>
                <li
                    v-if="!lowStock.length"
                    class="px-4 py-10 text-center text-sm text-slate-400"
                >
                    Everything is well stocked
                </li>
            </ul>
        </div>
    </section>
</template>
