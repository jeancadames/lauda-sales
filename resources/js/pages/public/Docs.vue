<script setup lang="ts">
import PublicNav from '@/components/PublicNav.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BookOpen,
    Keyboard,
    Mail,
    Printer,
    Receipt,
    Rocket,
    ShoppingCart,
    Upload,
    Users,
} from 'lucide-vue-next';

const guias = [
    {
        icon: Rocket,
        iconBg: 'bg-red-500/10 text-red-500',
        title: 'Primeros pasos',
        body: 'De cero a vender en 5 minutos.',
        items: [
            'Crea tu cuenta en registro',
            'Elige modo (directo o mostrador→caja)',
            'Descarga plantillas CSV',
            'Carga tu inventario',
            'Invita a tu equipo',
            'Abre el POS y vende',
        ],
    },
    {
        icon: Receipt,
        iconBg: 'bg-blue-500/10 text-blue-500',
        title: 'Modos de facturación',
        body: 'Elige el que se ajusta a tu negocio.',
        items: [
            'Directo: un usuario factura y cobra. Tiendas pequeñas',
            'Mostrador → Caja: facturador arma, cajero cobra. Supermercados',
            'Configurable en Ajustes → Empresa cuando quieras',
        ],
    },
    {
        icon: Users,
        iconBg: 'bg-purple-500/10 text-purple-500',
        title: 'Roles del sistema',
        body: 'Permisos claros, datos seguros.',
        items: [
            'Owner — dueño, control total',
            'Admin — administra usuarios y configuración',
            'Vendedor — opera el POS directo',
            'Facturador — arma órdenes en mostrador',
            'Cajero — cobra órdenes pendientes',
        ],
    },
    {
        icon: Upload,
        iconBg: 'bg-emerald-500/10 text-emerald-500',
        title: 'Carga masiva CSV',
        body: 'Sube cientos de productos en segundos.',
        items: [
            'Descarga la plantilla del tipo correcto',
            'Llénala con tus datos respetando columnas',
            'Sube y revisa errores fila por fila',
            'Re-importa el mismo archivo: códigos existentes se actualizan',
        ],
    },
    {
        icon: Printer,
        iconBg: 'bg-amber-500/10 text-amber-500',
        title: 'Facturas PDF',
        body: 'Dos formatos, una sola decisión.',
        items: [
            'Hoja carta para impresión normal y email',
            'Ticket 80mm para impresoras térmicas POS',
            'Plantilla guardada por venta — facturas viejas mantienen formato',
        ],
    },
    {
        icon: Keyboard,
        iconBg: 'bg-pink-500/10 text-pink-500',
        title: 'Atajos del POS',
        body: 'Vende sin tocar el mouse.',
        items: [
            'F2 — enfocar búsqueda de productos',
            'F4 — abrir cobro / enviar a caja',
            'F8 — cancelar carrito',
            'Flechas ↑↓ — navegar resultados',
            'Enter — agregar al carrito',
        ],
    },
];
</script>

<template>
    <Head title="Documentación — Lauda Sales" />

    <div class="flex min-h-screen w-full flex-col items-center bg-[#FAFAF8] px-4 py-4 text-[#1b1b18] dark:bg-[#0a0a0a]">

        <PublicNav />

        <main class="w-full max-w-5xl">

            <!-- HEADER -->
            <div class="rounded-[2.5rem] border border-slate-200 bg-white p-8 shadow-xl sm:p-12 dark:border-slate-800 dark:bg-[#0c0c0c]">
                <div class="text-center max-w-2xl mx-auto">
                    <div class="mx-auto mb-6 flex h-12 w-12 items-center justify-center rounded-2xl bg-red-500 text-white shadow-lg">
                        <BookOpen class="h-6 w-6" />
                    </div>
                    <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-500 mb-3">Documentación</p>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                        Aprende a usar Lauda Sales.
                    </h1>
                    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                        Guías prácticas para sacar el máximo provecho de tu punto de venta.
                    </p>
                </div>
            </div>

            <!-- GRID DE GUÍAS -->
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <div
                    v-for="guia in guias"
                    :key="guia.title"
                    class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:shadow-md dark:border-slate-800 dark:bg-[#0c0c0c]"
                >
                    <div :class="[guia.iconBg, 'mb-4 flex h-10 w-10 items-center justify-center rounded-xl']">
                        <component :is="guia.icon" class="h-5 w-5" />
                    </div>
                    <h2 class="font-black text-slate-900 dark:text-white mb-1">{{ guia.title }}</h2>
                    <p class="text-xs text-slate-500 mb-4">{{ guia.body }}</p>
                    <ul class="space-y-2">
                        <li
                            v-for="item in guia.items"
                            :key="item"
                            class="flex items-start gap-2 text-[13px] text-slate-700 dark:text-slate-300"
                        >
                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-red-500" />
                            {{ item }}
                        </li>
                    </ul>
                </div>
            </div>

            <!-- CTA -->
            <div class="mt-8 rounded-[2.5rem] border border-slate-200 bg-slate-900 p-8 shadow-xl dark:border-slate-800 dark:bg-slate-950 sm:p-12">
                <div class="flex flex-col items-center text-center gap-6 lg:flex-row lg:text-left lg:justify-between">
                    <div class="flex-1">
                        <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-400 mb-3">¿Más ayuda?</p>
                        <h2 class="text-2xl font-black tracking-tight text-white sm:text-3xl mb-2">
                            Habla con humanos.
                        </h2>
                        <p class="text-sm text-slate-400 max-w-md">
                            Estamos trabajando en una guía completa. Mientras tanto, escríbenos y te ayudamos personalmente.
                        </p>
                    </div>
                    <a
                        href="mailto:contacto@laudaapi.com"
                        class="shrink-0 inline-flex items-center gap-2 rounded-2xl bg-white px-6 py-4 text-sm font-black text-slate-900 shadow-lg transition hover:scale-105 hover:bg-red-500 hover:text-white active:scale-95"
                    >
                        <Mail class="h-4 w-4" />
                        contacto@laudaapi.com
                    </a>
                </div>
            </div>
        </main>

        <footer class="mt-8 mb-4 w-full max-w-5xl border-t border-slate-200 pt-6 dark:border-slate-800">
            <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
                <p class="text-[10px] font-black uppercase tracking-[0.4em] text-slate-400 dark:text-slate-600">
                    Lauda Sales · Documentación
                </p>
                <div class="flex items-center gap-5">
                    <Link :href="route('public.privacy')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Privacidad
                    </Link>
                    <Link :href="route('public.terms')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Términos
                    </Link>
                    <Link :href="route('public.status')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Estado
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>