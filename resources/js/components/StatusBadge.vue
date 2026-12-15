<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string }>();

const muted = 'bg-slate-100 text-slate-600 ring-slate-500/20';
const green = 'bg-emerald-50 text-emerald-700 ring-emerald-600/20';
const amber = 'bg-amber-50 text-amber-700 ring-amber-600/25';
const red = 'bg-red-50 text-red-700 ring-red-600/20';
const blue = 'bg-blue-50 text-blue-700 ring-blue-600/20';

const styles: Record<string, [string, string]> = {
    paid: ['Paid', green],
    partial: ['Partial', amber],
    due: ['Due', red],
    pending: ['Pending', amber],
    confirmed: ['Confirmed', blue],
    ready: ['Ready', blue],
    completed: ['Delivered', green],
    cancelled: ['Cancelled', muted],
    low: ['Low stock', amber],
    out: ['Out of stock', red],
    inactive: ['Inactive', muted],
};

const style = computed(() => styles[props.status] ?? [props.status, muted]);
</script>

<template>
    <span
        class="inline-flex items-center rounded-md px-1.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset"
        :class="style[1]"
        >{{ style[0] }}</span
    >
</template>
