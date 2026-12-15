<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import CustomerModal from '@/components/CustomerModal.vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Customer, Paginated } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    customers: Paginated<Customer>;
    filters: { search: string };
}>();

const money = useMoney();
const { filters } = useFilters('/customers', props.filters);
const showModal = ref(false);
const editing = ref<Customer | null>(null);

function openNew() {
    editing.value = null;
    showModal.value = true;
}

function openEdit(customer: Customer) {
    editing.value = customer;
    showModal.value = true;
}
</script>

<template>
    <Head title="Customers" />

    <PageHeader
        title="Customers"
        subtitle="Contacts, purchase history and balances"
    >
        <button class="btn btn-primary" @click="openNew">
            <Icon name="plus" :size="16" /> New customer
        </button>
    </PageHeader>

    <div class="card overflow-hidden">
        <div class="border-b border-slate-200 p-4">
            <input
                v-model="filters.search"
                class="input sm:w-80"
                placeholder="Search name or phone"
            />
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th class="text-right">Invoices</th>
                        <th class="text-right">Total bought</th>
                        <th class="text-right">Due</th>
                        <th />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="c in customers.data"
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
                        <td class="max-w-48 truncate text-slate-500">
                            {{ c.address ?? '—' }}
                        </td>
                        <td class="text-right">{{ c.sales_count }}</td>
                        <td class="text-right tabular-nums">
                            {{ money(c.total_spent) }}
                        </td>
                        <td
                            class="text-right tabular-nums"
                            :class="
                                Number(c.due) > 0
                                    ? 'font-medium text-red-600'
                                    : 'text-slate-400'
                            "
                        >
                            {{ money(c.due) }}
                        </td>
                        <td class="text-right">
                            <button
                                class="btn btn-sm"
                                title="Edit"
                                @click="openEdit(c)"
                            >
                                <Icon name="edit" :size="14" />
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!customers.data.length">
                        <td
                            colspan="7"
                            class="py-10 text-center text-slate-400"
                        >
                            No customers found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="customers" />
    </div>

    <CustomerModal
        :show="showModal"
        :customer="editing"
        @close="showModal = false"
    />
</template>
