<script setup lang="ts">
import Pagination from '@/components/ui/Pagination.vue';
import { useCurrency } from '@/composables/useCurrency';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

interface OrderRow {
    id: number;
    invoice_number: string;
    customer_name: string;
    customer_tax_id: string | null;
    total: number;
    user_name: string | null;
    created_at: string | null;
    items_count: number;
}

interface Paginated<T> {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    orders: Paginated<OrderRow>;
    filters: { search: string };
}>();

const { currency, format } = useCurrency();

const search = ref(props.filters.search);

let timer: ReturnType<typeof setTimeout> | null = null;
watch(search, (val) => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('cashier.queue'), { q: val }, { preserveState: true, replace: true });
    }, 300);
});

function timeAgo(iso: string | null): string {
    if (!iso) return '—';
    const seconds = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
    if (seconds < 60) return `${seconds}s`;
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h`;
    return new Date(iso).toLocaleString();
}

function refresh() {
    router.reload({ only: ['orders'] });
}
</script>

<template>
    <Head title="Caja — Cola de cobro" />

    <AppLayout>
        <template #header>Caja — Órdenes pendientes</template>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar por número, cliente o RNC..."
                class="input max-w-md"
            />
            <button class="btn-secondary" @click="refresh">↻ Actualizar</button>
        </div>

        <div v-if="orders.data.length === 0" class="card card-body text-center text-neutral-400">
            <div class="text-5xl mb-2">✨</div>
            <p class="text-sm">No hay órdenes pendientes de cobro.</p>
        </div>

        <div v-else class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="o in orders.data"
                :key="o.id"
                :href="route('cashier.pay', o.id)"
                class="card card-body block hover:border-indigo-300 hover:shadow-md transition"
            >
                <div class="flex items-start justify-between">
                    <div class="font-mono text-xs text-neutral-500">{{ o.invoice_number }}</div>
                    <div class="text-xs text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">
                        hace {{ timeAgo(o.created_at) }}
                    </div>
                </div>
                <div class="mt-2 font-semibold text-neutral-900">{{ o.customer_name }}</div>
                <div v-if="o.customer_tax_id" class="text-xs text-neutral-500">{{ o.customer_tax_id }}</div>
                <div class="mt-3 flex items-end justify-between">
                    <div class="text-xs text-neutral-500">
                        {{ o.items_count }} {{ o.items_count === 1 ? 'producto' : 'productos' }}
                        <div v-if="o.user_name" class="text-neutral-400">por {{ o.user_name }}</div>
                    </div>
                    <div class="text-xl font-bold">{{ currency }} {{ format(o.total) }}</div>
                </div>
            </Link>
        </div>

        <Pagination :links="orders.links" />
    </AppLayout>
</template>
