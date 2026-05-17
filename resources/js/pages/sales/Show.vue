<script setup lang="ts">
import { useCurrency } from '@/composables/useCurrency';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

interface SaleItem {
    id: number;
    product_code: string;
    product_name: string;
    quantity: number;
    unit_price: number;
    line_discount: number;
    line_subtotal: number;
    line_tax: number;
    line_total: number;
    tax_rate: number;
}

interface Sale {
    id: number;
    invoice_number: string;
    created_at: string | null;
    paid_at: string | null;
    customer_name: string;
    customer_tax_id: string | null;
    mode: string;
    status: string;
    status_label: string;
    subtotal: number;
    discount_total: number;
    tax_total: number;
    total: number;
    payment_method: string | null;
    payment_method_label: string | null;
    paid_cash: number;
    paid_card: number;
    paid_transfer: number;
    change_due: number;
    invoice_template: string | null;
    notes: string | null;
    user_name: string | null;
    cashier_name: string | null;
    items: SaleItem[];
}

defineProps<{ sale: Sale }>();

const { currency, format } = useCurrency();

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString();
}
</script>

<template>
    <Head :title="`Factura ${sale.invoice_number}`" />

    <AppLayout>
        <template #header>Factura {{ sale.invoice_number }}</template>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <Link :href="route('sales.index')" class="text-sm text-indigo-600 hover:underline">← Volver a ventas</Link>
            <div class="flex gap-2">
                <a :href="route('sales.pdf', sale.id)" target="_blank" class="btn-primary">
                    🖨 Imprimir / PDF
                </a>
                <Link :href="route('pos.index')" class="btn-secondary">Nueva venta</Link>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="lg:col-span-2 card card-body">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-neutral-500">Factura</div>
                        <div class="text-2xl font-bold font-mono">{{ sale.invoice_number }}</div>
                    </div>
                    <span class="rounded-full bg-green-50 px-3 py-1 text-sm text-green-700">
                        {{ sale.status_label }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 text-sm md:grid-cols-2 mb-6">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-neutral-500">Cliente</div>
                        <div class="font-medium">{{ sale.customer_name }}</div>
                        <div v-if="sale.customer_tax_id" class="text-xs text-neutral-500">{{ sale.customer_tax_id }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-neutral-500">Vendedor</div>
                        <div class="font-medium">{{ sale.user_name ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-neutral-500">Fecha</div>
                        <div>{{ fmtDate(sale.created_at) }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-neutral-500">Forma de pago</div>
                        <div>{{ sale.payment_method_label ?? '—' }}</div>
                    </div>
                </div>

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

                <div v-if="sale.notes" class="mt-4 border-t border-neutral-200 pt-3 text-sm text-neutral-600">
                    <strong>Notas:</strong> {{ sale.notes }}
                </div>
            </div>

            <div class="space-y-4">
                <div class="card card-body">
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-500">Resumen</h3>
                    <div class="space-y-1 text-sm">
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span>{{ format(sale.subtotal) }}</span>
                        </div>
                        <div v-if="sale.discount_total > 0" class="flex justify-between">
                            <span>Descuento</span>
                            <span>-{{ format(sale.discount_total) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>ITBIS</span>
                            <span>{{ format(sale.tax_total) }}</span>
                        </div>
                        <div class="mt-2 flex justify-between border-t border-neutral-200 pt-2 text-base font-bold">
                            <span>Total</span>
                            <span>{{ currency }} {{ format(sale.total) }}</span>
                        </div>
                    </div>
                </div>

                <div class="card card-body">
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-neutral-500">Pago</h3>
                    <div class="space-y-1 text-sm">
                        <div v-if="sale.paid_cash > 0" class="flex justify-between">
                            <span>Efectivo</span>
                            <span>{{ format(sale.paid_cash) }}</span>
                        </div>
                        <div v-if="sale.paid_card > 0" class="flex justify-between">
                            <span>Tarjeta</span>
                            <span>{{ format(sale.paid_card) }}</span>
                        </div>
                        <div v-if="sale.paid_transfer > 0" class="flex justify-between">
                            <span>Transferencia</span>
                            <span>{{ format(sale.paid_transfer) }}</span>
                        </div>
                        <div v-if="sale.change_due > 0" class="flex justify-between text-green-700">
                            <span>Vuelto</span>
                            <span class="font-bold">{{ format(sale.change_due) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
