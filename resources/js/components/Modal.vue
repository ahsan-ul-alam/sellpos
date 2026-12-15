<script lang="ts">
// Open modals, newest last. Only the top one reacts to Escape.
const openStack: symbol[] = [];
</script>

<script setup lang="ts">
import { onBeforeUnmount, watch } from 'vue';
import Icon from '@/components/Icon.vue';

const props = withDefaults(
    defineProps<{ show: boolean; title: string; width?: string }>(),
    { width: 'max-w-lg' },
);
const emit = defineEmits<{ close: [] }>();
const id = Symbol('modal');

function onKey(event: KeyboardEvent) {
    if (
        event.key === 'Escape' &&
        props.show &&
        openStack[openStack.length - 1] === id
    ) {
        emit('close');
    }
}

function release() {
    window.removeEventListener('keydown', onKey);
    const index = openStack.indexOf(id);

    if (index !== -1) {
        openStack.splice(index, 1);
    }
}

watch(
    () => props.show,
    (open) => {
        if (open) {
            openStack.push(id);
            window.addEventListener('keydown', onKey);
        } else {
            release();
        }
    },
    { immediate: true },
);

onBeforeUnmount(release);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
            enter-active-class="transition duration-150"
            leave-active-class="transition duration-150"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-black/60 sm:items-center sm:p-4"
                @mousedown.self="emit('close')"
            >
                <div
                    class="w-full rounded-t-lg border border-slate-200 bg-panel shadow-lift sm:rounded-lg"
                    :class="width"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="title"
                >
                    <div
                        class="flex h-14 items-center justify-between border-b border-slate-200 px-5"
                    >
                        <h2 class="text-base font-semibold">
                            {{ title }}
                        </h2>
                        <button
                            class="rounded-md p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-900"
                            aria-label="Close"
                            @click="emit('close')"
                        >
                            <Icon name="x" :size="18" />
                        </button>
                    </div>
                    <div class="p-5">
                        <slot />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
