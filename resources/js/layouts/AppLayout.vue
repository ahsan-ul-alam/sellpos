<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import Icon from '@/components/Icon.vue';
import StoreLogo from '@/components/StoreLogo.vue';
import { applyTheme } from '@/lib/themes';

const page = usePage();
const sidebarOpen = ref(false);

type NavItem = { label: string; href: string; icon: string; match: RegExp };

const nav: NavItem[] = [
    { label: 'Checkout', href: '/pos', icon: 'cart', match: /^\/pos/ },
    { label: 'Dashboard', href: '/', icon: 'home', match: /^\/$/ },
    { label: 'Sales', href: '/sales', icon: 'receipt', match: /^\/sales/ },
    { label: 'Orders', href: '/orders', icon: 'clipboard', match: /^\/orders/ },
    { label: 'Dues', href: '/dues', icon: 'wallet', match: /^\/dues/ },
    {
        label: 'Products',
        href: '/products',
        icon: 'tags',
        match: /^\/products/,
    },
    {
        label: 'Purchasing',
        href: '/purchases',
        icon: 'truck',
        match: /^\/purchases/,
    },
    {
        label: 'Customers',
        href: '/customers',
        icon: 'users',
        match: /^\/customers/,
    },
    {
        label: 'Expenses',
        href: '/expenses',
        icon: 'cash',
        match: /^\/expenses/,
    },
    { label: 'Reports', href: '/reports', icon: 'chart', match: /^\/reports/ },
    { label: 'Settings', href: '/settings', icon: 'cog', match: /^\/settings/ },
];

// Bottom tab bar on phones: the screens used most at the counter.
const tabs = nav.filter((n) =>
    ['/pos', '/', '/sales', '/dues'].includes(n.href),
);

const path = computed(() => page.url.split('?')[0]);
const user = computed(() => page.props.auth.user);
const onPos = computed(() => path.value.startsWith('/pos'));
const title = computed(
    () => nav.find((n) => n.match.test(path.value))?.label ?? '',
);

// Section headings in the sidebar, keyed by the index of their first item.
const sectionStarts: Record<number, string> = {
    0: 'Sell',
    5: 'Manage',
    9: 'Business',
};

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(' ')
        .map((w) => w.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase(),
);

// Keep the page colours in step with the store's chosen theme.
watch(() => page.props.store.theme, applyTheme, { immediate: true });

const now = ref(new Date());
let clock: ReturnType<typeof setInterval> | undefined;
onMounted(() => (clock = setInterval(() => (now.value = new Date()), 30_000)));
onUnmounted(() => clearInterval(clock));

const stamp = computed(
    () =>
        `${now.value.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' })} ${now.value.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })}`,
);

// Toasts for flash messages.
const toast = ref<{ type: 'success' | 'error'; text: string } | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => page.props.flash,
    (flash) => {
        const text = flash?.error ?? flash?.success;

        if (!text) {
            return;
        }

        toast.value = { type: flash?.error ? 'error' : 'success', text };
        clearTimeout(timer);
        timer = setTimeout(() => (toast.value = null), 4500);
    },
    { immediate: true, deep: true },
);

const stopListening = router.on('navigate', () => (sidebarOpen.value = false));
onUnmounted(stopListening);
</script>

<template>
    <div class="min-h-screen">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-slate-200 bg-slate-950 transition-transform duration-200 lg:translate-x-0 print:hidden"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <Link href="/" class="flex items-center gap-3 px-4 pt-5 pb-5">
                <StoreLogo size="size-11 text-base" />
                <span class="min-w-0 leading-tight">
                    <span
                        class="block truncate text-[15px] font-bold text-slate-900"
                    >
                        {{ page.props.store.store_name }}
                    </span>
                    <span
                        class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500"
                    >
                        <span class="size-1.5 rounded-full bg-emerald-500" />
                        Till open
                    </span>
                </span>
            </Link>

            <nav class="flex-1 overflow-y-auto px-3 pb-4">
                <template v-for="(item, i) in nav" :key="item.href">
                    <div
                        v-if="sectionStarts[i]"
                        class="px-3 pt-4 pb-1.5 text-[11px] font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        {{ sectionStarts[i] }}
                    </div>
                    <Link
                        :href="item.href"
                        class="group relative mb-0.5 flex h-10 items-center gap-3 rounded-lg px-3 text-sm transition-colors"
                        :class="
                            item.match.test(path)
                                ? 'bg-indigo-50 font-semibold text-indigo-800'
                                : 'text-slate-600 hover:bg-slate-100/70 hover:text-slate-900'
                        "
                    >
                        <span
                            v-if="item.match.test(path)"
                            class="absolute inset-y-2 -left-3 w-1 rounded-r-full bg-indigo-500"
                        />
                        <Icon
                            :name="item.icon"
                            :size="18"
                            :class="
                                item.match.test(path)
                                    ? 'text-indigo-400'
                                    : 'text-slate-500 group-hover:text-slate-700'
                            "
                        />
                        {{ item.label }}
                        <span
                            v-if="
                                item.href === '/products' &&
                                page.props.lowStockCount
                            "
                            class="ml-auto rounded-full bg-amber-100 px-1.5 text-[11px] font-semibold text-amber-700"
                            >{{ page.props.lowStockCount }}</span
                        >
                    </Link>
                </template>
            </nav>

            <div
                class="m-3 flex items-center gap-3 rounded-lg border border-slate-200 bg-panel p-2.5"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700"
                    >{{ initials }}</span
                >
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block truncate text-sm font-medium">{{
                        user?.name
                    }}</span>
                    <span class="block truncate text-xs text-slate-500">{{
                        user?.email
                    }}</span>
                </span>
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="rounded-md p-1.5 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
                    title="Log out"
                >
                    <Icon name="logout" :size="16" />
                </Link>
            </div>
        </aside>

        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-black/50 lg:hidden"
            @click="sidebarOpen = false"
        />

        <div class="pb-16 lg:pb-0 lg:pl-60 print:p-0">
            <!-- Top bar -->
            <header
                class="sticky top-0 z-20 border-b border-slate-200 bg-panel print:hidden"
            >
                <div
                    v-if="page.props.demo"
                    class="flex items-center justify-center gap-2 bg-amber-500 px-3 py-1.5 text-center text-xs font-semibold text-slate-950"
                    role="status"
                >
                    <Icon name="alert" :size="14" />
                    Demo mode: look around freely. Adding, editing and deleting
                    are turned off.
                </div>
                <div class="flex h-16 items-center gap-3 px-3 sm:px-5">
                    <button
                        class="btn btn-ghost size-9 px-0 lg:hidden"
                        aria-label="Open menu"
                        @click="sidebarOpen = true"
                    >
                        <Icon name="menu" :size="19" />
                    </button>
                    <div class="min-w-0 leading-tight">
                        <div class="truncate text-xs text-slate-500">
                            <span class="font-medium text-slate-700">{{
                                page.props.store.store_name
                            }}</span>
                            · Till 1 · {{ user?.name }}
                        </div>
                        <div class="truncate text-lg font-semibold">
                            {{ title }}
                        </div>
                    </div>

                    <div class="ml-auto flex items-center gap-2">
                        <Link
                            v-if="page.props.lowStockCount"
                            href="/products?stock=low"
                            class="hidden h-8 items-center rounded-md bg-amber-500 px-3 text-xs font-semibold text-slate-950 transition-opacity hover:opacity-90 sm:inline-flex"
                        >
                            Low stock: {{ page.props.lowStockCount }}
                        </Link>
                        <span
                            class="hidden h-8 items-center rounded-md border border-slate-200 px-2.5 text-xs text-slate-500 tabular-nums md:inline-flex"
                        >
                            {{ stamp }}
                        </span>
                        <Link
                            v-if="!onPos"
                            href="/pos"
                            class="btn btn-success h-8 text-xs"
                        >
                            <Icon name="cart" :size="15" /> <span
                                class="hidden sm:inline"
                                >Checkout</span
                            >
                        </Link>
                        <Link
                            href="/settings"
                            class="hidden h-8 items-center gap-1.5 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white transition-colors hover:bg-indigo-500 sm:inline-flex"
                        >
                            {{ user?.name }}
                        </Link>
                    </div>
                </div>
            </header>

            <main
                :class="
                    onPos ? 'p-3 sm:p-4' : 'mx-auto max-w-[1440px] p-4 sm:p-6'
                "
                class="print:p-0"
            >
                <slot />
            </main>
        </div>

        <!-- Phone tab bar -->
        <nav
            class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-slate-950 pb-[env(safe-area-inset-bottom)] lg:hidden print:hidden"
        >
            <div class="grid grid-cols-5">
                <Link
                    v-for="tab in tabs"
                    :key="tab.href"
                    :href="tab.href"
                    class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium"
                    :class="
                        tab.match.test(path)
                            ? 'text-indigo-400'
                            : 'text-slate-500'
                    "
                >
                    <Icon :name="tab.icon" :size="20" />
                    {{ tab.label }}
                </Link>
                <button
                    class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium text-slate-500"
                    @click="sidebarOpen = true"
                >
                    <Icon name="menu" :size="20" />
                    More
                </button>
            </div>
        </nav>

        <!-- Toast -->
        <Transition
            enter-from-class="translate-y-2 opacity-0"
            leave-to-class="translate-y-2 opacity-0"
            enter-active-class="transition duration-150"
            leave-active-class="transition duration-150"
        >
            <div
                v-if="toast"
                class="fixed right-4 bottom-20 z-50 flex w-[calc(100%-2rem)] max-w-sm items-center gap-2.5 rounded-md border border-slate-300 bg-slate-950 px-3.5 py-3 text-sm text-slate-900 shadow-lift lg:bottom-5 print:hidden"
                role="status"
            >
                <Icon
                    :name="toast.type === 'error' ? 'alert' : 'check'"
                    :size="17"
                    :class="
                        toast.type === 'error'
                            ? 'text-red-400'
                            : 'text-emerald-400'
                    "
                />
                <span class="flex-1">{{ toast.text }}</span>
                <button
                    class="rounded p-0.5 text-slate-500 hover:text-slate-900"
                    aria-label="Dismiss"
                    @click="toast = null"
                >
                    <Icon name="x" :size="15" />
                </button>
            </div>
        </Transition>
    </div>
</template>
