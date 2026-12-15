<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import Modal from '@/components/Modal.vue';
import type { Customer } from '@/types';

const props = defineProps<{ show: boolean; customer?: Customer | null }>();
const emit = defineEmits<{ close: []; saved: [id: number | null] }>();

const page = usePage();
const form = useForm({
    name: '',
    phone: '',
    email: '',
    address: '',
    note: '',
});

watch(
    () => props.show,
    (open) => {
        if (!open) {
            return;
        }

        form.clearErrors();
        form.name = props.customer?.name ?? '';
        form.phone = props.customer?.phone ?? '';
        form.email = props.customer?.email ?? '';
        form.address = props.customer?.address ?? '';
        form.note = props.customer?.note ?? '';
    },
);

function submit() {
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            emit(
                'saved',
                page.props.flash?.customer_id ?? props.customer?.id ?? null,
            );
            emit('close');
        },
    };

    if (props.customer) {
        form.put(`/customers/${props.customer.id}`, options);
    } else {
        form.post('/customers', options);
    }
}
</script>

<template>
    <Modal
        :show="show"
        :title="customer ? 'Edit customer' : 'New customer'"
        @close="emit('close')"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label" for="c-name">Name *</label>
                <input id="c-name" v-model="form.name" v-focus class="input" />
                <p v-if="form.errors.name" class="field-error">
                    {{ form.errors.name }}
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="c-phone">Phone</label>
                    <input id="c-phone" v-model="form.phone" class="input" />
                    <p v-if="form.errors.phone" class="field-error">
                        {{ form.errors.phone }}
                    </p>
                </div>
                <div>
                    <label class="label" for="c-email">Email</label>
                    <input
                        id="c-email"
                        v-model="form.email"
                        type="email"
                        class="input"
                    />
                    <p v-if="form.errors.email" class="field-error">
                        {{ form.errors.email }}
                    </p>
                </div>
            </div>
            <div>
                <label class="label" for="c-address">Address</label>
                <input id="c-address" v-model="form.address" class="input" />
            </div>
            <div>
                <label class="label" for="c-note">Note</label>
                <textarea
                    id="c-note"
                    v-model="form.note"
                    rows="2"
                    class="input"
                />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn" @click="emit('close')">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-primary"
                    :disabled="form.processing"
                >
                    Save customer
                </button>
            </div>
        </form>
    </Modal>
</template>
