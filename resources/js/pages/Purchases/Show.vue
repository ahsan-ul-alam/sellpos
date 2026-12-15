<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, qty, useMoney } from '@/lib/format';
import type { Purchase } from '@/types';

defineOptions({ layout: AppLayout });

defineProps<{ purchase: Purchase }>();

const money = useMoney();

function print() {
    window.print();
}
</script>

<template>
    <Head title="Purchase" />

    <PageHeader
        :title="`Purchase · ${purchase.supplier ?? 'No supplier'}`"
        :subtitle="`${formatDate(purchase.purchased_at)}${purchase.reference_no ? ' · Ref ' + purchase.reference_no : ''}${purchase.user ? ' · by ' + purchase.user.name : ''}`"
        back="/purchases"
    >
        <button class="btn" @click="print">
            <Icon name="print" :size="16" /> Print
        </button>
    </PageHeader>

    <div class="card overflow-hidden">
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit cost</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in purchase.items" :key="item.id">
                    <td>{{ item.name }}</td>
                    <td class="text-right">{{ qty(item.quantity) }}</td>
                    <td class="text-right tabular-nums">
                        {{ money(item.unit_cost) }}
                    </td>
                    <td class="text-right tabular-nums">
                        {{ money(item.total) }}
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="px-4 py-3 text-right font-semibold">
                        Total
                    </td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">
                        {{ money(purchase.total) }}
                    </td>
                </tr>
            </tfoot>
        </table>
        <p
            v-if="purchase.note"
            class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600"
        >
            {{ purchase.note }}
        </p>
    </div>
</template>
