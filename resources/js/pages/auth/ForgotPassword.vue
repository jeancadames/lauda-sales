<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{ status?: string }>();

const form = useForm({ email: '' });

function submit() {
    form.post(route('password.email'));
}
</script>

<template>
    <GuestLayout>
        <Head title="Recuperar contraseña" />

        <h2 class="mb-2 text-center text-xl font-semibold">Recuperar contraseña</h2>
        <p class="mb-6 text-center text-sm text-neutral-500">
            Te enviaremos un enlace para restablecerla.
        </p>

        <div v-if="status" class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-700">
            {{ status }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <InputText v-model="form.email" type="email" label="Correo" required :error="form.errors.email" />
            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                Enviar enlace
            </button>
        </form>

        <div class="mt-6 text-center text-sm">
            <Link :href="route('login')" class="text-indigo-600 hover:underline">Volver a iniciar sesión</Link>
        </div>
    </GuestLayout>
</template>
