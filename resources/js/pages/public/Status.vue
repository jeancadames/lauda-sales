<script setup lang="ts">
import PublicNav from '@/components/PublicNav.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    CheckCircle2,
    Clock,
    Database,
    HardDrive,
    Layers,
    Mail,
    RefreshCw,
    XCircle,
    Zap,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Component {
    key: string;
    name: string;
    status: 'operational' | 'degraded' | 'down';
    latency_ms: number | null;
    message: string | null;
}

interface Health {
    overall: 'operational' | 'degraded' | 'down';
    components: Component[];
    checked_at: string;
}

defineProps<{ health: Health }>();

const now = ref(Date.now());
const refreshing = ref(false);
let nowTimer: ReturnType<typeof setInterval>;
let reloadTimer: ReturnType<typeof setInterval>;

onMounted(() => {
    nowTimer = setInterval(() => { now.value = Date.now(); }, 1000);
    reloadTimer = setInterval(() => {
        router.reload({ only: ['health'] });
    }, 30000);
});

onUnmounted(() => {
    clearInterval(nowTimer);
    clearInterval(reloadTimer);
});

function manualRefresh() {
    refreshing.value = true;
    router.reload({
        only: ['health'],
        onFinish: () => { refreshing.value = false; },
    });
}

function statusStyle(status: string) {
    return ({
        operational: {
            label: 'Operacional',
            dot: 'bg-green-500',
            ring: 'bg-green-500',
            text: 'text-green-700 dark:text-green-400',
            bg: 'bg-green-50 dark:bg-green-950/30',
            border: 'border-green-200 dark:border-green-900/50',
            bgGradient: 'bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-950/30 dark:to-emerald-950/20',
        },
        degraded: {
            label: 'Degradado',
            dot: 'bg-amber-500',
            ring: 'bg-amber-500',
            text: 'text-amber-700 dark:text-amber-400',
            bg: 'bg-amber-50 dark:bg-amber-950/30',
            border: 'border-amber-200 dark:border-amber-900/50',
            bgGradient: 'bg-gradient-to-br from-amber-50 to-yellow-50 dark:from-amber-950/30 dark:to-yellow-950/20',
        },
        down: {
            label: 'Caído',
            dot: 'bg-red-500',
            ring: 'bg-red-500',
            text: 'text-red-700 dark:text-red-400',
            bg: 'bg-red-50 dark:bg-red-950/30',
            border: 'border-red-200 dark:border-red-900/50',
            bgGradient: 'bg-gradient-to-br from-red-50 to-orange-50 dark:from-red-950/30 dark:to-orange-950/20',
        },
    } as Record<string, any>)[status] ?? {
        label: 'Desconocido',
        dot: 'bg-slate-400',
        ring: 'bg-slate-400',
        text: 'text-slate-600',
        bg: 'bg-slate-50',
        border: 'border-slate-200',
        bgGradient: 'bg-slate-50',
    };
}

const overallStyle = computed(() => statusStyle((defineProps as any).health?.overall ?? 'operational'));

function bigStatusMessage(overall: string) {
    return ({
        operational: 'Todos los sistemas funcionan correctamente',
        degraded: 'Algunos servicios tienen rendimiento reducido',
        down: 'Hay sistemas no disponibles',
    } as Record<string, string>)[overall] ?? 'Estado desconocido';
}

function componentIcon(key: string) {
    return ({
        database: Database,
        cache: Zap,
        storage: HardDrive,
        queue: Layers,
        scheduler: Clock,
    } as Record<string, any>)[key] ?? Activity;
}

function timeAgo(iso: string): string {
    const seconds = Math.max(0, Math.floor((now.value - new Date(iso).getTime()) / 1000));
    if (seconds < 60) return `hace ${seconds}s`;
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `hace ${minutes}m`;
    const hours = Math.floor(minutes / 60);
    return `hace ${hours}h`;
}
</script>

<template>
    <Head title="Estado del sistema — Lauda Sales" />

    <div class="flex min-h-screen w-full flex-col items-center bg-[#FAFAF8] px-4 py-4 text-[#1b1b18] dark:bg-[#0a0a0a]">

        <PublicNav />

        <main class="w-full max-w-3xl">

            <!-- BANNER GRANDE -->
            <div :class="[
                statusStyle(health.overall).bgGradient,
                statusStyle(health.overall).border,
                'rounded-[2.5rem] border p-8 sm:p-10 shadow-xl',
            ]">
                <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <div class="relative shrink-0">
                            <span :class="[statusStyle(health.overall).ring, 'absolute inline-flex h-full w-full rounded-full opacity-40 animate-ping']" />
                            <span :class="[statusStyle(health.overall).dot, 'relative inline-flex h-5 w-5 rounded-full']" />
                        </div>
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-[0.3em] mb-1" :class="statusStyle(health.overall).text">
                                Estado actual
                            </p>
                            <h1 class="text-xl font-black tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                                {{ bigStatusMessage(health.overall) }}
                            </h1>
                            <p class="mt-1 text-xs font-semibold text-slate-500">
                                Última verificación {{ timeAgo(health.checked_at) }}
                            </p>
                        </div>
                    </div>

                    <button
                        @click="manualRefresh"
                        :disabled="refreshing"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/80 backdrop-blur px-4 py-2 text-xs font-black uppercase tracking-widest text-slate-700 shadow-sm transition hover:bg-white hover:scale-105 active:scale-95 disabled:opacity-50 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
                    >
                        <RefreshCw class="h-3.5 w-3.5" :class="refreshing ? 'animate-spin' : ''" />
                        {{ refreshing ? 'Actualizando' : 'Actualizar' }}
                    </button>
                </div>
            </div>

            <!-- COMPONENTES -->
            <div class="mt-6 rounded-[2.5rem] border border-slate-200 bg-white shadow-sm overflow-hidden dark:border-slate-800 dark:bg-[#0c0c0c]">
                <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-base font-black text-slate-900 dark:text-white">Componentes</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Chequeos en tiempo real del sistema</p>
                </div>

                <div
                    v-for="(c, idx) in health.components"
                    :key="c.key"
                    class="flex flex-wrap items-center justify-between gap-3 px-6 py-4"
                    :class="idx < health.components.length - 1 ? 'border-b border-slate-100 dark:border-slate-800' : ''"
                >
                    <div class="flex items-center gap-3">
                        <div :class="[
                            statusStyle(c.status).bg,
                            statusStyle(c.status).text,
                            'flex h-9 w-9 items-center justify-center rounded-xl shrink-0',
                        ]">
                            <component :is="componentIcon(c.key)" class="h-4 w-4" />
                        </div>
                        <div>
                            <div class="text-sm font-black text-slate-900 dark:text-white">{{ c.name }}</div>
                            <div v-if="c.message" class="text-[11px] text-slate-500 mt-0.5">{{ c.message }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        <span
                            v-if="c.latency_ms !== null"
                            class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                        >
                            {{ c.latency_ms }}ms
                        </span>
                        <span :class="[
                            statusStyle(c.status).bg,
                            statusStyle(c.status).text,
                            statusStyle(c.status).border,
                            'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-black uppercase tracking-widest text-[10px]',
                        ]">
                            <CheckCircle2 v-if="c.status === 'operational'" class="h-3 w-3" />
                            <Clock v-else-if="c.status === 'degraded'" class="h-3 w-3" />
                            <XCircle v-else class="h-3 w-3" />
                            {{ statusStyle(c.status).label }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- LEYENDA -->
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-900/30">
                <div class="flex flex-wrap items-center justify-between gap-3 text-[10px]">
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-1.5">
                            <div class="h-2 w-2 rounded-full bg-green-500" />
                            <span class="font-bold text-slate-500">Operacional</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <div class="h-2 w-2 rounded-full bg-amber-500" />
                            <span class="font-bold text-slate-500">Degradado</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <div class="h-2 w-2 rounded-full bg-red-500" />
                            <span class="font-bold text-slate-500">Caído</span>
                        </div>
                    </div>
                    <p class="font-bold text-slate-400">
                        Auto-refresh cada 30s
                    </p>
                </div>
            </div>

            <!-- CONTACTO -->
            <div class="mt-8 text-center">
                <p class="text-xs text-slate-500">
                    ¿Algo no se ve bien?
                    <a href="mailto:contacto@laudaapi.com" class="font-bold text-red-600 hover:text-red-700 dark:text-red-400">
                        Cuéntanos
                    </a>
                </p>
            </div>
        </main>

        <footer class="mt-12 mb-4 w-full max-w-3xl border-t border-slate-200 pt-6 dark:border-slate-800">
            <div class="flex flex-col items-center gap-2 sm:flex-row sm:justify-between">
                <p class="text-[10px] font-black uppercase tracking-[0.4em] text-slate-400 dark:text-slate-600">
                    Lauda Sales · Estado
                </p>
                <Link :href="route('home')" class="text-xs font-bold text-slate-400 hover:text-black transition-colors dark:text-slate-500 dark:hover:text-white">
                    Volver al inicio →
                </Link>
            </div>
        </footer>
    </div>
</template>