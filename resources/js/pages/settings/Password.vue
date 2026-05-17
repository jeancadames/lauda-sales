<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function save() {
    form.put(route('settings.password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Cambiar contraseña" />

    <AppLayout>
        <template #header>Cambiar contraseña</template>

        <div class="card card-body max-w-2xl">
            <form class="space-y-4" @submit.prevent="save">
                <InputText v-model="form.current_password" type="password" label="Contraseña actual" required :error="form.errors.current_password" />
                <InputText v-model="form.password" type="password" label="Nueva contraseña" required :error="form.errors.password" />
                <InputText v-model="form.password_confirmation" type="password" label="Confirmar nueva" required />

                <button type="submit" class="btn-primary" :disabled="form.processing">Actualizar</button>
            </form>
        </div>
    </AppLayout>
</template>
