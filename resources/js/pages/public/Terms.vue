<script setup lang="ts">
import PublicNav from '@/components/PublicNav.vue';
import { Head, Link } from '@inertiajs/vue3';
import { FileText, Mail } from 'lucide-vue-next';

const updated = new Date().toLocaleDateString('es-DO', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
});

const sections = [
    {
        n: '01',
        title: 'Aceptación',
        body: 'Al registrarte en Lauda Sales aceptas estos términos. Si no estás de acuerdo, no uses el servicio.',
    },
    {
        n: '02',
        title: 'Uso del servicio',
        body: 'Te comprometes a usar Lauda Sales únicamente para fines legales y conforme a las leyes de tu jurisdicción.',
        list: [
            'No intentar acceder a datos de otras empresas',
            'No hacer scraping ni ingeniería inversa',
            'No subir contenido ilegal o que viole derechos de terceros',
            'No usar la plataforma para actividades fraudulentas',
        ],
    },
    {
        n: '03',
        title: 'Tu cuenta',
        body: 'Eres responsable de la seguridad de tu contraseña y de las acciones que se hagan desde tu cuenta. Notifícanos si sospechas de un acceso no autorizado.',
    },
    {
        n: '04',
        title: 'Disponibilidad',
        body: 'Hacemos lo razonable para mantener el servicio disponible, pero no garantizamos disponibilidad ininterrumpida. Consulta el estado en cualquier momento en nuestra página de estado.',
    },
    {
        n: '05',
        title: 'Limitación de responsabilidad',
        body: 'Lauda Sales se proporciona "tal cual". No nos responsabilizamos por pérdidas indirectas derivadas del uso del servicio. Recomendamos siempre tener respaldos propios de información crítica.',
    },
    {
        n: '06',
        title: 'Cancelación',
        body: 'Puedes cancelar tu cuenta en cualquier momento. Tus datos se conservan 30 días antes de eliminarse permanentemente, por si decides reactivar.',
    },
    {
        n: '07',
        title: 'Cambios',
        body: 'Podemos actualizar estos términos. Te notificaremos los cambios importantes por correo con al menos 15 días de anticipación.',
    },
];
</script>

<template>
    <Head title="Términos — Lauda Sales" />

    <div class="flex min-h-screen w-full flex-col items-center bg-[#FAFAF8] px-4 py-4 text-[#1b1b18] dark:bg-[#0a0a0a]">

        <PublicNav />

        <main class="w-full max-w-3xl">

            <div class="rounded-[2.5rem] border border-slate-200 bg-white p-8 shadow-xl sm:p-12 dark:border-slate-800 dark:bg-[#0c0c0c]">
                <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-lg dark:bg-white dark:text-slate-900">
                    <FileText class="h-6 w-6" />
                </div>
                <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-500 mb-3">Legal</p>
                <h1 class="text-3xl font-black tracking-tight text-slate-900 dark:text-white sm:text-4xl">
                    Términos de servicio.
                </h1>
                <p class="mt-3 text-sm font-bold text-slate-500">
                    Última actualización: {{ updated }}
                </p>
            </div>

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
                            <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ s.body }}</p>
                            <ul v-if="s.list" class="mt-3 space-y-1.5">
                                <li v-for="item in s.list" :key="item" class="flex items-start gap-2 text-sm text-slate-600 dark:text-slate-400">
                                    <span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-red-500" />
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 rounded-[2.5rem] border border-slate-200 bg-slate-900 p-8 text-center shadow-xl dark:border-slate-800 dark:bg-slate-950">
                <p class="text-[10px] font-black uppercase tracking-[0.3em] text-red-400 mb-3">¿Necesitas aclaración?</p>
                <h2 class="text-xl font-black tracking-tight text-white sm:text-2xl mb-4">
                    Habla con nuestro equipo.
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
                    <Link :href="route('public.privacy')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Privacidad
                    </Link>
                    <Link :href="route('home')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                        Inicio
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>