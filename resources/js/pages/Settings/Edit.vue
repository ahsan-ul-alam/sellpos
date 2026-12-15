<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHeader from '@/components/PageHeader.vue';
import StoreLogo from '@/components/StoreLogo.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { applyTheme, themes } from '@/lib/themes';
import type { StoreSettings } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    values: StoreSettings;
    users: { id: number; name: string; email: string; created_at: string }[];
}>();

const page = usePage();

const store = useForm({ ...props.values });
const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const staff = useForm({ name: '', email: '', password: '' });

function saveStore() {
    store.put('/settings', { preserveScroll: true });
}

// Theme: switch the screen at once, then save it for every till.
function pickTheme(id: string) {
    applyTheme(id);
    router.put('/settings/theme', { theme: id }, { preserveScroll: true });
}

// Logo
const logoError = ref('');
const uploadingLogo = ref(false);

function onLogo(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    logoError.value = '';
    uploadingLogo.value = true;
    router.post(
        '/settings/logo',
        { logo: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) =>
                (logoError.value = errors.logo ?? 'Could not upload the logo.'),
            onFinish: () => {
                uploadingLogo.value = false;
                input.value = '';
            },
        },
    );
}

function removeLogo() {
    if (confirm('Remove the store logo?')) {
        router.delete('/settings/logo', { preserveScroll: true });
    }
}

function savePassword() {
    password.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => password.reset(),
    });
}

function addStaff() {
    staff.post('/settings/users', {
        preserveScroll: true,
        onSuccess: () => staff.reset(),
    });
}

function removeStaff(id: number, name: string) {
    if (confirm(`Remove ${name}'s account?`)) {
        router.delete(`/settings/users/${id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Settings" />

    <PageHeader
        title="Settings"
        subtitle="Store details, receipt and accounts"
    />

    <!-- Branding -->
    <section class="card mb-6 overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold">Branding & theme</h2>
            <p class="text-sm text-slate-500">
                Your logo shows on the sidebar, login page, receipts and browser
                tab.
            </p>
        </div>
        <div class="grid gap-6 p-5 lg:grid-cols-[260px_1fr]">
            <!-- Logo -->
            <div>
                <div class="label">Store logo</div>
                <label
                    class="group relative flex aspect-square w-full max-w-60 cursor-pointer flex-col items-center justify-center gap-3 overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-6 text-center transition-colors hover:border-indigo-500"
                >
                    <img
                        v-if="page.props.store.logo_url"
                        :src="page.props.store.logo_url"
                        alt="Store logo"
                        class="max-h-full max-w-full rounded-lg bg-white object-contain p-2"
                    />
                    <template v-else>
                        <StoreLogo size="size-16 text-2xl" />
                        <span class="text-sm text-slate-500"
                            >Click to upload your logo<br />PNG, JPG or SVG, up
                            to 2 MB</span
                        >
                    </template>
                    <span
                        class="absolute inset-x-0 bottom-0 bg-black/60 py-2 text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100"
                        :class="uploadingLogo ? 'opacity-100' : ''"
                        >{{
                            uploadingLogo
                                ? 'Uploading…'
                                : page.props.store.logo_url
                                  ? 'Change logo'
                                  : 'Upload logo'
                        }}</span
                    >
                    <input
                        type="file"
                        accept="image/*"
                        class="sr-only"
                        @change="onLogo"
                    />
                </label>
                <p v-if="logoError" class="field-error">{{ logoError }}</p>
                <button
                    v-if="page.props.store.logo_url"
                    type="button"
                    class="btn btn-sm btn-danger mt-3"
                    @click="removeLogo"
                >
                    <Icon name="trash" :size="14" /> Remove logo
                </button>
            </div>

            <!-- Theme -->
            <div>
                <div class="label">Colour theme</div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <button
                        v-for="t in themes"
                        :key="t.id"
                        type="button"
                        class="group overflow-hidden rounded-xl border-2 text-left transition-colors"
                        :class="
                            page.props.store.theme === t.id
                                ? 'border-indigo-500'
                                : 'border-slate-200 hover:border-slate-300'
                        "
                        @click="pickTheme(t.id)"
                    >
                        <!-- Mini screen -->
                        <span
                            class="flex h-24 gap-1.5 p-2"
                            :style="{ background: t.colors.page }"
                        >
                            <span
                                class="flex w-9 flex-col gap-1 rounded p-1"
                                :style="{ background: t.colors.side }"
                            >
                                <span
                                    class="h-2.5 w-2.5 rounded-sm"
                                    :style="{ background: t.colors.accent }"
                                />
                                <span
                                    class="mt-1 h-1 rounded-full opacity-50"
                                    :style="{ background: t.colors.text }"
                                />
                                <span
                                    class="h-1 rounded-full"
                                    :style="{ background: t.colors.accent }"
                                />
                                <span
                                    class="h-1 rounded-full opacity-30"
                                    :style="{ background: t.colors.text }"
                                />
                                <span
                                    class="h-1 rounded-full opacity-30"
                                    :style="{ background: t.colors.text }"
                                />
                            </span>
                            <span class="flex flex-1 flex-col gap-1.5">
                                <span class="flex flex-1 gap-1.5">
                                    <span
                                        class="flex-1 rounded"
                                        :style="{ background: t.colors.panel }"
                                    >
                                        <span
                                            class="m-1.5 block h-1 w-2/3 rounded-full opacity-40"
                                            :style="{
                                                background: t.colors.text,
                                            }"
                                        />
                                        <span
                                            class="mx-1.5 block h-1 w-1/2 rounded-full opacity-25"
                                            :style="{
                                                background: t.colors.text,
                                            }"
                                        />
                                    </span>
                                    <span
                                        class="w-1/3 rounded p-1.5"
                                        :style="{ background: t.colors.panel }"
                                    >
                                        <span
                                            class="block h-2 rounded-sm opacity-80"
                                            :style="{
                                                background: t.colors.text,
                                            }"
                                        />
                                    </span>
                                </span>
                                <span class="flex gap-1.5">
                                    <span
                                        class="h-3 flex-1 rounded"
                                        :style="{ background: t.colors.panel }"
                                    />
                                    <span
                                        class="h-3 w-1/3 rounded bg-emerald-500"
                                    />
                                </span>
                            </span>
                        </span>
                        <span
                            class="flex items-center gap-2 border-t border-slate-200 bg-panel px-3 py-2.5"
                        >
                            <span
                                class="size-3 shrink-0 rounded-full"
                                :style="{ background: t.colors.accent }"
                            />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold">{{
                                    t.name
                                }}</span>
                                <span
                                    class="block truncate text-xs text-slate-500"
                                    >{{ t.note }}</span
                                >
                            </span>
                            <span
                                v-if="page.props.store.theme === t.id"
                                class="flex size-5 items-center justify-center rounded-full bg-indigo-600 text-white"
                            >
                                <Icon name="check" :size="12" :stroke="3" />
                            </span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <form class="card space-y-4 p-5" @submit.prevent="saveStore">
            <h2 class="font-semibold">Store & receipt</h2>
            <div>
                <label class="label" for="s-name">Store name *</label>
                <input id="s-name" v-model="store.store_name" class="input" />
                <p v-if="store.errors.store_name" class="field-error">
                    {{ store.errors.store_name }}
                </p>
            </div>
            <div>
                <label class="label" for="s-address">Address</label>
                <input
                    id="s-address"
                    v-model="store.store_address"
                    class="input"
                />
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="s-phone">Phone</label>
                    <input
                        id="s-phone"
                        v-model="store.store_phone"
                        class="input"
                    />
                </div>
                <div>
                    <label class="label" for="s-currency"
                        >Currency symbol</label
                    >
                    <input
                        id="s-currency"
                        v-model="store.currency"
                        class="input"
                    />
                    <p v-if="store.errors.currency" class="field-error">
                        {{ store.errors.currency }}
                    </p>
                </div>
                <div>
                    <label class="label" for="s-tax">Tax / VAT %</label>
                    <input
                        id="s-tax"
                        v-model="store.tax_rate"
                        type="number"
                        min="0"
                        max="100"
                        step="any"
                        class="input"
                    />
                    <p v-if="store.errors.tax_rate" class="field-error">
                        {{ store.errors.tax_rate }}
                    </p>
                </div>
            </div>
            <div>
                <label class="label" for="s-footer">Receipt footer</label>
                <input
                    id="s-footer"
                    v-model="store.receipt_footer"
                    class="input"
                />
            </div>
            <button class="btn btn-primary" :disabled="store.processing">
                Save settings
            </button>
        </form>

        <div class="space-y-6">
            <form class="card space-y-4 p-5" @submit.prevent="savePassword">
                <h2 class="font-semibold">Change your password</h2>
                <div>
                    <label class="label" for="pw-current"
                        >Current password</label
                    >
                    <input
                        id="pw-current"
                        v-model="password.current_password"
                        type="password"
                        autocomplete="current-password"
                        class="input"
                    />
                    <p
                        v-if="password.errors.current_password"
                        class="field-error"
                    >
                        {{ password.errors.current_password }}
                    </p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="pw-new">New password</label>
                        <input
                            id="pw-new"
                            v-model="password.password"
                            type="password"
                            autocomplete="new-password"
                            class="input"
                        />
                        <p v-if="password.errors.password" class="field-error">
                            {{ password.errors.password }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="pw-confirm">Confirm</label>
                        <input
                            id="pw-confirm"
                            v-model="password.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="input"
                        />
                    </div>
                </div>
                <button class="btn btn-primary" :disabled="password.processing">
                    Update password
                </button>
            </form>

            <div class="card p-5">
                <h2 class="mb-3 font-semibold">Staff accounts</h2>
                <ul
                    class="mb-4 divide-y divide-slate-100 rounded-lg border border-slate-200"
                >
                    <li
                        v-for="u in users"
                        :key="u.id"
                        class="flex items-center justify-between px-3 py-2 text-sm"
                    >
                        <div>
                            <div class="font-medium">{{ u.name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ u.email }} · since
                                {{ formatDate(u.created_at) }}
                            </div>
                        </div>
                        <button
                            v-if="u.id !== page.props.auth.user.id"
                            class="btn btn-sm btn-danger"
                            title="Remove"
                            @click="removeStaff(u.id, u.name)"
                        >
                            <Icon name="trash" :size="14" />
                        </button>
                        <span v-else class="text-xs text-slate-400">You</span>
                    </li>
                </ul>
                <form
                    class="grid gap-3 sm:grid-cols-3"
                    @submit.prevent="addStaff"
                >
                    <div>
                        <input
                            v-model="staff.name"
                            class="input"
                            placeholder="Name"
                        />
                        <p v-if="staff.errors.name" class="field-error">
                            {{ staff.errors.name }}
                        </p>
                    </div>
                    <div>
                        <input
                            v-model="staff.email"
                            type="email"
                            class="input"
                            placeholder="Email"
                        />
                        <p v-if="staff.errors.email" class="field-error">
                            {{ staff.errors.email }}
                        </p>
                    </div>
                    <div>
                        <input
                            v-model="staff.password"
                            type="password"
                            autocomplete="new-password"
                            class="input"
                            placeholder="Password"
                        />
                        <p v-if="staff.errors.password" class="field-error">
                            {{ staff.errors.password }}
                        </p>
                    </div>
                    <button
                        class="btn sm:col-span-3"
                        :disabled="staff.processing"
                    >
                        <Icon name="plus" :size="16" /> Add staff account
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
