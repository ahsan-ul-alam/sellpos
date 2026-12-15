<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Paginated, Purchase } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    purchases: Paginated<Purchase>;
    filters: { search: string };
}>();

const money = useMoney();
const { filters } = useFilters('/purchases', props.filters);
</script>

<template>
    <Head title="Purchases" />

    <PageHeader title="Purchases" subtitle="Stock received from suppliers">
        <Link href="/purchases/create" class="btn btn-primary">
            <Icon name="plus" :size="16" /> New purchase
        </Link>
    </PageHeader>

    <div class="card overflow-hidden">
        <div class="border-b border-slate-200 p-4">
            <input
                v-model="filters.search"
                class="input sm:w-80"
                placeholder="Search supplier or reference"
            />
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Supplier</th>
                        <th>Reference</th>
                        <th class="text-right">Items</th>
                        <th class="text-right">Total cost</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="p in purchases.data"
                        :key="p.id"
                        class="hover:bg-slate-50"
                    >
                        <td>
                            <Link
                                :href="`/purchases/${p.id}`"
                                class="font-medium text-indigo-600 hover:underline"
                                >{{ formatDate(p.purchased_at) }}</Link
                            >
                        </td>
                        <td>{{ p.supplier ?? '—' }}</td>
                        <td class="text-slate-500">
                            {{ p.reference_no ?? '—' }}
                        </td>
                        <td class="text-right">{{ p.items_count }}</td>
                        <td class="text-right font-medium tabular-nums">
                            {{ money(p.total) }}
                        </td>
                    </tr>
                    <tr v-if="!purchases.data.length">
                        <td
                            colspan="5"
                            class="py-10 text-center text-slate-400"
                        >
                            No purchases recorded yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="purchases" />
    </div>
</template>
