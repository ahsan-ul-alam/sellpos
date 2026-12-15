<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    formatDateTime,
    methodLabel,
    qty,
    round2,
    useMoney,
} from '@/lib/format';
import type { Sale } from '@/types';

defineProps<{ sale: Sale }>();

const page = usePage();
const money = useMoney();
</script>

<template>
    <!-- 80mm thermal-receipt layout; also prints fine on A4. -->
    <div
        class="receipt paper mx-auto w-full max-w-[80mm] bg-panel px-4 py-5 font-mono text-[12px] leading-snug text-black"
    >
        <div class="text-center">
            <img
                v-if="page.props.store.logo_url"
                :src="page.props.store.logo_url"
                alt=""
                class="mx-auto mb-2 max-h-16 max-w-[45mm] object-contain"
            />
            <div class="text-base font-bold">
                {{ page.props.store.store_name }}
            </div>
            <div v-if="page.props.store.store_address">
                {{ page.props.store.store_address }}
            </div>
            <div v-if="page.props.store.store_phone">
                Phone: {{ page.props.store.store_phone }}
            </div>
        </div>

        <div class="my-2 border-t border-dashed border-black" />

        <div class="flex justify-between">
            <span>Invoice</span
            ><span class="font-bold">{{ sale.invoice_no }}</span>
        </div>
        <div class="flex justify-between">
            <span>Date</span><span>{{ formatDateTime(sale.sold_at) }}</span>
        </div>
        <div class="flex justify-between">
            <span>Customer</span
            ><span>{{ sale.customer?.name ?? 'Walk-in' }}</span>
        </div>
        <div v-if="sale.customer?.phone" class="flex justify-between">
            <span>Phone</span><span>{{ sale.customer.phone }}</span>
        </div>
        <div v-if="sale.user" class="flex justify-between">
            <span>Served by</span><span>{{ sale.user.name }}</span>
        </div>
        <div v-if="sale.order" class="flex justify-between">
            <span>Order</span><span>{{ sale.order.order_no }}</span>
        </div>

        <div class="my-2 border-t border-dashed border-black" />

        <table class="w-full">
            <thead>
                <tr class="text-left">
                    <th class="pb-1 font-bold">Item</th>
                    <th class="pb-1 text-right font-bold">Qty</th>
                    <th class="pb-1 text-right font-bold">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in sale.items" :key="item.id" class="align-top">
                    <td class="py-0.5 pr-1">
                        {{ item.name }}
                        <div class="text-[11px]">
                            @ {{ money(item.unit_price) }}
                        </div>
                    </td>
                    <td class="py-0.5 text-right whitespace-nowrap">
                        {{ qty(item.quantity) }} {{ item.unit }}
                    </td>
                    <td class="py-0.5 text-right whitespace-nowrap">
                        {{ money(item.total) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="my-2 border-t border-dashed border-black" />

        <div class="space-y-0.5">
            <div class="flex justify-between">
                <span>Subtotal</span><span>{{ money(sale.subtotal) }}</span>
            </div>
            <div v-if="sale.discount" class="flex justify-between">
                <span>Discount</span><span>- {{ money(sale.discount) }}</span>
            </div>
            <div v-if="sale.tax" class="flex justify-between">
                <span>Tax</span><span>{{ money(sale.tax) }}</span>
            </div>
            <div class="flex justify-between text-sm font-bold">
                <span>TOTAL</span><span>{{ money(sale.total) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Received ({{ methodLabel(sale.payment_method) }})</span>
                <span>{{ money(sale.received) }}</span>
            </div>
            <div v-if="sale.received > sale.total" class="flex justify-between">
                <span>Change</span
                ><span>{{ money(round2(sale.received - sale.total)) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Paid to date</span><span>{{ money(sale.paid) }}</span>
            </div>
            <div v-if="sale.due > 0" class="flex justify-between font-bold">
                <span>DUE</span><span>{{ money(sale.due) }}</span>
            </div>
        </div>

        <div v-if="sale.note" class="mt-2">Note: {{ sale.note }}</div>

        <div class="my-2 border-t border-dashed border-black" />

        <div class="text-center">
            <div v-if="sale.due <= 0" class="font-bold">*** PAID ***</div>
            <div v-if="page.props.store.receipt_footer">
                {{ page.props.store.receipt_footer }}
            </div>
        </div>
    </div>
</template>
