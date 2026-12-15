<script setup lang="ts">
import { computed } from 'vue';
import Icon from '@/components/Icon.vue';

const props = withDefaults(
    defineProps<{
        name: string;
        image?: string | null;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    { image: null, size: 'md' },
);

// "Miniket Rice 5kg" → "MR", "Sugar 1kg" → "SU" (sizes like 1kg are skipped).
const initials = computed(() => {
    const words = props.name.split(/\s+/).filter((w) => /^[a-z]/i.test(w));

    if (words.length >= 2) {
        return (words[0].charAt(0) + words[1].charAt(0)).toUpperCase();
    }

    return (words[0] ?? props.name).slice(0, 2).toUpperCase();
});

const sizes = {
    sm: 'size-10 rounded-md text-xs',
    md: 'size-12 rounded-md text-sm',
    lg: 'aspect-[4/3] w-full sm:aspect-square',
};
</script>

<template>
    <div
        class="relative shrink-0 overflow-hidden bg-slate-100"
        :class="sizes[size]"
    >
        <img
            v-if="image"
            :src="image"
            :alt="name"
            loading="lazy"
            class="size-full object-cover"
        />
        <div
            v-else-if="size === 'lg'"
            class="flex size-full flex-col items-center justify-center gap-1 text-slate-300"
        >
            <Icon name="box" :size="34" :stroke="1.5" />
        </div>
        <div
            v-else
            class="flex size-full items-center justify-center font-semibold text-slate-500"
        >
            {{ initials }}
        </div>
    </div>
</template>
