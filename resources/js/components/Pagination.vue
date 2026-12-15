<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types';

defineProps<{ data: Paginated<unknown> }>();

function label(text: string): string {
    return text.replace('&laquo;', '‹').replace('&raquo;', '›');
}
</script>

<template>
    <div
        v-if="data.last_page > 1 || data.total > 0"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-500"
    >
        <span v-if="data.total">
            Showing {{ data.from }}–{{ data.to }} of {{ data.total }}
        </span>
        <div v-if="data.last_page > 1" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in data.links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="flex h-8 min-w-8 items-center justify-center rounded-md px-2.5 text-sm font-medium transition-colors"
                    :class="
                        link.active
                            ? 'bg-indigo-600 text-white'
                            : 'text-slate-700 hover:bg-slate-100'
                    "
                    >{{ label(link.label) }}</Link
                >
                <span
                    v-else
                    class="flex h-8 items-center px-2.5 text-slate-300"
                    >{{ label(link.label) }}</span
                >
            </template>
        </div>
    </div>
</template>
