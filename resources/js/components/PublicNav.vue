<script setup lang="ts">
import type { PageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { BarChart3 } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<PageProps>();
const isAuthed = computed(() => page.props.auth.user !== null);
</script>

<template>
    <nav class="w-full max-w-5xl flex items-center justify-between px-2 py-5">
        <Link href="/" class="flex items-center gap-2 group">
            <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-900 text-white transition-all group-hover:bg-red-600 dark:bg-white dark:text-slate-900">
                <BarChart3 class="h-4 w-4" />
            </div>
            <div class="flex flex-col leading-none">
                <span class="text-[14px] font-black tracking-tight text-slate-900 dark:text-white">Lauda Sales</span>
                <span class="text-[8px] font-bold uppercase tracking-[0.2em] text-slate-400">POS · Inventario</span>
            </div>
        </Link>

        <div class="flex items-center gap-2 sm:gap-4">
            <Link
                :href="route('public.status')"
                class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-widest text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-green-500 animate-pulse" />
                Estado
            </Link>
            <Link
                :href="route('public.docs')"
                class="hidden sm:inline text-[11px] font-bold uppercase tracking-widest text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors"
            >
                Docs
            </Link>

            <template v-if="isAuthed">
                <Link
                    :href="route('dashboard')"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white shadow-lg transition-all duration-200 hover:scale-105 hover:bg-red-600 active:scale-95 dark:bg-white dark:text-slate-900"
                >
                    Ir al panel
                </Link>
            </template>
            <template v-else>
                <Link
                    :href="route('login')"
                    class="hidden sm:inline text-[11px] font-bold uppercase tracking-widest text-slate-600 hover:text-slate-900 dark:hover:text-white transition-colors"
                >
                    Iniciar sesión
                </Link>
                <Link
                    :href="route('register')"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white shadow-lg transition-all duration-200 hover:scale-105 hover:bg-red-600 active:scale-95 dark:bg-white dark:text-slate-900"
                >
                    Crear cuenta
                </Link>
            </template>
        </div>
    </nav>
</template>