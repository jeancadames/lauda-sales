<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, KeyRound } from 'lucide-vue-next';

defineProps<{ canResetPassword?: boolean }>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Iniciar sesión" />

        <!-- Header -->
        <div class="mb-6">
            <div class="inline-flex items-center gap-2 rounded-full border border-red-200 bg-red-50 px-3 py-1 mb-4 dark:border-red-900/50 dark:bg-red-950/30">
                <span class="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse" />
                <span class="text-[9px] font-black uppercase tracking-widest text-red-700 dark:text-red-400">
                    Sesión segura
                </span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                Bienvenido de nuevo.
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Inicia sesión para entrar a tu punto de venta.
            </p>
        </div>

        <!-- Form -->
        <form class="space-y-4" @submit.prevent="submit">
            <InputText
                id="email"
                v-model="form.email"
                label="Correo"
                type="email"
                autocomplete="username"
                placeholder="tu@empresa.com"
                required
                :error="form.errors.email"
            />

            <InputText
                id="password"
                v-model="form.password"
                label="Contraseña"
                type="password"
                autocomplete="current-password"
                placeholder="••••••••"
                required
                :error="form.errors.password"
            />

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-900"
                    />
                    Recordarme
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-xs font-bold text-red-600 hover:text-red-700 transition-colors dark:text-red-400"
                >
                    ¿Olvidaste tu contraseña?
                </Link>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-bold text-white shadow-sm transition-colors hover:bg-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-red-500 dark:hover:text-white"
            >
                <KeyRound class="h-4 w-4" />
                {{ form.processing ? 'Entrando...' : 'Entrar' }}
            </button>
        </form>

        <!-- Divider -->
        <div class="my-6 flex items-center gap-3">
            <div class="h-px flex-1 bg-slate-200 dark:bg-slate-800" />
            <span class="text-[9px] font-black uppercase tracking-widest text-slate-400">o</span>
            <div class="h-px flex-1 bg-slate-200 dark:bg-slate-800" />
        </div>

        <!-- Register CTA -->
        <Link
            :href="route('register')"
            class="group flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-red-200 hover:bg-red-50/50 dark:border-slate-800 dark:bg-slate-900/40 dark:hover:border-red-900/60 dark:hover:bg-red-950/20"
        >
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                    ¿Sin cuenta?
                </p>
                <p class="text-sm font-bold text-slate-900 dark:text-white">
                    Crea tu empresa gratis
                </p>
            </div>

            <ArrowRight class="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-red-600 dark:group-hover:text-red-400" />
        </Link>
    </GuestLayout>
</template>