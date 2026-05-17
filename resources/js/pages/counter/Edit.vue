<script setup lang="ts">
import { useCurrency } from '@/composables/useCurrency';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

interface SaleItem {
    product_id: number;
    code: string;
    name: string;
    quantity: number;
    unit_price: number;
    discount: number;
    stock: number;
}

interface SaleEdit {
    id: number;
    invoice_number: string;
    customer_id: number | null;
    customer_name: string;
    customer_tax_id: string | null;
    customer: { id: number; name: string; tax_id: string | null; phone: string | null } | null;
    notes: string | null;
    items: SaleItem[];
}

interface ProductResult {
    id: number;
    external_code: string;
    name: string;
    stock: number;
    price: number;
}

interface CustomerResult {
    id: number;
    name: string;
    tax_id: string | null;
    phone: string | null;
}

const props = defineProps<{
    sale: SaleEdit;
    tenant_info: { currency: string; tax_rate: number };
}>();

const { currency, taxRate, format } = useCurrency();

// Inicializar carrito con los items existentes
const cart = ref<SaleItem[]>(
    props.sale.items.map(i => ({ ...i })),
);

const customer = ref<CustomerResult | null>(props.sale.customer);
const customerName = ref(props.sale.customer_name);
const customerTaxId = ref(props.sale.customer_tax_id ?? '');
const notes = ref(props.sale.notes ?? '');

// === Producto search ===
const productQuery = ref('');
const productResults = ref<ProductResult[]>([]);
const productInput = ref<HTMLInputElement | null>(null);
const productHighlight = ref(0);

let pTimer: ReturnType<typeof setTimeout> | null = null;
watch(productQuery, (val) => {
    if (pTimer) clearTimeout(pTimer);
    pTimer = setTimeout(() => doProductSearch(val), 200);
});

async function doProductSearch(q: string) {
    const res = await axios.get(route('counter.search.products'), { params: { q, limit: 10 } });
    productResults.value = res.data.products;
    productHighlight.value = 0;
}

function handleProductKey(e: KeyboardEvent) {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        productHighlight.value = Math.min(productHighlight.value + 1, productResults.value.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        productHighlight.value = Math.max(productHighlight.value - 1, 0);
    } else if (e.key === 'Enter' && productResults.value.length > 0) {
        e.preventDefault();
        addProduct(productResults.value[productHighlight.value]);
    } else if (e.key === 'Escape') {
        productQuery.value = '';
        productResults.value = [];
    }
}

function addProduct(p: ProductResult) {
    const existing = cart.value.find(l => l.product_id === p.id);
    if (existing) {
        existing.quantity += 1;
    } else {
        cart.value.push({
            product_id: p.id,
            code: p.external_code,
            name: p.name,
            quantity: 1,
            unit_price: p.price,
            discount: 0,
            stock: p.stock,
        });
    }
    productQuery.value = '';
    productResults.value = [];
    nextTick(() => productInput.value?.focus());
}

function removeLine(idx: number) {
    cart.value.splice(idx, 1);
}

// === Customer search ===
const customerQuery = ref('');
const customerResults = ref<CustomerResult[]>([]);

let cTimer: ReturnType<typeof setTimeout> | null = null;
watch(customerQuery, (val) => {
    if (cTimer) clearTimeout(cTimer);
    cTimer = setTimeout(() => doCustomerSearch(val), 250);
});

async function doCustomerSearch(q: string) {
    if (q.trim() === '') { customerResults.value = []; return; }
    const res = await axios.get(route('counter.search.customers'), { params: { q, limit: 8 } });
    customerResults.value = res.data.customers;
}

function pickCustomer(c: CustomerResult) {
    customer.value = c;
    customerName.value = c.name;
    customerTaxId.value = c.tax_id ?? '';
    customerQuery.value = '';
    customerResults.value = [];
}

function clearCustomer() {
    customer.value = null;
    customerName.value = '';
    customerTaxId.value = '';
}

// === Totales ===
const subtotal = computed(() =>
    cart.value.reduce((acc, l) => acc + Math.max(0, l.quantity * l.unit_price - l.discount), 0),
);
const taxTotal = computed(() => +(subtotal.value * (taxRate.value / 100)).toFixed(2));
const total = computed(() => +(subtotal.value + taxTotal.value).toFixed(2));

// === Submit ===
const form = useForm({
    customer_id: null as number | null,
    customer_name: '',
    customer_tax_id: '',
    lines: [] as Array<{ product_id: number; quantity: number; discount: number }>,
    notes: '',
});

const processing = ref(false);

function save() {
    if (cart.value.length === 0) return;
    processing.value = true;

    form.customer_id = customer.value?.id ?? null;
    form.customer_name = customerName.value || 'Consumidor Final';
    form.customer_tax_id = customerTaxId.value;
    form.lines = cart.value.map(l => ({
        product_id: l.product_id,
        quantity: l.quantity,
        discount: l.discount,
    }));
    form.notes = notes.value;

    form.patch(route('counter.update', props.sale.id), {
        onFinish: () => { processing.value = false; },
    });
}

function handleGlobalKey(e: KeyboardEvent) {
    if (e.key === 'F2') {
        e.preventDefault();
        productInput.value?.focus();
    } else if (e.key === 'F4') {
        e.preventDefault();
        save();
    }
}

onMounted(() => window.addEventListener('keydown', handleGlobalKey));
onUnmounted(() => window.removeEventListener('keydown', handleGlobalKey));
</script>

<template>
    <Head :title="`Editar orden ${sale.invoice_number}`" />

    <AppLayout>
        <template #header>Editar orden {{ sale.invoice_number }}</template>

        <div class="mb-4">
            <Link :href="route('counter.orders')" class="text-sm text-indigo-600 hover:underline">← Volver a mis órdenes</Link>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-4">
                <div class="card card-body relative">
                    <label class="label">Agregar productos</label>
                    <input
                        ref="productInput"
                        v-model="productQuery"
                        type="text"
                        placeholder="Buscar..."
                        class="input"
                        @keydown="handleProductKey"
                    />
                    <div
                        v-if="productResults.length > 0"
                        class="absolute left-0 right-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-md border border-neutral-200 bg-white shadow-lg"
                    >
                        <button
                            v-for="(p, i) in productResults"
                            :key="p.id"
                            type="button"
                            class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm"
                            :class="i === productHighlight ? 'bg-indigo-50' : 'hover:bg-neutral-50'"
                            @click="addProduct(p)"
                            @mouseenter="productHighlight = i"
                        >
                            <div>
                                <div class="font-medium">{{ p.name }}</div>
                                <div class="text-xs text-neutral-500">{{ p.external_code }} · Stock: {{ p.stock }}</div>
                            </div>
                            <div class="font-semibold">{{ format(p.price) }}</div>
                        </button>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <table class="min-w-full divide-y divide-neutral-200">
                        <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                            <tr>
                                <th class="px-3 py-2 text-left">Producto</th>
                                <th class="px-3 py-2 text-right" style="width:90px">Cant.</th>
                                <th class="px-3 py-2 text-right" style="width:100px">P. Unit.</th>
                                <th class="px-3 py-2 text-right" style="width:100px">Desc.</th>
                                <th class="px-3 py-2 text-right" style="width:100px">Total</th>
                                <th class="px-3 py-2" style="width:40px" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 text-sm">
                            <tr v-for="(line, idx) in cart" :key="`${line.product_id}-${idx}`">
                                <td class="px-3 py-2">
                                    <div class="font-medium">{{ line.name }}</div>
                                    <div class="text-xs text-neutral-500">{{ line.code }}</div>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <input v-model.number="line.quantity" type="number" min="0.001" step="0.001" class="input text-right" />
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <input v-model.number="line.unit_price" type="number" min="0" step="0.01" class="input text-right" disabled />
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <input v-model.number="line.discount" type="number" min="0" step="0.01" class="input text-right" />
                                </td>
                                <td class="px-3 py-2 text-right font-semibold">
                                    {{ format(Math.max(0, line.quantity * line.unit_price - line.discount)) }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button class="text-red-600 hover:text-red-800" @click="removeLine(idx)">✕</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card card-body">
                    <div class="flex items-center justify-between">
                        <label class="label mb-0">Cliente</label>
                        <button v-if="customer" class="text-xs text-red-600 hover:underline" @click="clearCustomer">Quitar</button>
                    </div>
                    <div v-if="customer" class="mt-2 rounded-md bg-indigo-50 p-2 text-sm">
                        <div class="font-medium">{{ customer.name }}</div>
                        <div v-if="customer.tax_id" class="text-xs text-neutral-600">{{ customer.tax_id }}</div>
                    </div>
                    <div v-else class="relative mt-2">
                        <input v-model="customerQuery" type="text" placeholder="Buscar cliente..." class="input" />
                        <div
                            v-if="customerResults.length > 0"
                            class="absolute left-0 right-0 top-full z-10 mt-1 max-h-60 overflow-y-auto rounded-md border border-neutral-200 bg-white shadow-lg"
                        >
                            <button
                                v-for="c in customerResults"
                                :key="c.id"
                                type="button"
                                class="block w-full px-3 py-2 text-left text-sm hover:bg-neutral-50"
                                @click="pickCustomer(c)"
                            >
                                <div class="font-medium">{{ c.name }}</div>
                                <div class="text-xs text-neutral-500">{{ c.tax_id ?? '' }}</div>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card card-body">
                    <label class="label">Notas</label>
                    <input v-model="notes" type="text" class="input" />
                </div>

                <div class="card card-body">
                    <div class="space-y-1 text-sm">
                        <div class="flex justify-between">
                            <span class="text-neutral-500">Subtotal</span>
                            <span>{{ format(subtotal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-neutral-500">ITBIS ({{ taxRate }}%)</span>
                            <span>{{ format(taxTotal) }}</span>
                        </div>
                        <div class="mt-2 border-t border-neutral-200 pt-2 flex justify-between text-lg font-bold">
                            <span>Total</span>
                            <span>{{ currency }} {{ format(total) }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex gap-2">
                    <Link :href="route('counter.orders')" class="btn-secondary flex-1">Cancelar</Link>
                    <button class="btn-primary flex-1" :disabled="cart.length === 0 || processing" @click="save">
                        {{ processing ? 'Guardando...' : 'Guardar cambios' }}
                    </button>
                </div>

                <div v-if="(form.errors as Record<string, string>).cart" class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ (form.errors as Record<string, string>).cart }}
                </div>
            </div>
        </div>
    </AppLayout>
</template>
