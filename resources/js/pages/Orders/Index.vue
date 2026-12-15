<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, orderStatuses, useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Order, Paginated } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    orders: Paginated<Order>;
    filters: { search: string; status: string };
    counts: Record<string, number>;
}>();

const money = useMoney();
const { filters } = useFilters('/orders', props.filters);
const allCount = computed(() =>
    Object.values(props.counts).reduce((s, n) => s + Number(n), 0),
);
</script>

<template>
    <Head title="Orders" />

    <PageHeader
        title="Orders"
        subtitle="Customer orders to prepare and deliver later"
    >
        <Link href="/orders/create" class="btn btn-primary">
            <Icon name="plus" :size="16" /> New order
        </Link>
    </PageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <button
            class="btn btn-sm"
            :class="filters.status === '' ? 'btn-primary' : ''"
            @click="filters.status = ''"
        >
            All <span class="opacity-70">{{ allCount }}</span>
        </button>
        <button
            v-for="s in orderStatuses"
            :key="s.value"
            class="btn btn-sm"
            :class="filters.status === s.value ? 'btn-primary' : ''"
            @click="filters.status = s.value"
        >
            {{ s.label }}
            <span class="opacity-70">{{ counts[s.value] ?? 0 }}</span>
        </button>
        <input
            v-model="filters.search"
            class="input ml-auto w-full sm:w-72"
            placeholder="Search order no, customer, phone"
        />
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Delivery</th>
                        <th class="text-right">Items</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Advance</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="order in orders.data"
                        :key="order.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <Link
                                :href="`/orders/${order.id}`"
                                class="font-medium text-indigo-600 hover:underline"
                                >{{ order.order_no }}</Link
                            >
                            <div class="text-xs text-slate-400">
                                {{ formatDate(order.created_at) }}
                            </div>
                        </td>
                        <td>
                            <div>{{ order.customer?.name }}</div>
                            <div class="text-xs text-slate-400">
                                {{ order.customer?.phone }}
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            {{ formatDate(order.delivery_date) }}
                        </td>
                        <td class="text-right">{{ order.items_count }}</td>
                        <td class="text-right tabular-nums">
                            {{ money(order.total) }}
                        </td>
                        <td class="text-right tabular-nums">
                            {{ money(order.advance) }}
                        </td>
                        <td><StatusBadge :status="order.status" /></td>
                    </tr>
                    <tr v-if="!orders.data.length">
                        <td
                            colspan="7"
                            class="py-10 text-center text-slate-400"
                        >
                            No orders found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="orders" />
    </div>
</template>
