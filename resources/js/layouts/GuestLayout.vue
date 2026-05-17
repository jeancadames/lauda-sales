<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BarChart3 } from 'lucide-vue-next';
</script>

<template>
    <div class="flex min-h-screen w-full flex-col items-center justify-center bg-[#FAFAF8] px-4 py-8 text-[#1b1b18] dark:bg-[#0a0a0a]">

        <!-- Logo -->
        <Link href="/" class="mb-6 flex items-center gap-2 group">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900 text-white shadow-lg transition-all group-hover:bg-red-600 dark:bg-white dark:text-slate-900">
                <BarChart3 class="h-5 w-5" />
            </div>
            <div class="flex flex-col leading-none">
                <span class="text-base font-black tracking-tight text-slate-900 dark:text-white">Lauda Sales</span>
                <span class="text-[9px] font-bold uppercase tracking-[0.2em] text-slate-400">POS · Inventario</span>
            </div>
        </Link>

        <!-- Card principal -->
        <main class="w-full max-w-md">
            <div class="rounded-[2rem] border border-slate-200 bg-white p-8 shadow-2xl sm:p-10 dark:border-slate-800 dark:bg-[#0c0c0c]">
                <slot />
            </div>
        </main>

        <!-- Footer mini -->
        <footer class="mt-6 w-full max-w-md">
            <div class="flex items-center justify-center gap-4 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                <Link href="/" class="hover:text-slate-700 dark:hover:text-slate-200 transition-colors">Inicio</Link>
                <span class="h-3 w-px bg-slate-200 dark:bg-slate-800" />
                <Link :href="route('public.privacy')" class="hover:text-slate-700 dark:hover:text-slate-200 transition-colors">Privacidad</Link>
                <span class="h-3 w-px bg-slate-200 dark:bg-slate-800" />
                <Link :href="route('public.terms')" class="hover:text-slate-700 dark:hover:text-slate-200 transition-colors">Términos</Link>
            </div>
            <p class="mt-3 text-center text-[10px] font-semibold text-slate-400">
                © {{ new Date().getFullYear() }} Lauda API · RD
            </p>
        </footer>
    </div>
</template>