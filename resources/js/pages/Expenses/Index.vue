<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Icon from '@/components/Icon.vue';
import Modal from '@/components/Modal.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, today, useMoney } from '@/lib/format';
import { useFilters } from '@/lib/useFilters';
import type { Expense, Paginated } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    expenses: Paginated<Expense>;
    total: number;
    filters: { from: string; to: string; category: string };
    categories: string[];
}>();

const money = useMoney();
const { filters } = useFilters('/expenses', props.filters);

const show = ref(false);
const editing = ref<Expense | null>(null);
const form = useForm({
    category: 'Other',
    amount: 0,
    note: '',
    spent_at: today(),
});

function open(expense: Expense | null) {
    editing.value = expense;
    form.clearErrors();
    form.category = expense?.category ?? props.categories[0] ?? 'Other';
    form.amount = expense?.amount ?? 0;
    form.note = expense?.note ?? '';
    form.spent_at = expense?.spent_at ?? today();
    show.value = true;
}

function save() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (show.value = false),
    };

    if (editing.value) {
        form.put(`/expenses/${editing.value.id}`, options);
    } else {
        form.post('/expenses', options);
    }
}

function destroy(expense: Expense) {
    if (confirm('Delete this expense?')) {
        router.delete(`/expenses/${expense.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Expenses" />

    <PageHeader
        title="Expenses"
        subtitle="Rent, salaries, bills and other running costs"
    >
        <button class="btn btn-primary" @click="open(null)">
            <Icon name="plus" :size="16" /> Add expense
        </button>
    </PageHeader>

    <div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div>
            <label class="label" for="e-from">From</label>
            <input
                id="e-from"
                v-model="filters.from"
                type="date"
                class="input"
            />
        </div>
        <div>
            <label class="label" for="e-to">To</label>
            <input id="e-to" v-model="filters.to" type="date" class="input" />
        </div>
        <div>
            <label class="label" for="e-cat">Category</label>
            <select id="e-cat" v-model="filters.category" class="input">
                <option value="">All</option>
                <option v-for="c in categories" :key="c" :value="c">
                    {{ c }}
                </option>
            </select>
        </div>
        <div class="ml-auto text-right">
            <div class="text-xs text-slate-500">Total for period</div>
            <div class="text-xl font-semibold text-red-700 tabular-nums">
                {{ money(total) }}
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Note</th>
                        <th class="text-right">Amount</th>
                        <th />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="e in expenses.data"
                        :key="e.id"
                        class="hover:bg-slate-50"
                    >
                        <td class="whitespace-nowrap">
                            {{ formatDate(e.spent_at) }}
                        </td>
                        <td>{{ e.category }}</td>
                        <td class="text-slate-500">{{ e.note ?? '' }}</td>
                        <td class="text-right font-medium tabular-nums">
                            {{ money(e.amount) }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <button
                                class="btn btn-sm"
                                title="Edit"
                                @click="open(e)"
                            >
                                <Icon name="edit" :size="14" />
                            </button>
                            <button
                                class="btn btn-sm btn-danger ml-1"
                                title="Delete"
                                @click="destroy(e)"
                            >
                                <Icon name="trash" :size="14" />
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!expenses.data.length">
                        <td
                            colspan="5"
                            class="py-10 text-center text-slate-400"
                        >
                            No expenses in this period.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="expenses" />
    </div>

    <Modal
        :show="show"
        :title="editing ? 'Edit expense' : 'Add expense'"
        @close="show = false"
    >
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <div>
                <label class="label" for="ex-cat">Category</label>
                <select id="ex-cat" v-model="form.category" class="input">
                    <option v-for="c in categories" :key="c" :value="c">
                        {{ c }}
                    </option>
                </select>
            </div>
            <div>
                <label class="label" for="ex-date">Date</label>
                <input
                    id="ex-date"
                    v-model="form.spent_at"
                    type="date"
                    class="input"
                />
                <p v-if="form.errors.spent_at" class="field-error">
                    {{ form.errors.spent_at }}
                </p>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="ex-amount">Amount</label>
                <input
                    id="ex-amount"
                    v-model.number="form.amount"
                    v-focus
                    type="number"
                    min="0"
                    step="any"
                    class="input"
                />
                <p v-if="form.errors.amount" class="field-error">
                    {{ form.errors.amount }}
                </p>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="ex-note">Note</label>
                <input id="ex-note" v-model="form.note" class="input" />
            </div>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <button type="button" class="btn" @click="show = false">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-primary"
                    :disabled="form.processing"
                >
                    Save
                </button>
            </div>
        </form>
    </Modal>
</template>
