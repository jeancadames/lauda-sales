<script setup lang="ts">
import PublicNav from '@/components/PublicNav.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Boxes,
    Keyboard,
    Mail,
    Printer,
    Receipt,
    ShoppingCart,
    Upload,
    Users,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const isAuthed = computed(() => page.props.auth.user !== null);

// Escenas que ciclan en la tarjeta animada — muestran momentos reales del POS
const escenas = [
    {
        id: 'pos',
        codigo: 'POS',
        entidad: 'CAJA',
        nombre: 'Coca Cola 600ml',
        subtitulo: '3 unidades en carrito',
        cantidad: 'P. unit · 60.00',
        total: '212.40',
        moneda: 'DOP',
        estado: 'En carrito',
        badgeClass: 'bg-amber-50 text-amber-800 border-amber-200',
        accent: 'text-amber-500',
    },
    {
        id: 'counter',
        codigo: 'T-042',
        entidad: 'MOSTRADOR',
        nombre: 'Orden enviada a caja',
        subtitulo: '7 productos · cliente VIP',
        cantidad: 'Aguarda cobro',
        total: '1,845.50',
        moneda: 'DOP',
        estado: 'Pendiente',
        badgeClass: 'bg-blue-50 text-blue-900 border-blue-200',
        accent: 'text-blue-500',
    },
    {
        id: 'paid',
        codigo: 'A001',
        entidad: 'FACTURA',
        nombre: 'Pago confirmado',
        subtitulo: 'Efectivo + Tarjeta · cobrada',
        cantidad: '12 productos',
        total: '4,720.00',
        moneda: 'DOP',
        estado: 'Pagada',
        badgeClass: 'bg-green-50 text-green-900 border-green-200',
        accent: 'text-green-500',
    },
];

const features = [
    'Punto de venta con búsqueda por código o nombre',
    'Mostrador → Caja para supermercados (clerk + cashier)',
    'Inventario, clientes y proveedores en una sola app',
    'Carga masiva desde plantillas CSV con validación',
    'Multi-empresa con un solo registro',
    'Factura PDF en hoja normal o ticket 80mm térmico',
];

const currentIndex = ref(0);
const currentEscena = computed(() => escenas[currentIndex.value]);

let timer: ReturnType<typeof setInterval>;

onMounted(() => {
    timer = setInterval(() => {
        currentIndex.value = (currentIndex.value + 1) % escenas.length;
    }, 3000);

    if (window.location.hash === '#como-funciona') {
        setTimeout(() => {
            document.querySelector('#como-funciona')?.scrollIntoView({ behavior: 'smooth' });
        }, 100);
    }
});

onUnmounted(() => clearInterval(timer));
</script>

<template>
    <Head title="Lauda Sales — Punto de venta multi-empresa" />

    <div class="flex min-h-screen w-full flex-col items-center bg-[#FAFAF8] px-4 py-4 text-[#1b1b18] dark:bg-[#0a0a0a]">

        <PublicNav />

        <!-- MAIN HERO CARD -->
        <main class="flex w-full max-w-5xl flex-col overflow-hidden rounded-[2.5rem] border border-slate-200 bg-white shadow-2xl lg:flex-row dark:border-slate-800 dark:bg-[#0c0c0c]">

            <!-- LEFT — TARJETA ANIMADA -->
            <div class="relative flex h-72 w-full shrink-0 items-center justify-center overflow-hidden bg-gradient-to-br from-[#FFF5F0] via-[#FFE0D1] to-[#FFD1B8] dark:from-[#1a0505] dark:via-[#2d0a0a] dark:to-[#1a0505] lg:h-auto lg:w-96">

                <div class="absolute -top-10 -right-10 h-40 w-40 rounded-full bg-white/40 blur-3xl pointer-events-none" />
                <div class="absolute -bottom-10 -left-10 h-40 w-40 rounded-full bg-orange-400/20 blur-3xl pointer-events-none" />

                <div class="z-10 w-full max-w-72 rounded-3xl border border-white/40 bg-white/65 p-6 shadow-2xl backdrop-blur-xl dark:border-white/10 dark:bg-black/50">

                    <!-- Header: Entidad + Estado -->
                    <div class="mb-5 flex items-center justify-between">
                        <transition
                            enter-active-class="transition-all duration-400"
                            enter-from-class="opacity-0 -translate-x-2"
                            enter-to-class="opacity-100 translate-x-0"
                            mode="out-in"
                        >
                            <span :key="currentEscena.id" class="text-[9px] font-bold uppercase tracking-[0.15em] text-slate-500">
                                {{ currentEscena.entidad }} · {{ currentEscena.codigo }}
                            </span>
                        </transition>
                        <transition
                            enter-active-class="transition-all duration-400"
                            enter-from-class="opacity-0 scale-90"
                            enter-to-class="opacity-100 scale-100"
                            mode="out-in"
                        >
                            <span
                                :key="currentEscena.id"
                                :class="['rounded-full border px-3 py-1 text-[9px] font-black shadow-sm', currentEscena.badgeClass]"
                            >
                                {{ currentEscena.estado }}
                            </span>
                        </transition>
                    </div>

                    <!-- Nombre -->
                    <div class="mb-4 flex flex-col">
                        <span class="mb-1 text-[9px] font-bold uppercase tracking-wide text-slate-400">Operación</span>
                        <transition
                            enter-active-class="transition-all duration-400"
                            enter-from-class="opacity-0"
                            enter-to-class="opacity-100"
                            mode="out-in"
                        >
                            <div :key="currentEscena.id">
                                <span class="block text-lg font-black tracking-tight text-slate-900 dark:text-white">
                                    {{ currentEscena.nombre }}
                                </span>
                                <span class="text-[10px] text-slate-500">{{ currentEscena.subtitulo }}</span>
                            </div>
                        </transition>
                    </div>

                    <div class="my-3 border-t border-dashed border-slate-300 dark:border-slate-700" />

                    <!-- Footer: total + icono -->
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col">
                            <span class="text-[9px] font-bold uppercase tracking-tight text-slate-400">{{ currentEscena.cantidad }}</span>
                            <transition
                                enter-active-class="transition-all duration-400"
                                enter-from-class="opacity-0"
                                enter-to-class="opacity-100"
                                mode="out-in"
                            >
                                <div :key="currentEscena.id" class="flex items-baseline gap-1">
                                    <span class="font-mono text-2xl font-black" :class="currentEscena.accent">
                                        {{ currentEscena.total }}
                                    </span>
                                    <span class="text-[9px] font-bold text-slate-400">{{ currentEscena.moneda }}</span>
                                </div>
                            </transition>
                        </div>

                        <div class="relative h-8 w-8 flex items-center justify-center">
                            <transition
                                enter-active-class="transition-all duration-300"
                                enter-from-class="opacity-0 scale-0 rotate-[-20deg]"
                                enter-to-class="opacity-100 scale-100 rotate-0"
                                mode="out-in"
                            >
                                <svg
                                    v-if="currentIndex === 2"
                                    key="check"
                                    class="h-7 w-7 text-green-500"
                                    fill="currentColor"
                                    viewBox="0 0 20 20"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                                <Receipt
                                    v-else
                                    :key="currentIndex"
                                    class="h-6 w-6 text-slate-300 animate-pulse"
                                />
                            </transition>
                        </div>
                    </div>

                    <!-- Indicadores -->
                    <div class="mt-5 flex items-center justify-center gap-1.5">
                        <div
                            v-for="(_, i) in escenas"
                            :key="i"
                            :class="[
                                'rounded-full transition-all duration-400',
                                i === currentIndex ? 'w-4 h-1.5 bg-red-500' : 'w-1.5 h-1.5 bg-slate-300 dark:bg-slate-600',
                            ]"
                        />
                    </div>
                </div>
            </div>

            <!-- RIGHT — COPY -->
            <div class="flex flex-1 flex-col justify-center p-8 sm:p-10 lg:p-14">

                <div class="mb-5 inline-flex w-fit items-center gap-2 rounded-full border border-red-200 bg-red-50 px-3 py-1 dark:border-red-900/50 dark:bg-red-950/30">
                    <span class="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse" />
                    <span class="text-[9.5px] font-black uppercase tracking-widest text-red-700 dark:text-red-400">
                        POS · Inventario · Facturación · RD
                    </span>
                </div>

                <h1 class="mb-3 text-4xl font-black tracking-tight text-slate-900 leading-none sm:text-5xl dark:text-white">
                    Punto de venta<br>
                    multi-empresa
                    <span class="text-red-600">.</span>
                </h1>

                <p class="mb-8 max-w-sm text-sm font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                    Tu inventario, clientes, ventas y facturación en una sola app. Modo directo o mostrador→caja, lo que tu negocio necesite.
                </p>

                <ul class="mb-10 flex flex-col gap-3">
                    <li
                        v-for="item in features"
                        :key="item"
                        class="flex items-center gap-3 text-[13px] font-bold text-slate-700 dark:text-slate-200"
                    >
                        <div class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                            <svg
                                class="h-3 w-3 text-green-600 dark:text-green-400"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="4"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        {{ item }}
                    </li>
                </ul>

                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <Link
                            v-if="!isAuthed"
                            :href="route('register')"
                            class="rounded-2xl bg-slate-900 px-8 py-4 text-base font-black text-white shadow-xl transition-all duration-200 hover:scale-[1.03] hover:bg-red-600 active:scale-95"
                        >
                            Crear cuenta gratis
                        </Link>
                        <Link
                            v-else
                            :href="route('dashboard')"
                            class="rounded-2xl bg-slate-900 px-8 py-4 text-base font-black text-white shadow-xl transition-all duration-200 hover:scale-[1.03] hover:bg-red-600 active:scale-95"
                        >
                            Ir al panel
                        </Link>
                        <Link
                            href="/#como-funciona"
                            class="rounded-2xl border-2 border-slate-200 bg-white px-8 py-4 text-base font-black text-slate-700 transition-all duration-200 hover:scale-[1.03] hover:border-slate-900 hover:text-black dark:border-slate-800 dark:bg-transparent dark:text-slate-300 dark:hover:border-white dark:hover:text-white"
                        >
                            Cómo funciona
                        </Link>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <span class="text-[10px] font-semibold text-slate-400">
                            Sin tarjeta · Sin compromisos
                        </span>
                        <div class="h-4 w-px bg-slate-200 dark:bg-slate-800" />
                        <div class="flex items-center gap-4">
                            <div class="flex flex-col">
                                <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400 leading-none">2</span>
                                <span class="text-sm font-black uppercase tracking-tight text-slate-900 dark:text-white">Modos</span>
                            </div>
                            <div class="h-7 w-px bg-slate-100 dark:bg-slate-800" />
                            <div class="flex flex-col">
                                <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400 leading-none">5</span>
                                <span class="text-sm font-black uppercase tracking-tight text-slate-900 dark:text-white">Roles</span>
                            </div>
                            <div class="h-7 w-px bg-slate-100 dark:bg-slate-800" />
                            <div class="flex flex-col">
                                <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400 leading-none">∞</span>
                                <span class="text-sm font-black uppercase tracking-tight text-slate-900 dark:text-white">Empresas</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- SECCIÓN: Cómo funciona -->
        <section id="como-funciona" class="mt-8 w-full max-w-5xl scroll-mt-20">
            <div class="rounded-[2.5rem] border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-800 dark:bg-[#0c0c0c] sm:p-12">
                <div class="mb-10 text-center">
                    <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-500 mb-3">En 3 pasos</p>
                    <h2 class="text-3xl font-black tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                        Así de simple.
                    </h2>
                    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400 max-w-lg mx-auto">
                        De registrar tu empresa a estar vendiendo, en minutos. Sin instalaciones, sin contratos.
                    </p>
                </div>

                <div class="grid gap-6 sm:grid-cols-3">
                    <div class="relative rounded-2xl border border-slate-100 bg-slate-50/50 p-6 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-red-500 text-white shadow-lg">
                            <span class="text-xl font-black">1</span>
                        </div>
                        <h3 class="mb-2 font-black text-slate-900 dark:text-white">Registra tu empresa</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Datos básicos, modo de facturación (directo o mostrador→caja) y plantilla de factura.
                        </p>
                    </div>

                    <div class="relative rounded-2xl border border-slate-100 bg-slate-50/50 p-6 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-lg dark:bg-white dark:text-black">
                            <span class="text-xl font-black">2</span>
                        </div>
                        <h3 class="mb-2 font-black text-slate-900 dark:text-white">Carga tu inventario</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Descarga las plantillas CSV, llénalas con tus productos, clientes y proveedores. Validación al subir.
                        </p>
                    </div>

                    <div class="relative rounded-2xl border border-slate-100 bg-slate-50/50 p-6 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-lg dark:bg-white dark:text-black">
                            <span class="text-xl font-black">3</span>
                        </div>
                        <h3 class="mb-2 font-black text-slate-900 dark:text-white">Empieza a vender</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Abre el POS, busca con código o nombre, cobra y emite la factura. Listo en segundos.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECCIÓN: Features destacadas -->
        <section class="mt-6 w-full max-w-5xl">
            <div class="rounded-[2.5rem] border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-800 dark:bg-[#0c0c0c] sm:p-12">
                <div class="mb-8 text-center">
                    <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-500 mb-3">Plataforma completa</p>
                    <h2 class="text-3xl font-black tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                        Todo lo que necesitas para vender.
                    </h2>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-red-500/10 text-red-500">
                            <Receipt class="h-5 w-5" />
                        </div>
                        <h3 class="mb-1 font-black text-slate-900 dark:text-white">POS directo</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Búsqueda con teclado, atajos F2/F4, carrito reactivo, vuelto automático en efectivo.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-blue-500/10 text-blue-500">
                            <ShoppingCart class="h-5 w-5" />
                        </div>
                        <h3 class="mb-1 font-black text-slate-900 dark:text-white">Mostrador → Caja</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Facturador arma la orden, cajero cobra. Permisos separados, ideal para supermercados.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-500">
                            <Boxes class="h-5 w-5" />
                        </div>
                        <h3 class="mb-1 font-black text-slate-900 dark:text-white">Inventario integrado</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Stock se descuenta al cobrar. Costos, precios, código interno único y código del usuario.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500/10 text-amber-500">
                            <Upload class="h-5 w-5" />
                        </div>
                        <h3 class="mb-1 font-black text-slate-900 dark:text-white">Carga masiva CSV</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Plantillas listas con ejemplos, validación fila a fila, reporte claro de errores.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-purple-500/10 text-purple-500">
                            <Users class="h-5 w-5" />
                        </div>
                        <h3 class="mb-1 font-black text-slate-900 dark:text-white">Roles claros</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Owner, admin, vendedor, facturador y cajero. Cada uno solo ve lo que necesita.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/20">
                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-pink-500/10 text-pink-500">
                            <Printer class="h-5 w-5" />
                        </div>
                        <h3 class="mb-1 font-black text-slate-900 dark:text-white">Factura PDF</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Hoja carta para email o ticket 80mm para térmica POS. La eliges al registrar tu empresa.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECCIÓN: Ecosistema Lauda -->
        <section class="mt-6 w-full max-w-5xl">
            <div class="rounded-[2.5rem] border border-slate-200 bg-slate-900 p-8 shadow-xl dark:border-slate-800 dark:bg-slate-950 sm:p-12">
                <div class="flex flex-col items-center text-center gap-6 lg:flex-row lg:text-left lg:justify-between">
                    <div class="flex-1">
                        <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-400 mb-3">Ecosistema Lauda</p>
                        <h2 class="text-2xl font-black tracking-tight text-white sm:text-3xl mb-2">
                            Parte de toda la plataforma Lauda.
                        </h2>
                        <p class="text-sm text-slate-400 max-w-lg mb-4">
                            ECF, Cumplimiento, Ventas, Nómina y más. Una sola sesión, varios módulos, datos coherentes.
                        </p>
                        <div class="flex flex-wrap items-center gap-2 mt-4">
                            <a
                                href="https://ecf.laudaapi.com"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-white/20 transition-colors"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-red-400" />
                                ecf.laudaapi.com
                            </a>
                            <Link
                                :href="route('public.status')"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-white/20 transition-colors"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-green-400 animate-pulse" />
                                status.laudasales
                            </Link>
                        </div>
                    </div>
                    <Link
                        :href="route('public.docs')"
                        class="shrink-0 rounded-2xl bg-white px-8 py-4 text-base font-black text-slate-900 shadow-lg transition-all duration-200 hover:scale-105 hover:bg-red-500 hover:text-white active:scale-95"
                    >
                        Ver documentación →
                    </Link>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="mt-8 mb-4 w-full max-w-5xl">
            <div class="flex flex-col gap-5 border-t border-slate-200 pt-6 dark:border-slate-800">
                <div class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between sm:text-left">
                    <p class="text-[10px] font-black uppercase tracking-[0.4em] text-slate-400 dark:text-slate-600">
                        Punto de venta sin complicaciones
                    </p>
                    <div class="flex items-center gap-5">
                        <Link
                            :href="route('public.privacy')"
                            class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white"
                        >
                            Privacidad
                        </Link>
                        <Link
                            :href="route('public.terms')"
                            class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white"
                        >
                            Términos
                        </Link>
                        <Link
                            :href="route('public.docs')"
                            class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white"
                        >
                            Documentación
                        </Link>
                        <Link
                            :href="route('public.status')"
                            class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white"
                        >
                            Estado
                        </Link>
                    </div>
                </div>
                <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
                    <a
                        href="mailto:contacto@laudaapi.com"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                    >
                        <Mail class="h-3.5 w-3.5" />
                        contacto@laudaapi.com
                    </a>
                    <p class="text-[10px] font-bold text-slate-400">
                        © {{ new Date().getFullYear() }} Lauda API · Hecho con ❤️ en RD
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>