<script setup lang="ts">
import PublicNav from '@/components/PublicNav.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Mail, Shield } from 'lucide-vue-next';

const updated = new Date().toLocaleDateString('es-DO', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
});

const sections = [
    {
        n: '01',
        title: 'Qué datos recopilamos',
        body: 'Recopilamos únicamente la información necesaria para operar Lauda Sales: nombre, correo, teléfono, datos de tu empresa (nombre comercial, RNC, dirección) y los datos que tú mismo cargas (inventario, clientes, proveedores, ventas).',
    },
    {
        n: '02',
        title: 'Cómo usamos tus datos',
        body: 'Tus datos se usan exclusivamente para ofrecerte el servicio. No vendemos, alquilamos ni compartimos información con terceros sin tu consentimiento explícito.',
    },
    {
        n: '03',
        title: 'Multi-tenancy',
        body: 'Cada empresa registrada tiene su información aislada lógicamente. Los usuarios de una empresa no pueden ver datos de otra. La separación se aplica a nivel de aplicación y base de datos.',
    },
    {
        n: '04',
        title: 'Seguridad',
        body: 'Aplicamos buenas prácticas: contraseñas hasheadas con bcrypt, conexiones cifradas TLS, separación estricta por tenant, control de roles granular. Ningún sistema es 100% infalible — usa contraseñas únicas y fuertes.',
    },
    {
        n: '05',
        title: 'Tus derechos',
        body: 'Puedes exportar, modificar o eliminar tu información en cualquier momento. Para solicitudes específicas escríbenos a contacto@laudaapi.com — respondemos en menos de 72 horas hábiles.',
    },
    {
        n: '06',
        title: 'Retención',
        body: 'Si cancelas tu cuenta, conservamos los datos durante 30 días antes de eliminación permanente. Durante ese periodo puedes reactivar o exportar todo.',
    },
];
</script>

<template>
    <Head title="Privacidad — Lauda Sales" />

    <div class="flex min-h-screen w-full flex-col items-center bg-[#FAFAF8] px-4 py-4 text-[#1b1b18] dark:bg-[#0a0a0a]">

        <PublicNav />

        <main class="w-full max-w-3xl">

            <!-- HEADER -->
            <div class="rounded-[2.5rem] border border-slate-200 bg-white p-8 shadow-xl sm:p-12 dark:border-slate-800 dark:bg-[#0c0c0c]">
                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl bg-red-500 text-white shadow-lg">
                    <Shield class="h-6 w-6" />
                </div>
                <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-500 mb-3">Política</p>
                <h1 class="text-3xl font-black tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                    Privacidad.
                </h1>
                <p class="mt-3 text-sm font-bold text-slate-500">
                    Última actualización: {{ updated }}
                </p>
            </div>

            <!-- SECTIONS -->
            <div class="mt-6 space-y-3">
                <div
                    v-for="s in sections"
                    :key="s.n"
                    class="rounded-2xl border border-slate-100 bg-white p-6 dark:border-slate-800 dark:bg-[#0c0c0c]"
                >
                    <div class="flex items-start gap-4">
                        <span class="font-mono text-[10px] font-black text-red-500 mt-1 shrink-0">{{ s.n }}</span>
                        <div class="flex-1">
                            <h2 class="font-black text-slate-900 dark:text-white mb-2">{{ s.title }}</h2>
                            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                                {{ s.body }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONTACTO -->
            <div class="mt-6 rounded-[2.5rem] border border-slate-200 bg-slate-900 p-8 text-center shadow-xl dark:border-slate-800 dark:bg-slate-950">
                <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-400 mb-3">¿Dudas?</p>
                <h2 class="text-xl font-black tracking-tight text-white sm:text-2xl mb-4">
                    Escríbenos directo.
                </h2>
                <a
                    href="mailto:contacto@laudaapi.com"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-black text-slate-900 shadow-lg transition hover:scale-105 hover:bg-red-500 hover:text-white active:scale-95"
                >
                    <Mail class="h-4 w-4" />
                    contacto@laudaapi.com
                </a>
            </div>
        </main>

        <footer class="mt-8 mb-4 w-full max-w-3xl border-t border-slate-200 pt-6 dark:border-slate-800">
            <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
                <p class="text-[10px] font-black uppercase tracking-[0.4em] text-slate-400 dark:text-slate-600">
                    Lauda Sales
                </p>
                <div class="flex items-center gap-5">
                    <Link :href="route('public.terms')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Términos
                    </Link>
                    <Link :href="route('home')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Inicio
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>