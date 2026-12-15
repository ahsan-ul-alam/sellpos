<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import Modal from '@/components/Modal.vue';
import { paymentMethods, useMoney } from '@/lib/format';
import type { Customer, PaymentMethod } from '@/types';

const props = defineProps<{
    show: boolean;
    customer: Customer | null;
    due: number;
}>();
const emit = defineEmits<{ close: [] }>();

const money = useMoney();
const form = useForm({
    amount: 0 as number | string,
    method: 'cash' as PaymentMethod,
    note: '',
});

watch(
    () => props.show,
    (open) => {
        if (open) {
            form.clearErrors();
            form.amount = props.due;
            form.note = '';
        }
    },
);

function submit() {
    if (!props.customer) {
        return;
    }

    form.post(`/customers/${props.customer.id}/payments`, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Modal :show="show" title="Collect due" @close="emit('close')">
        <form class="space-y-4" @submit.prevent="submit">
            <div
                class="flex items-center justify-between rounded-lg bg-red-50 px-4 py-3"
            >
                <div>
                    <div class="font-medium">{{ customer?.name }}</div>
                    <div class="text-xs text-slate-500">
                        {{ customer?.phone }}
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500">Total due</div>
                    <div class="font-semibold text-red-700 tabular-nums">
                        {{ money(due) }}
                    </div>
                </div>
            </div>
            <p class="text-xs text-slate-500">
                The payment settles the oldest unpaid invoices first.
            </p>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="due-amount">Amount</label>
                    <input
                        id="due-amount"
                        v-model="form.amount"
                        v-focus
                        type="number"
                        min="0"
                        step="any"
                        :max="due"
                        class="input"
                    />
                </div>
                <div>
                    <label class="label" for="due-method">Method</label>
                    <select id="due-method" v-model="form.method" class="input">
                        <option
                            v-for="m in paymentMethods"
                            :key="m.value"
                            :value="m.value"
                        >
                            {{ m.label }}
                        </option>
                    </select>
                </div>
            </div>
            <p v-if="form.errors.amount" class="field-error">
                {{ form.errors.amount }}
            </p>
            <input
                v-model="form.note"
                class="input"
                placeholder="Note (optional)"
            />
            <div class="flex justify-end gap-2">
                <button type="button" class="btn" @click="emit('close')">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-success"
                    :disabled="form.processing"
                >
                    Collect payment
                </button>
            </div>
        </form>
    </Modal>
</template>
