<script setup lang="ts">
import Icon from '@/components/Icon.vue';

withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        hint?: string;
        icon?: string;
        tone?: 'indigo' | 'emerald' | 'rose' | 'amber' | 'slate' | 'sky';
    }>(),
    { tone: 'slate', hint: undefined, icon: undefined },
);

const tiles = {
    indigo: 'bg-indigo-50 text-indigo-400 ring-indigo-500/20',
    sky: 'bg-sky-50 text-sky-600 ring-sky-600/10',
    emerald: 'bg-emerald-50 text-emerald-600 ring-emerald-600/10',
    rose: 'bg-red-50 text-red-600 ring-red-600/10',
    amber: 'bg-amber-50 text-amber-600 ring-amber-600/15',
    slate: 'bg-slate-100 text-slate-600 ring-slate-600/10',
};
</script>

<template>
    <div class="card flex h-full items-start gap-4 p-4 sm:p-5">
        <div class="min-w-0 flex-1">
            <div class="text-sm font-medium text-slate-500">{{ label }}</div>
            <div
                class="mt-1.5 truncate text-2xl font-bold tracking-tight tabular-nums"
            >
                {{ value }}
            </div>
            <div v-if="hint" class="mt-1 truncate text-xs text-slate-500">
                {{ hint }}
            </div>
        </div>
        <div
            v-if="icon"
            class="hidden size-10 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset sm:flex"
            :class="tiles[tone]"
        >
            <Icon :name="icon" :size="19" />
        </div>
    </div>
</template>
