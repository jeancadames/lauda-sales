<script setup lang="ts">
import Pagination from '@/components/ui/Pagination.vue';
import { useCurrency } from '@/composables/useCurrency';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

interface OrderRow {
    id: number;
    invoice_number: string;
    status: string;
    status_label: string;
    customer_name: string;
    total: number;
    user_name: string | null;
    cashier_name: string | null;
    created_at: string | null;
    paid_at: string | null;
    can_edit: boolean;
}

interface Paginated<T> {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    orders: Paginated<OrderRow>;
    filters: { status: string };
    is_privileged: boolean;
}>();

const { currency, format } = useCurrency();

const status = ref(props.filters.status);

watch(status, (val) => {
    router.get(route('counter.orders'), { status: val }, { preserveState: true, replace: true });
});

function statusClass(s: string) {
    return {
        'bg-green-50 text-green-700': s === 'paid',
        'bg-amber-50 text-amber-700': s === 'pending_payment',
        'bg-red-50 text-red-700': s === 'cancelled',
    };
}

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString();
}

function cancelOrder(o: OrderRow) {
    if (!confirm(`¿Cancelar la orden ${o.invoice_number}?`)) return;
    router.delete(route('counter.destroy', o.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Mis órdenes" />

    <AppLayout>
        <template #header>{{ is_privileged ? 'Órdenes de mostrador' : 'Mis órdenes' }}</template>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <select v-model="status" class="input max-w-xs">
                <option value="">Todos los estados</option>
                <option value="pending_payment">Pendientes de cobro</option>
                <option value="paid">Cobradas</option>
                <option value="cancelled">Canceladas</option>
            </select>
            <Link :href="route('counter.index')" class="btn-primary">+ Nueva orden</Link>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left">N°</th>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-left">Cliente</th>
                        <th v-if="is_privileged" class="px-4 py-3 text-left">Facturador</th>
                        <th class="px-4 py-3 text-left">Cajero</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-sm">
                    <tr v-for="o in orders.data" :key="o.id" class="hover:bg-neutral-50">
                        <td class="px-4 py-3 font-mono">{{ o.invoice_number }}</td>
                        <td class="px-4 py-3 text-neutral-500">{{ fmtDate(o.created_at) }}</td>
                        <td class="px-4 py-3">{{ o.customer_name }}</td>
                        <td v-if="is_privileged" class="px-4 py-3 text-neutral-500">{{ o.user_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-neutral-500">{{ o.cashier_name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ currency }} {{ format(o.total) }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs" :class="statusClass(o.status)">
                                {{ o.status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link
                                v-if="o.can_edit"
                                :href="route('counter.edit', o.id)"
                                class="text-indigo-600 hover:underline"
                            >
                                Editar
                            </Link>
                            <button
                                v-if="o.can_edit"
                                class="ml-3 text-red-600 hover:underline"
                                @click="cancelOrder(o)"
                            >
                                Cancelar
                            </button>
                            <Link
                                v-if="o.status === 'paid'"
                                :href="route('sales.show', o.id)"
                                class="text-indigo-600 hover:underline"
                            >
                                Ver factura
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="orders.data.length === 0">
                        <td :colspan="is_privileged ? 8 : 7" class="px-4 py-10 text-center text-neutral-400">
                            Sin órdenes aún.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="orders.links" />
    </AppLayout>
</template>
