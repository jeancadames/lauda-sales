<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    stats: {
        products: number;
        customers: number;
        suppliers: number;
        active_products: number;
    };
}>();
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <template #header>Dashboard</template>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card card-body">
                <div class="text-sm text-neutral-500">Productos</div>
                <div class="mt-1 text-2xl font-semibold">{{ stats.products }}</div>
                <div class="mt-1 text-xs text-neutral-400">{{ stats.active_products }} activos</div>
            </div>
            <div class="card card-body">
                <div class="text-sm text-neutral-500">Clientes</div>
                <div class="mt-1 text-2xl font-semibold">{{ stats.customers }}</div>
            </div>
            <div class="card card-body">
                <div class="text-sm text-neutral-500">Proveedores</div>
                <div class="mt-1 text-2xl font-semibold">{{ stats.suppliers }}</div>
            </div>
            <div class="card card-body">
                <div class="text-sm text-neutral-500">Ventas hoy</div>
                <div class="mt-1 text-2xl font-semibold">—</div>
                <div class="mt-1 text-xs text-neutral-400">Disponible en Fase 3</div>
            </div>
        </div>

        <div class="mt-6 card card-body">
            <h3 class="font-semibold">Próximos pasos</h3>
            <ul class="mt-3 space-y-2 text-sm text-neutral-600">
                <li>• Configura los datos de tu empresa en <strong>Ajustes → Empresa</strong>.</li>
                <li>• Invita usuarios en <strong>Ajustes → Usuarios</strong>.</li>
                <li>• El módulo de venta llegará en la siguiente fase.</li>
            </ul>
        </div>
    </AppLayout>
</template>
