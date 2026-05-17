<script setup lang="ts">
import Flash from '@/components/ui/Flash.vue';
import type { PageProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage<PageProps>();
const user = computed(() => page.props.auth.user);
const tenant = computed(() => page.props.tenant);

const role = computed(() => user.value?.role ?? '');
const isPrivileged = computed(() => role.value === 'owner' || role.value === 'admin');
const canSellDirectly = computed(() => ['owner', 'admin', 'seller'].includes(role.value));
const canUseCounter = computed(() => ['owner', 'admin', 'clerk'].includes(role.value));
const canUseCashier = computed(() => ['owner', 'admin', 'cashier'].includes(role.value));

const isDirectMode = computed(() => tenant.value?.billing_mode === 'direct');
const isCounterMode = computed(() => tenant.value?.billing_mode === 'counter');

const mobileOpen = ref(false);

function logout() {
    router.post(route('logout'));
}

interface NavItem {
    name: string;
    href: string;
    icon: string;
    visible: boolean;
}

const navigation = computed<NavItem[]>(() => [
    { name: 'Dashboard', href: route('dashboard'), icon: '📊', visible: true },

    // POS Directo: solo en modo direct
    {
        name: 'POS — Vender',
        href: canSellDirectly.value && isDirectMode.value ? route('pos.index') : '',
        icon: '🧾',
        visible: canSellDirectly.value && isDirectMode.value,
    },

    // Mostrador (clerk): solo en modo counter
    {
        name: 'Mostrador',
        href: canUseCounter.value && isCounterMode.value ? route('counter.index') : '',
        icon: '🛒',
        visible: canUseCounter.value && isCounterMode.value,
    },
    {
        name: 'Mis órdenes',
        href: canUseCounter.value && isCounterMode.value ? route('counter.orders') : '',
        icon: '📋',
        visible: canUseCounter.value && isCounterMode.value,
    },

    // Caja: solo en modo counter
    {
        name: 'Caja — Cobrar',
        href: canUseCashier.value && isCounterMode.value ? route('cashier.queue') : '',
        icon: '💵',
        visible: canUseCashier.value && isCounterMode.value,
    },

    // Historial general (todos los roles del tenant)
    { name: 'Ventas', href: route('sales.index'), icon: '💰', visible: true },

    { name: 'Productos', href: route('products.index'), icon: '📦', visible: true },
    { name: 'Clientes', href: route('customers.index'), icon: '👥', visible: true },
    { name: 'Proveedores', href: isPrivileged.value ? route('suppliers.index') : '', icon: '🚚', visible: isPrivileged.value },
    { name: 'Importar datos', href: isPrivileged.value ? route('imports.index') : '', icon: '📥', visible: isPrivileged.value },
]);

const settingsNav = computed(() => [
    { name: 'Mi Perfil', href: route('settings.profile.edit'), visible: true },
    { name: 'Contraseña', href: route('settings.password.edit'), visible: true },
    { name: 'Empresa', href: route('settings.company.edit'), visible: true },
    { name: 'Usuarios', href: isPrivileged.value ? route('settings.users.index') : '', visible: isPrivileged.value },
]);
</script>

<template>
    <div class="min-h-screen bg-neutral-50">
        <div v-if="mobileOpen" class="fixed inset-0 z-40 lg:hidden">
            <div class="fixed inset-0 bg-neutral-900/50" @click="mobileOpen = false" />
        </div>

        <aside
            class="fixed inset-y-0 left-0 z-50 w-64 transform overflow-y-auto border-r border-neutral-200 bg-white transition-transform lg:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        >
            <div class="flex h-16 items-center gap-2 border-b border-neutral-200 px-6">
                <span class="text-2xl">📊</span>
                <span class="font-bold text-neutral-900">Lauda Sales</span>
            </div>

            <div class="border-b border-neutral-200 px-6 py-3">
                <div class="text-xs uppercase tracking-wide text-neutral-500">Empresa</div>
                <div class="truncate text-sm font-medium text-neutral-900">
                    {{ tenant?.business_name ?? '—' }}
                </div>
            </div>

            <nav class="space-y-1 p-3 pb-32">
                <Link
                    v-for="item in navigation.filter(n => n.visible)"
                    :key="item.name"
                    :href="item.href"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100"
                >
                    <span>{{ item.icon }}</span>
                    {{ item.name }}
                </Link>

                <div class="pt-4">
                    <div class="px-3 pb-1 text-xs font-semibold uppercase tracking-wider text-neutral-400">Ajustes</div>
                    <Link
                        v-for="item in settingsNav.filter(n => n.visible)"
                        :key="item.name"
                        :href="item.href"
                        class="block rounded-md px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100"
                    >
                        {{ item.name }}
                    </Link>
                </div>
            </nav>

            <div class="absolute bottom-0 left-0 right-0 border-t border-neutral-200 bg-white p-3">
                <div class="mb-2 px-3 py-2 text-xs">
                    <div class="font-medium text-neutral-900">{{ user?.name }}</div>
                    <div class="text-neutral-500">{{ user?.role_label }}</div>
                </div>
                <button class="btn-secondary w-full" @click="logout">Cerrar sesión</button>
            </div>
        </aside>

        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-neutral-200 bg-white px-4 lg:px-8">
                <button
                    class="rounded-md p-2 text-neutral-600 hover:bg-neutral-100 lg:hidden"
                    @click="mobileOpen = !mobileOpen"
                >
                    ☰
                </button>
                <h1 class="text-lg font-semibold text-neutral-900">
                    <slot name="header" />
                </h1>
                <div />
            </header>

            <main class="px-4 py-6 lg:px-8">
                <Flash />
                <slot />
            </main>
        </div>
    </div>
</template>
