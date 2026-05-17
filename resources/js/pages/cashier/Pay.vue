<script setup lang="ts">
import { useCurrency } from '@/composables/useCurrency';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface SaleItem {
    id: number;
    product_code: string;
    product_name: string;
    quantity: number;
    unit_price: number;
    line_discount: number;
    line_total: number;
}

interface Sale {
    id: number;
    invoice_number: string;
    customer_name: string;
    customer_tax_id: string | null;
    subtotal: number;
    discount_total: number;
    tax_total: number;
    total: number;
    user_name: string | null;
    created_at: string | null;
    notes: string | null;
    items: SaleItem[];
}

const props = defineProps<{
    sale: Sale;
    payment_methods: Array<{ value: string; label: string }>;
}>();

const { currency, format } = useCurrency();

const paidCash = ref(props.sale.total);
const paidCard = ref(0);
const paidTransfer = ref(0);

const totalPaid = computed(() => paidCash.value + paidCard.value + paidTransfer.value);
const remaining = computed(() => Math.max(0, props.sale.total - totalPaid.value));
const change = computed(() => Math.max(0, totalPaid.value - props.sale.total));

function payExact(method: 'cash' | 'card' | 'transfer') {
    paidCash.value = method === 'cash' ? props.sale.total : 0;
    paidCard.value = method === 'card' ? props.sale.total : 0;
    paidTransfer.value = method === 'transfer' ? props.sale.total : 0;
}

const form = useForm({
    paid_cash: 0,
    paid_card: 0,
    paid_transfer: 0,
});

const processing = ref(false);

function confirmPayment() {
    if (remaining.value > 0.01) return;
    processing.value = true;
    form.paid_cash = paidCash.value;
    form.paid_card = paidCard.value;
    form.paid_transfer = paidTransfer.value;

    form.post(route('cashier.complete', props.sale.id), {
        onFinish: () => { processing.value = false; },
    });
}

function handleKey(e: KeyboardEvent) {
    if (e.key === 'F4' && remaining.value < 0.01) {
        e.preventDefault();
        confirmPayment();
    }
}

onMounted(() => window.addEventListener('keydown', handleKey));
onUnmounted(() => window.removeEventListener('keydown', handleKey));

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString();
}
</script>

<template>
    <Head :title="`Cobrar ${sale.invoice_number}`" />

    <AppLayout>
        <template #header>Cobrar orden {{ sale.invoice_number }}</template>

        <div class="mb-4">
            <Link :href="route('cashier.queue')" class="text-sm text-indigo-600 hover:underline">← Volver a la cola</Link>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Items read-only -->
            <div class="lg:col-span-2 space-y-4">
                <div class="card card-body">
                    <div class="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
                        <div>
                            <div class="text-xs uppercase tracking-wide text-neutral-500">Cliente</div>
                            <div class="font-medium">{{ sale.customer_name }}</div>
                            <div v-if="sale.customer_tax_id" class="text-xs text-neutral-500">{{ sale.customer_tax_id }}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase tracking-wide text-neutral-500">Facturador</div>
                            <div>{{ sale.user_name ?? '—' }}</div>
                            <div class="text-xs text-neutral-500">{{ fmtDate(sale.created_at) }}</div>
                        </div>
                    </div>
                    <div v-if="sale.notes" class="mt-3 rounded-md bg-amber-50 p-2 text-sm text-amber-800">
                        <strong>Nota:</strong> {{ sale.notes }}
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <table class="min-w-full divide-y divide-neutral-200 text-sm">
                        <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                            <tr>
                                <th class="px-3 py-2 text-left">Código</th>
                                <th class="px-3 py-2 text-left">Producto</th>
                                <th class="px-3 py-2 text-right">Cant.</th>
                                <th class="px-3 py-2 text-right">P. Unit.</th>
                                <th class="px-3 py-2 text-right">Desc.</th>
                                <th class="px-3 py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr v-for="i in sale.items" :key="i.id">
                                <td class="px-3 py-2 font-mono text-xs">{{ i.product_code }}</td>
                                <td class="px-3 py-2">{{ i.product_name }}</td>
                                <td class="px-3 py-2 text-right">{{ i.quantity }}</td>
                                <td class="px-3 py-2 text-right">{{ format(i.unit_price) }}</td>
                                <td class="px-3 py-2 text-right">{{ format(i.line_discount) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ format(i.line_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Cobro -->
            <div class="space-y-4">
                <div class="card card-body">
                    <div class="text-xs uppercase tracking-wide text-neutral-500">Total a cobrar</div>
                    <div class="mt-1 text-3xl font-bold">{{ currency }} {{ format(sale.total) }}</div>
                    <div class="mt-2 space-y-1 text-xs text-neutral-500">
                        <div class="flex justify-between"><span>Subtotal:</span><span>{{ format(sale.subtotal) }}</span></div>
                        <div v-if="sale.discount_total > 0" class="flex justify-between"><span>Descuento:</span><span>-{{ format(sale.discount_total) }}</span></div>
                        <div class="flex justify-between"><span>ITBIS:</span><span>{{ format(sale.tax_total) }}</span></div>
                    </div>
                </div>

                <div class="card card-body">
                    <h3 class="mb-3 text-sm font-semibold">Pago</h3>

                    <div class="mb-3 flex gap-2">
                        <button class="btn-secondary flex-1 text-xs" @click="payExact('cash')">Efectivo</button>
                        <button class="btn-secondary flex-1 text-xs" @click="payExact('card')">Tarjeta</button>
                        <button class="btn-secondary flex-1 text-xs" @click="payExact('transfer')">Transferencia</button>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="label">Efectivo</label>
                            <input v-model.number="paidCash" type="number" min="0" step="0.01" class="input text-right" />
                        </div>
                        <div>
                            <label class="label">Tarjeta</label>
                            <input v-model.number="paidCard" type="number" min="0" step="0.01" class="input text-right" />
                        </div>
                        <div>
                            <label class="label">Transferencia</label>
                            <input v-model.number="paidTransfer" type="number" min="0" step="0.01" class="input text-right" />
                        </div>
                    </div>

                    <div class="mt-3 space-y-1 border-t border-neutral-200 pt-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-neutral-500">Pagado:</span>
                            <span class="font-semibold">{{ format(totalPaid) }}</span>
                        </div>
                        <div v-if="remaining > 0" class="flex justify-between text-red-600">
                            <span>Falta:</span>
                            <span class="font-bold">{{ format(remaining) }}</span>
                        </div>
                        <div v-if="change > 0" class="flex justify-between text-green-700">
                            <span>Vuelto:</span>
                            <span class="font-bold">{{ format(change) }}</span>
                        </div>
                    </div>

                    <button
                        class="btn-primary mt-4 w-full"
                        :disabled="remaining > 0.01 || processing"
                        @click="confirmPayment"
                    >
                        {{ processing ? 'Procesando...' : 'Confirmar cobro y emitir factura (F4)' }}
                    </button>

                    <div v-if="(form.errors as Record<string, string>).payment" class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ (form.errors as Record<string, string>).payment }}
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
