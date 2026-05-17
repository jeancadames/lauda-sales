<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { PageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface ProductRow {
    id: number;
    internal_code: string;
    external_code: string;
    name: string;
    description: string | null;
    stock: number;
    last_cost: number;
    price: number;
    is_active: boolean;
}

interface Paginated<T> {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
    from: number;
    to: number;
    total: number;
}

const props = defineProps<{
    products: Paginated<ProductRow>;
    filters: { q: string };
}>();

const page = usePage<PageProps>();
const canManage = computed(() => page.props.auth.user?.role === 'owner' || page.props.auth.user?.role === 'admin');

const search = ref(props.filters.q);

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(search, (val) => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('products.index'), { q: val }, { preserveState: true, replace: true });
    }, 300);
});

const showCreate = ref(false);
const editing = ref<ProductRow | null>(null);

const createForm = useForm({
    external_code: '',
    name: '',
    description: '',
    stock: 0,
    last_cost: 0,
    price: 0,
    is_active: true,
});

const editForm = useForm({
    external_code: '',
    name: '',
    description: '',
    stock: 0,
    last_cost: 0,
    price: 0,
    is_active: true,
});

function openCreate() {
    createForm.reset();
    showCreate.value = true;
}

function saveCreate() {
    createForm.post(route('products.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreate.value = false;
            createForm.reset();
        },
    });
}

function openEdit(p: ProductRow) {
    editing.value = p;
    editForm.external_code = p.external_code;
    editForm.name = p.name;
    editForm.description = p.description ?? '';
    editForm.stock = p.stock;
    editForm.last_cost = p.last_cost;
    editForm.price = p.price;
    editForm.is_active = p.is_active;
}

function saveEdit() {
    if (!editing.value) return;
    editForm.patch(route('products.update', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => { editing.value = null; },
    });
}

function destroy(p: ProductRow) {
    if (!confirm(`¿Eliminar el producto "${p.name}"?`)) return;
    router.delete(route('products.destroy', p.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Productos" />

    <AppLayout>
        <template #header>Productos</template>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar por nombre o código..."
                class="input max-w-sm"
            />
            <button v-if="canManage" class="btn-primary" @click="openCreate">+ Nuevo producto</button>
        </div>

        <div class="card overflow-hidden">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Código</th>
                        <th class="px-4 py-3 text-left">Nombre</th>
                        <th class="px-4 py-3 text-right">Stock</th>
                        <th class="px-4 py-3 text-right">Costo</th>
                        <th class="px-4 py-3 text-right">Precio</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-sm">
                    <tr v-for="p in products.data" :key="p.id">
                        <td class="px-4 py-3 font-mono text-xs">{{ p.external_code }}</td>
                        <td class="px-4 py-3">
                            {{ p.name }}
                            <div v-if="p.description" class="text-xs text-neutral-500">{{ p.description }}</div>
                        </td>
                        <td class="px-4 py-3 text-right">{{ p.stock }}</td>
                        <td class="px-4 py-3 text-right">{{ p.last_cost.toFixed(2) }}</td>
                        <td class="px-4 py-3 text-right">{{ p.price.toFixed(2) }}</td>
                        <td class="px-4 py-3">
                            <span v-if="p.is_active" class="text-green-700">Activo</span>
                            <span v-else class="text-neutral-400">Inactivo</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button v-if="canManage" class="text-indigo-600 hover:underline" @click="openEdit(p)">Editar</button>
                            <button v-if="canManage" class="ml-3 text-red-600 hover:underline" @click="destroy(p)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="products.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-neutral-400">
                            No hay productos. Crea uno o impórtalos desde el menú.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="products.links" />

        <Modal :open="showCreate" title="Nuevo producto" size="lg" @close="showCreate = false">
            <form class="space-y-4" @submit.prevent="saveCreate">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="createForm.external_code" label="Código (SKU)" required :error="createForm.errors.external_code" />
                    <InputText v-model="createForm.name" label="Nombre" required :error="createForm.errors.name" />
                </div>
                <InputText v-model="createForm.description" label="Descripción" :error="createForm.errors.description" />
                <div class="grid grid-cols-3 gap-3">
                    <InputText v-model.number="createForm.stock" type="number" label="Existencia" required :error="createForm.errors.stock" />
                    <InputText v-model.number="createForm.last_cost" type="number" label="Último costo" required :error="createForm.errors.last_cost" />
                    <InputText v-model.number="createForm.price" type="number" label="Precio" required :error="createForm.errors.price" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="createForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                    Producto activo
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="showCreate = false">Cancelar</button>
                    <button type="submit" class="btn-primary" :disabled="createForm.processing">Crear</button>
                </div>
            </form>
        </Modal>

        <Modal :open="!!editing" title="Editar producto" size="lg" @close="editing = null">
            <form v-if="editing" class="space-y-4" @submit.prevent="saveEdit">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <InputText v-model="editForm.external_code" label="Código (SKU)" required :error="editForm.errors.external_code" />
                    <InputText v-model="editForm.name" label="Nombre" required :error="editForm.errors.name" />
                </div>
                <InputText v-model="editForm.description" label="Descripción" :error="editForm.errors.description" />
                <div class="grid grid-cols-3 gap-3">
                    <InputText v-model.number="editForm.stock" type="number" label="Existencia" required :error="editForm.errors.stock" />
                    <InputText v-model.number="editForm.last_cost" type="number" label="Último costo" required :error="editForm.errors.last_cost" />
                    <InputText v-model.number="editForm.price" type="number" label="Precio" required :error="editForm.errors.price" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="editForm.is_active" type="checkbox" class="rounded border-neutral-300" />
                    Producto activo
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="editing = null">Cancelar</button>
                    <button type="submit" class="btn-primary" :disabled="editForm.processing">Guardar</button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
