<script setup lang="ts">
import Pagination from '@/components/ui/Pagination.vue';
import { useCurrency } from '@/composables/useCurrency';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

interface SaleRow {
    id: number;
    invoice_number: string;
    created_at: string | null;
    paid_at: string | null;
    customer_name: string;
    total: number;
    status: string;
    status_label: string;
    payment_method: string | null;
    payment_method_label: string | null;
    user_name: string | null;
}

interface Paginated<T> {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    sales: Paginated<SaleRow>;
    filters: { search: string; status: string; from: string; to: string };
    statuses: Array<{ value: string; label: string }>;
}>();

const { currency, format } = useCurrency();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const from = ref(props.filters.from);
const to = ref(props.filters.to);

let timer: ReturnType<typeof setTimeout> | null = null;
function applyFilters() {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('sales.index'), {
            q: search.value,
            status: status.value,
            from: from.value,
            to: to.value,
        }, { preserveState: true, replace: true });
    }, 300);
}

watch([search, status, from, to], applyFilters);

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString();
}

function statusClass(s: string) {
    return {
        'bg-green-50 text-green-700': s === 'paid',
        'bg-amber-50 text-amber-700': s === 'pending_payment' || s === 'draft',
        'bg-red-50 text-red-700': s === 'cancelled',
    };
}
</script>

<template>
    <Head title="Ventas" />

    <AppLayout>
        <template #header>Ventas</template>

        <div class="card card-body mb-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <input v-model="search" type="text" placeholder="Factura, cliente, RNC..." class="input" />
                <select v-model="status" class="input">
                    <option value="">Todos los estados</option>
                    <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
                <input v-model="from" type="date" class="input" />
                <input v-model="to" type="date" class="input" />
            </div>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Factura</th>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-left">Cliente</th>
                        <th class="px-4 py-3 text-left">Vendedor</th>
                        <th class="px-4 py-3 text-left">Pago</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-sm">
                    <tr v-for="s in sales.data" :key="s.id" class="hover:bg-neutral-50">
                        <td class="px-4 py-3 font-mono">
                            <Link :href="route('sales.show', s.id)" class="text-indigo-600 hover:underline">
                                {{ s.invoice_number }}
                            </Link>
                        </td>
                        <td class="px-4 py-3 text-neutral-500">{{ fmtDate(s.created_at) }}</td>
                        <td class="px-4 py-3">{{ s.customer_name }}</td>
                        <td class="px-4 py-3 text-neutral-500">{{ s.user_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-neutral-500">{{ s.payment_method_label ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ currency }} {{ format(s.total) }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs" :class="statusClass(s.status)">
                                {{ s.status_label }}
                            </span>
                        </td>
                    </tr>
                    <tr v-if="sales.data.length === 0">
                        <td colspan="7" class="px-4 py-10 text-center text-neutral-400">
                            Sin ventas aún. Ve a "POS — Vender" para registrar una.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="sales.links" />
    </AppLayout>
</template>
