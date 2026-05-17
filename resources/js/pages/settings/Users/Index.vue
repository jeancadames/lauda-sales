<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import SelectField from '@/components/ui/SelectField.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { OptionItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string | null;
    is_active: boolean;
    is_owner: boolean;
    is_me: boolean;
}

const props = defineProps<{
    users: UserRow[];
    roles: OptionItem[];
}>();

const showCreate = ref(false);
const editing = ref<UserRow | null>(null);

const createForm = useForm({
    name: '',
    email: '',
    role: 'seller',
    password: '',
    password_confirmation: '',
});

const editForm = useForm({
    name: '',
    email: '',
    role: 'seller',
    is_active: true,
    password: '',
    password_confirmation: '',
});

function openCreate() {
    createForm.reset();
    showCreate.value = true;
}

function saveCreate() {
    createForm.post(route('settings.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreate.value = false;
            createForm.reset();
        },
    });
}

function openEdit(user: UserRow) {
    editing.value = user;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.role = user.role ?? 'seller';
    editForm.is_active = user.is_active;
    editForm.password = '';
    editForm.password_confirmation = '';
}

function saveEdit() {
    if (!editing.value) return;
    editForm.patch(route('settings.users.update', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

function destroy(user: UserRow) {
    if (user.is_owner) return;
    if (!confirm(`¿Eliminar a ${user.name}?`)) return;
    router.delete(route('settings.users.destroy', user.id), { preserveScroll: true });
}

const editableRoles = (user: UserRow): OptionItem[] => {
    if (user.is_owner) {
        return [{ value: 'owner', label: 'Propietario' }];
    }
    return props.roles;
};
</script>

<template>
    <Head title="Usuarios" />

    <AppLayout>
        <template #header>Usuarios</template>

        <div class="mb-4 flex justify-end">
            <button class="btn-primary" @click="openCreate">+ Nuevo usuario</button>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Nombre</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Rol</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-sm">
                    <tr v-for="u in users" :key="u.id">
                        <td class="px-4 py-3">
                            {{ u.name }}
                            <span v-if="u.is_me" class="ml-1 text-xs text-neutral-400">(tú)</span>
                        </td>
                        <td class="px-4 py-3 text-neutral-600">{{ u.email }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">
                                {{ u.role_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="u.is_active" class="text-green-700">Activo</span>
                            <span v-else class="text-neutral-400">Inactivo</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button class="text-indigo-600 hover:underline" @click="openEdit(u)">Editar</button>
                            <button
                                v-if="!u.is_owner && !u.is_me"
                                class="ml-3 text-red-600 hover:underline"
                                @click="destroy(u)"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal create -->
        <div v-if="showCreate" class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4">
            <div class="card w-full max-w-md">
                <div class="card-body">
                    <h3 class="mb-4 text-lg font-semibold">Nuevo usuario</h3>
                    <form class="space-y-4" @submit.prevent="saveCreate">
                        <InputText v-model="createForm.name" label="Nombre" required :error="createForm.errors.name" />
                        <InputText v-model="createForm.email" type="email" label="Email" required :error="createForm.errors.email" />
                        <SelectField v-model="createForm.role" label="Rol" :options="roles" required :error="createForm.errors.role" />
                        <InputText v-model="createForm.password" type="password" label="Contraseña" required :error="createForm.errors.password" />
                        <InputText v-model="createForm.password_confirmation" type="password" label="Confirmar" required />

                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn-secondary" @click="showCreate = false">Cancelar</button>
                            <button type="submit" class="btn-primary" :disabled="createForm.processing">Crear</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal edit -->
        <div v-if="editing" class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4">
            <div class="card w-full max-w-md">
                <div class="card-body">
                    <h3 class="mb-4 text-lg font-semibold">Editar usuario</h3>
                    <form class="space-y-4" @submit.prevent="saveEdit">
                        <InputText v-model="editForm.name" label="Nombre" required :error="editForm.errors.name" />
                        <InputText v-model="editForm.email" type="email" label="Email" required :error="editForm.errors.email" />
                        <SelectField
                            v-model="editForm.role"
                            label="Rol"
                            :options="editableRoles(editing)"
                            required
                            :disabled="editing.is_owner"
                            :error="editForm.errors.role"
                        />

                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="editForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                            Usuario activo
                        </label>

                        <InputText v-model="editForm.password" type="password" label="Nueva contraseña (opcional)" :error="editForm.errors.password" />
                        <InputText v-model="editForm.password_confirmation" type="password" label="Confirmar nueva" />

                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn-secondary" @click="editing = null">Cancelar</button>
                            <button type="submit" class="btn-primary" :disabled="editForm.processing">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
