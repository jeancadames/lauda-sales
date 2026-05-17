<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

interface SupplierRow {
    id: number;
    external_code: string | null;
    name: string;
    tax_id: string | null;
    contact_name: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    city: string | null;
    is_active: boolean;
}

interface Paginated<T> {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    suppliers: Paginated<SupplierRow>;
    filters: { q: string };
}>();

const search = ref(props.filters.q);

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(search, (val) => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('suppliers.index'), { q: val }, { preserveState: true, replace: true });
    }, 300);
});

const showCreate = ref(false);
const editing = ref<SupplierRow | null>(null);

const createForm = useForm({
    external_code: '',
    name: '',
    tax_id: '',
    contact_name: '',
    email: '',
    phone: '',
    address: '',
    city: '',
    is_active: true,
});

const editForm = useForm({
    external_code: '',
    name: '',
    tax_id: '',
    contact_name: '',
    email: '',
    phone: '',
    address: '',
    city: '',
    is_active: true,
});

function openCreate() {
    createForm.reset();
    showCreate.value = true;
}

function saveCreate() {
    createForm.post(route('suppliers.store'), {
        preserveScroll: true,
        onSuccess: () => { showCreate.value = false; createForm.reset(); },
    });
}

function openEdit(s: SupplierRow) {
    editing.value = s;
    editForm.external_code = s.external_code ?? '';
    editForm.name = s.name;
    editForm.tax_id = s.tax_id ?? '';
    editForm.contact_name = s.contact_name ?? '';
    editForm.email = s.email ?? '';
    editForm.phone = s.phone ?? '';
    editForm.address = s.address ?? '';
    editForm.city = s.city ?? '';
    editForm.is_active = s.is_active;
}

function saveEdit() {
    if (!editing.value) return;
    editForm.patch(route('suppliers.update', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => { editing.value = null; },
    });
}

function destroy(s: SupplierRow) {
    if (!confirm(`¿Eliminar el proveedor "${s.name}"?`)) return;
    router.delete(route('suppliers.destroy', s.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Proveedores" />

    <AppLayout>
        <template #header>Proveedores</template>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <input v-model="search" type="text" placeholder="Buscar..." class="input max-w-sm" />
            <button class="btn-primary" @click="openCreate">+ Nuevo proveedor</button>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Código</th>
                        <th class="px-4 py-3 text-left">Nombre</th>
                        <th class="px-4 py-3 text-left">RNC</th>
                        <th class="px-4 py-3 text-left">Contacto</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-sm">
                    <tr v-for="s in suppliers.data" :key="s.id">
                        <td class="px-4 py-3 font-mono text-xs">{{ s.external_code ?? '—' }}</td>
                        <td class="px-4 py-3">{{ s.name }}</td>
                        <td class="px-4 py-3">{{ s.tax_id ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs">
                            <div v-if="s.contact_name">{{ s.contact_name }}</div>
                            <div v-if="s.email" class="text-neutral-500">{{ s.email }}</div>
                            <div v-if="s.phone" class="text-neutral-500">{{ s.phone }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="s.is_active" class="text-green-700">Activo</span>
                            <span v-else class="text-neutral-400">Inactivo</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button class="text-indigo-600 hover:underline" @click="openEdit(s)">Editar</button>
                            <button class="ml-3 text-red-600 hover:underline" @click="destroy(s)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="suppliers.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-400">
                            Sin proveedores todavía.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="suppliers.links" />

        <Modal :open="showCreate" title="Nuevo proveedor" size="lg" @close="showCreate = false">
            <form class="space-y-4" @submit.prevent="saveCreate">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.external_code" label="Código" :error="createForm.errors.external_code" />
                    <InputText v-model="createForm.name" label="Nombre" required :error="createForm.errors.name" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.tax_id" label="RNC" :error="createForm.errors.tax_id" />
                    <InputText v-model="createForm.contact_name" label="Contacto" :error="createForm.errors.contact_name" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.email" type="email" label="Email" :error="createForm.errors.email" />
                    <InputText v-model="createForm.phone" label="Teléfono" :error="createForm.errors.phone" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.address" label="Dirección" :error="createForm.errors.address" />
                    <InputText v-model="createForm.city" label="Ciudad" :error="createForm.errors.city" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="createForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                    Proveedor activo
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="showCreate = false">Cancelar</button>
                    <button type="submit" class="btn-primary" :disabled="createForm.processing">Crear</button>
                </div>
            </form>
        </Modal>

        <Modal :open="!!editing" title="Editar proveedor" size="lg" @close="editing = null">
            <form v-if="editing" class="space-y-4" @submit.prevent="saveEdit">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.external_code" label="Código" :error="editForm.errors.external_code" />
                    <InputText v-model="editForm.name" label="Nombre" required :error="editForm.errors.name" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.tax_id" label="RNC" :error="editForm.errors.tax_id" />
                    <InputText v-model="editForm.contact_name" label="Contacto" :error="editForm.errors.contact_name" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.email" type="email" label="Email" :error="editForm.errors.email" />
                    <InputText v-model="editForm.phone" label="Teléfono" :error="editForm.errors.phone" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.address" label="Dirección" :error="editForm.errors.address" />
                    <InputText v-model="editForm.city" label="Ciudad" :error="editForm.errors.city" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="editForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                    Proveedor activo
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="editing = null">Cancelar</button>
                    <button type="submit" class="btn-primary" :disabled="editForm.processing">Guardar</button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
