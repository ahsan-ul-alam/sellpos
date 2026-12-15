<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

withDefaults(defineProps<{ size?: string }>(), { size: 'size-10' });

const page = usePage();
const store = computed(() => page.props.store);

// "SellPOS Super Shop" → "SS"
const monogram = computed(() =>
    store.value.store_name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w.charAt(0))
        .join('')
        .toUpperCase(),
);
</script>

<template>
    <img
        v-if="store.logo_url"
        :src="store.logo_url"
        :alt="store.store_name"
        class="shrink-0 rounded-lg bg-white object-contain p-0.5"
        :class="size"
    />
    <span
        v-else
        class="flex shrink-0 items-center justify-center rounded-lg bg-indigo-600 font-bold tracking-tight text-white"
        :class="size"
        >{{ monogram }}</span
    >
</template>
