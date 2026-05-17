<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { PageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface CustomerRow {
    id: number;
    external_code: string | null;
    name: string;
    tax_id: string | null;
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
    customers: Paginated<CustomerRow>;
    filters: { q: string };
}>();

const page = usePage<PageProps>();
const canManage = computed(() => page.props.auth.user?.role === 'owner' || page.props.auth.user?.role === 'admin');

const search = ref(props.filters.q);

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(search, (val) => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('customers.index'), { q: val }, { preserveState: true, replace: true });
    }, 300);
});

const showCreate = ref(false);
const editing = ref<CustomerRow | null>(null);

const createForm = useForm({
    external_code: '',
    name: '',
    tax_id: '',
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
    createForm.post(route('customers.store'), {
        preserveScroll: true,
        onSuccess: () => { showCreate.value = false; createForm.reset(); },
    });
}

function openEdit(c: CustomerRow) {
    editing.value = c;
    editForm.external_code = c.external_code ?? '';
    editForm.name = c.name;
    editForm.tax_id = c.tax_id ?? '';
    editForm.email = c.email ?? '';
    editForm.phone = c.phone ?? '';
    editForm.address = c.address ?? '';
    editForm.city = c.city ?? '';
    editForm.is_active = c.is_active;
}

function saveEdit() {
    if (!editing.value) return;
    editForm.patch(route('customers.update', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => { editing.value = null; },
    });
}

function destroy(c: CustomerRow) {
    if (!confirm(`¿Eliminar el cliente "${c.name}"?`)) return;
    router.delete(route('customers.destroy', c.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Clientes" />

    <AppLayout>
        <template #header>Clientes</template>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <input v-model="search" type="text" placeholder="Buscar..." class="input max-w-sm" />
            <button class="btn-primary" @click="openCreate">+ Nuevo cliente</button>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Código</th>
                        <th class="px-4 py-3 text-left">Nombre</th>
                        <th class="px-4 py-3 text-left">RNC/Cédula</th>
                        <th class="px-4 py-3 text-left">Contacto</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-sm">
                    <tr v-for="c in customers.data" :key="c.id">
                        <td class="px-4 py-3 font-mono text-xs">{{ c.external_code ?? '—' }}</td>
                        <td class="px-4 py-3">{{ c.name }}</td>
                        <td class="px-4 py-3">{{ c.tax_id ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs">
                            <div v-if="c.email">{{ c.email }}</div>
                            <div v-if="c.phone" class="text-neutral-500">{{ c.phone }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="c.is_active" class="text-green-700">Activo</span>
                            <span v-else class="text-neutral-400">Inactivo</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button class="text-indigo-600 hover:underline" @click="openEdit(c)">Editar</button>
                            <button v-if="canManage" class="ml-3 text-red-600 hover:underline" @click="destroy(c)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="customers.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-400">
                            Sin clientes todavía.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="customers.links" />

        <Modal :open="showCreate" title="Nuevo cliente" size="lg" @close="showCreate = false">
            <form class="space-y-4" @submit.prevent="saveCreate">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.external_code" label="Código (opcional)" :error="createForm.errors.external_code" />
                    <InputText v-model="createForm.name" label="Nombre" required :error="createForm.errors.name" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.tax_id" label="RNC / Cédula" :error="createForm.errors.tax_id" />
                    <InputText v-model="createForm.email" type="email" label="Email" :error="createForm.errors.email" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.phone" label="Teléfono" :error="createForm.errors.phone" />
                    <InputText v-model="createForm.city" label="Ciudad" :error="createForm.errors.city" />
                </div>
                <InputText v-model="createForm.address" label="Dirección" :error="createForm.errors.address" />
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="createForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                    Cliente activo
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="showCreate = false">Cancelar</button>
                    <button type="submit" class="btn-primary" :disabled="createForm.processing">Crear</button>
                </div>
            </form>
        </Modal>

        <Modal :open="!!editing" title="Editar cliente" size="lg" @close="editing = null">
            <form v-if="editing" class="space-y-4" @submit.prevent="saveEdit">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.external_code" label="Código (opcional)" :error="editForm.errors.external_code" />
                    <InputText v-model="editForm.name" label="Nombre" required :error="editForm.errors.name" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.tax_id" label="RNC / Cédula" :error="editForm.errors.tax_id" />
                    <InputText v-model="editForm.email" type="email" label="Email" :error="editForm.errors.email" />
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.phone" label="Teléfono" :error="editForm.errors.phone" />
                    <InputText v-model="editForm.city" label="Ciudad" :error="editForm.errors.city" />
                </div>
                <InputText v-model="editForm.address" label="Dirección" :error="editForm.errors.address" />
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="editForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                    Cliente activo
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="editing = null">Cancelar</button>
                    <button type="submit" class="btn-primary" :disabled="editForm.processing">Guardar</button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
