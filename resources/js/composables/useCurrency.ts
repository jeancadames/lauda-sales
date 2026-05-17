import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { PageProps } from '@/types';

export function useCurrency() {
    const page = usePage<PageProps>();

    const currency = computed(() => page.props.tenant?.currency ?? 'DOP');
    const taxRate = computed(() => page.props.tenant?.tax_rate ?? 0);

    function format(value: number | string): string {
        const n = typeof value === 'string' ? parseFloat(value) : value;
        if (isNaN(n)) return '0.00';
        return new Intl.NumberFormat('es-DO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(n);
    }

    function formatWithCurrency(value: number | string): string {
        return `${currency.value} ${format(value)}`;
    }

    return { currency, taxRate, format, formatWithCurrency };
}
