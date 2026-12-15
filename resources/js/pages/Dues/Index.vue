<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import CollectDueModal from '@/components/CollectDueModal.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Customer } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    customers: Customer[];
    filters: { search: string };
    summary: { total: number; customers: number; invoices: number };
}>();

const money = useMoney();
const { filters } = useFilters('/dues', props.filters);
const collecting = ref<Customer | null>(null);

function daysSince(date: string | null | undefined): number {
    if (!date) {
        return 0;
    }

    return Math.floor((Date.now() - new Date(date).getTime()) / 86_400_000);
}
</script>

<template>
    <Head title="Due management" />

    <PageHeader
        title="Due management"
        subtitle="Who owes money, how much, and since when"
    />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <StatCard
            label="Total outstanding"
            :value="money(summary.total)"
            icon="wallet"
            tone="rose"
        />
        <StatCard
            label="Customers with due"
            :value="summary.customers"
            icon="users"
            tone="amber"
        />
        <StatCard
            label="Unpaid invoices"
            :value="summary.invoices"
            icon="receipt"
            tone="slate"
        />
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-slate-200 p-4">
            <input
                v-model="filters.search"
                class="input sm:w-80"
                placeholder="Search customer or phone"
            />
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th class="text-right">Unpaid invoices</th>
                        <th>Oldest due</th>
                        <th class="text-right">Due amount</th>
                        <th />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="c in customers"
                        :key="c.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <Link
                                :href="`/customers/${c.id}`"
                                class="font-medium text-indigo-600 hover:underline"
                                >{{ c.name }}</Link
                            >
                        </td>
                        <td class="text-slate-500">{{ c.phone ?? '—' }}</td>
                        <td class="text-right">{{ c.due_invoices }}</td>
                        <td>
                            {{ formatDate(c.oldest_due_at) }}
                            <span
                                class="ml-1 text-xs"
                                :class="
                                    daysSince(c.oldest_due_at) > 30
                                        ? 'font-medium text-red-600'
                                        : 'text-slate-400'
                                "
                                >({{ daysSince(c.oldest_due_at) }} days)</span
                            >
                        </td>
                        <td
                            class="text-right font-semibold text-red-600 tabular-nums"
                        >
                            {{ money(c.due) }}
                        </td>
                        <td class="text-right">
                            <button
                                class="btn btn-sm btn-success"
                                @click="collecting = c"
                            >
                                Collect
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!customers.length">
                        <td
                            colspan="6"
                            class="py-10 text-center text-slate-400"
                        >
                            No dues. Everyone has paid in full.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <CollectDueModal
        :show="collecting !== null"
        :customer="collecting"
        :due="Number(collecting?.due ?? 0)"
        @close="collecting = null"
    />
</template>
