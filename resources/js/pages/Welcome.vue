<script setup lang="ts">
import type { PageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<PageProps>();
const isAuthed = computed(() => page.props.auth.user !== null);
</script>

<template>
    <Head title="Bienvenido" />

    <div class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-indigo-50">
        <nav class="flex items-center justify-between px-6 py-4">
            <div class="flex items-center gap-2 text-xl font-bold text-indigo-600">
                <span class="text-2xl">📊</span> Lauda Sales
            </div>
            <div class="flex items-center gap-3">
                <template v-if="isAuthed">
                    <Link :href="route('dashboard')" class="btn-primary">Ir al panel</Link>
                </template>
                <template v-else>
                    <Link :href="route('login')" class="btn-secondary">Iniciar sesión</Link>
                    <Link :href="route('register')" class="btn-primary">Crear cuenta</Link>
                </template>
            </div>
        </nav>

        <main class="mx-auto max-w-4xl px-6 py-20 text-center">
            <h1 class="text-4xl font-bold tracking-tight text-neutral-900 sm:text-5xl">
                Punto de venta y facturación
                <span class="text-indigo-600">multi-empresa</span>
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg text-neutral-600">
                Maneja tu inventario, clientes y proveedores. Factura directamente o
                separa mostrador y caja. Plantillas de ticket y hoja normal incluidas.
            </p>
            <div class="mt-10 flex justify-center gap-4">
                <Link :href="route('register')" class="btn-primary">Empezar gratis</Link>
                <Link :href="route('login')" class="btn-secondary">Ya tengo cuenta</Link>
            </div>

            <div class="mt-20 grid grid-cols-1 gap-6 text-left md:grid-cols-3">
                <div class="card card-body">
                    <div class="mb-2 text-3xl">🏪</div>
                    <h3 class="font-semibold">POS Directo</h3>
                    <p class="text-sm text-neutral-600">Un usuario factura y cobra en una sola operación.</p>
                </div>
                <div class="card card-body">
                    <div class="mb-2 text-3xl">🧾</div>
                    <h3 class="font-semibold">Mostrador a Caja</h3>
                    <p class="text-sm text-neutral-600">Facturador crea la orden, cajero cobra. Ideal para supermercados.</p>
                </div>
                <div class="card card-body">
                    <div class="mb-2 text-3xl">📦</div>
                    <h3 class="font-semibold">Carga masiva</h3>
                    <p class="text-sm text-neutral-600">Sube tu inventario, clientes y proveedores con plantillas Excel.</p>
                </div>
            </div>
        </main>

        <footer class="border-t border-neutral-200 bg-white py-6 text-center text-sm text-neutral-500">
            © {{ new Date().getFullYear() }} Lauda Sales
        </footer>
    </div>
</template>
