import { usePage } from '@inertiajs/vue3';
import type { OrderStatus, PaymentMethod } from '@/types';

export const paymentMethods: { value: PaymentMethod; label: string }[] = [
    { value: 'cash', label: 'Cash' },
    { value: 'card', label: 'Card' },
    { value: 'mobile', label: 'Mobile banking' },
    { value: 'bank', label: 'Bank transfer' },
];

export function methodLabel(method: string): string {
    return paymentMethods.find((m) => m.value === method)?.label ?? method;
}

const numberFormat = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/** Round to 2 decimals the same way the server does. */
export function round2(value: number): number {
    return Math.round((value + Number.EPSILON) * 100) / 100;
}

export function useMoney() {
    const page = usePage();

    return (value: number | string | null | undefined): string => {
        const symbol = page.props.store?.currency ?? '';

        return `${symbol}${numberFormat.format(Number(value ?? 0))}`;
    };
}

export function qty(value: number | string): string {
    const n = Number(value);

    return Number.isInteger(n) ? String(n) : n.toFixed(2);
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    // Plain dates ("2026-12-13") are read as local days, not UTC midnight.
    const date = new Date(value.length === 10 ? `${value}T00:00:00` : value);

    return date.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
}

export function today(): string {
    const d = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

export const orderStatuses: { value: OrderStatus; label: string }[] = [
    { value: 'pending', label: 'Pending' },
    { value: 'confirmed', label: 'Confirmed' },
    { value: 'ready', label: 'Ready' },
    { value: 'completed', label: 'Delivered' },
    { value: 'cancelled', label: 'Cancelled' },
];
