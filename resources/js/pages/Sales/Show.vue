<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import Receipt from '@/components/Receipt.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    formatDateTime,
    methodLabel,
    paymentMethods,
    useMoney,
} from '@/lib/format';
import type { PaymentMethod, Sale } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{ sale: Sale }>();

const money = useMoney();
const form = useForm({
    amount: props.sale.due as number | string,
    method: 'cash' as PaymentMethod,
    note: '',
});

function pay() {
    form.post(`/sales/${props.sale.id}/payments`, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('note');
            form.amount = props.sale.due;
        },
    });
}

function print() {
    window.print();
}
</script>

<template>
    <Head :title="`Invoice ${sale.invoice_no}`" />

    <PageHeader
        :title="`Invoice ${sale.invoice_no}`"
        :subtitle="formatDateTime(sale.sold_at)"
        back="/sales"
    >
        <StatusBadge :status="sale.status" />
        <button class="btn" @click="print">
            <Icon name="print" :size="16" /> Print receipt
        </button>
        <Link href="/pos" class="btn btn-primary">
            <Icon name="plus" :size="16" /> New sale
        </Link>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="card py-4 print:border-0 print:shadow-none">
            <Receipt :sale="sale" />
        </div>

        <div class="space-y-6 print:hidden">
            <div v-if="sale.due > 0" class="card p-5">
                <h2 class="font-semibold">Collect due</h2>
                <p class="mb-4 text-sm text-slate-500">
                    {{ money(sale.due) }} still owed on this invoice.
                </p>
                <form class="space-y-3" @submit.prevent="pay">
                    <div>
                        <label class="label" for="pay-amount">Amount</label>
                        <input
                            id="pay-amount"
                            v-model="form.amount"
                            type="number"
                            min="0"
                            step="any"
                            :max="sale.due"
                            class="input"
                        />
                        <p v-if="form.errors.amount" class="field-error">
                            {{ form.errors.amount }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="pay-method">Method</label>
                        <select
                            id="pay-method"
                            v-model="form.method"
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
                    <input
                        v-model="form.note"
                        class="input"
                        placeholder="Note (optional)"
                    />
                    <button
                        class="btn btn-success w-full"
                        :disabled="form.processing"
                    >
                        Record payment
                    </button>
                </form>
            </div>

            <div class="card">
                <div class="px-5 py-4">
                    <h2 class="font-semibold">Payment history</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    <li
                        v-for="p in sale.payments"
                        :key="p.id"
                        class="flex justify-between px-5 py-3 text-sm"
                    >
                        <div>
                            <div class="font-medium">
                                {{ methodLabel(p.method) }}
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ formatDateTime(p.paid_at) }}
                            </div>
                            <div v-if="p.note" class="text-xs text-slate-400">
                                {{ p.note }}
                            </div>
                        </div>
                        <span
                            class="font-medium text-emerald-700 tabular-nums"
                            >{{ money(p.amount) }}</span
                        >
                    </li>
                    <li
                        v-if="!sale.payments?.length"
                        class="px-5 py-6 text-center text-sm text-slate-400"
                    >
                        No payments yet.
                    </li>
                </ul>
            </div>

            <div v-if="sale.customer" class="card p-5 text-sm">
                <h2 class="mb-2 font-semibold">Customer</h2>
                <div>{{ sale.customer.name }}</div>
                <div v-if="sale.customer.phone" class="text-slate-500">
                    {{ sale.customer.phone }}
                </div>
                <Link
                    :href="`/customers/${sale.customer.id}`"
                    class="mt-2 inline-block text-indigo-600 hover:underline"
                >
                    View customer ledger →
                </Link>
            </div>
        </div>
    </div>
</template>
