<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import Icon from '@/components/Icon.vue';
import StoreLogo from '@/components/StoreLogo.vue';

const page = usePage();

/** The seeded admin account (see DatabaseSeeder), offered on the demo. */
const DEMO_LOGIN = { email: 'admin@store.test', password: 'password' };

const form = useForm({
    email: page.props.demo ? DEMO_LOGIN.email : '',
    password: page.props.demo ? DEMO_LOGIN.password : '',
    remember: true,
});
const showPassword = ref(false);

const features = [
    {
        icon: 'barcode',
        title: 'Scan and sell',
        text: 'USB scanner or phone camera',
    },
    {
        icon: 'wallet',
        title: 'Track every due',
        text: 'Know who owes what, collect in one tap',
    },
    {
        icon: 'receipt',
        title: 'Print receipts',
        text: '80mm thermal or A4 invoices',
    },
    {
        icon: 'chart',
        title: 'See your profit',
        text: 'Sales, stock and expenses in one place',
    },
];

function submit() {
    form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Log in" />
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
        <div
            class="hidden flex-col justify-between border-r border-slate-200 bg-slate-950 p-10 text-slate-900 lg:flex"
        >
            <div class="flex items-center gap-3">
                <StoreLogo size="size-12 text-lg" />
                <span class="text-lg font-bold">{{
                    page.props.store.store_name
                }}</span>
            </div>
            <div class="max-w-md">
                <h2 class="text-3xl leading-tight font-bold tracking-tight">
                    Everything your shop counter needs,
                    <span class="text-indigo-400">in one screen.</span>
                </h2>
                <ul
                    class="mt-8 grid gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200"
                >
                    <li
                        v-for="f in features"
                        :key="f.title"
                        class="flex items-center gap-3.5 bg-slate-950 p-4"
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-400"
                        >
                            <Icon :name="f.icon" :size="18" />
                        </span>
                        <span>
                            <span class="block text-sm font-semibold">{{
                                f.title
                            }}</span>
                            <span class="block text-sm text-slate-500">{{
                                f.text
                            }}</span>
                        </span>
                    </li>
                </ul>
            </div>
            <p class="text-xs text-slate-500">
                Sales · Orders · Dues · Stock · Reports
            </p>
        </div>
        <div class="flex flex-col items-center justify-center p-6">
            <div class="w-full max-w-sm">
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <StoreLogo />
                    <span class="font-semibold">{{
                        page.props.store.store_name
                    }}</span>
                </div>

                <div class="card p-6 sm:p-8">
                    <h1 class="text-xl font-bold tracking-tight">Sign in</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Use your staff account to open the till.
                    </p>
                    <div
                        v-if="page.props.demo"
                        class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
                    >
                        <p class="font-semibold">
                            Demo login (already filled in)
                        </p>
                        <p class="mt-1">
                            Email:
                            <span class="font-mono">{{
                                DEMO_LOGIN.email
                            }}</span>
                            <br />
                            Password:
                            <span class="font-mono">{{
                                DEMO_LOGIN.password
                            }}</span>
                        </p>
                        <p class="mt-1 text-xs">
                            This demo is read-only: you can look around but not
                            change anything.
                        </p>
                    </div>

                    <form class="mt-6 space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="label" for="email">Email</label>
                            <input
                                id="email"
                                v-model="form.email"
                                v-focus
                                type="email"
                                autocomplete="username"
                                class="input"
                            />
                            <p v-if="form.errors.email" class="field-error">
                                {{ form.errors.email }}
                            </p>
                        </div>
                        <div>
                            <label class="label" for="password">Password</label>
                            <div class="relative">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    class="input pr-14"
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded px-1.5 py-0.5 text-xs font-medium text-slate-500 hover:text-slate-900"
                                    @click="showPassword = !showPassword"
                                >
                                    {{ showPassword ? 'Hide' : 'Show' }}
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="field-error">
                                {{ form.errors.password }}
                            </p>
                        </div>
                        <label
                            class="flex items-center gap-2 text-sm text-slate-600"
                        >
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="size-4 rounded border-slate-300 accent-indigo-600"
                            />
                            Keep me signed in
                        </label>
                        <button
                            type="submit"
                            class="btn btn-primary w-full"
                            :disabled="form.processing"
                        >
                            Sign in
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
