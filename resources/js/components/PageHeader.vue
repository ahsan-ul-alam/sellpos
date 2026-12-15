<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';

defineProps<{ title: string; subtitle?: string; back?: string }>();
</script>

<template>
    <div
        class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden"
    >
        <div class="flex min-w-0 items-center gap-3">
            <Link v-if="back" :href="back" class="btn size-9 px-0" title="Back">
                <Icon name="back" :size="16" />
            </Link>
            <div class="min-w-0">
                <h1 class="truncate text-xl font-semibold tracking-tight">
                    {{ title }}
                </h1>
                <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">
                    {{ subtitle }}
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </div>
</template>
