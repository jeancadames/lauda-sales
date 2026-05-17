<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    user: { id: number; name: string; email: string };
}>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
});

const deleteForm = useForm({
    password: '',
});

function save() {
    form.patch(route('settings.profile.update'), { preserveScroll: true });
}

function destroyAccount() {
    if (!confirm('¿Eliminar tu cuenta? Esta acción es irreversible.')) return;
    deleteForm.delete(route('settings.profile.destroy'), { preserveScroll: true });
}
</script>

<template>
    <Head title="Mi Perfil" />

    <AppLayout>
        <template #header>Mi Perfil</template>

        <div class="card card-body max-w-2xl">
            <h2 class="mb-4 text-lg font-semibold">Datos personales</h2>
            <form class="space-y-4" @submit.prevent="save">
                <InputText v-model="form.name" label="Nombre" required :error="form.errors.name" />
                <InputText v-model="form.email" type="email" label="Correo" required :error="form.errors.email" />

                <button type="submit" class="btn-primary" :disabled="form.processing">Guardar cambios</button>
            </form>
        </div>

        <div class="card card-body mt-6 max-w-2xl border-red-200">
            <h2 class="mb-2 text-lg font-semibold text-red-700">Zona peligrosa</h2>
            <p class="mb-4 text-sm text-neutral-600">
                Eliminar tu cuenta es irreversible. El propietario de una empresa no puede eliminarse.
            </p>
            <form class="space-y-4" @submit.prevent="destroyAccount">
                <InputText v-model="deleteForm.password" type="password" label="Tu contraseña" required :error="deleteForm.errors.password" />
                <button type="submit" class="btn-danger" :disabled="deleteForm.processing">Eliminar mi cuenta</button>
            </form>
        </div>
    </AppLayout>
</template>
