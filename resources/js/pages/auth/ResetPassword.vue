<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{ email: string; token: string }>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(route('password.store'));
}
</script>

<template>
    <GuestLayout>
        <Head title="Restablecer contraseña" />

        <h2 class="mb-6 text-center text-xl font-semibold">Nueva contraseña</h2>

        <form class="space-y-4" @submit.prevent="submit">
            <InputText v-model="form.email" type="email" label="Correo" required :error="form.errors.email" />
            <InputText v-model="form.password" type="password" label="Nueva contraseña" required :error="form.errors.password" />
            <InputText v-model="form.password_confirmation" type="password" label="Confirmar" required />

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                Restablecer
            </button>
        </form>
    </GuestLayout>
</template>
