<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import SelectField from '@/components/ui/SelectField.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { OptionItem, PageProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    company: {
        business_name: string;
        legal_name: string | null;
        tax_id: string | null;
        email: string;
        phone: string | null;
        address: string | null;
        city: string | null;
        country: string;
        currency: string;
        tax_rate: number;
        billing_mode: string | null;
        invoice_template: string | null;
    } | null;
    billing_modes: OptionItem[];
    invoice_templates: OptionItem[];
}>();

const page = usePage<PageProps>();
const canEdit = computed(() => page.props.auth.user?.role === 'owner' || page.props.auth.user?.role === 'admin');

const form = useForm({
    business_name: props.company?.business_name ?? '',
    legal_name: props.company?.legal_name ?? '',
    tax_id: props.company?.tax_id ?? '',
    email: props.company?.email ?? '',
    phone: props.company?.phone ?? '',
    address: props.company?.address ?? '',
    city: props.company?.city ?? '',
    country: props.company?.country ?? 'DO',
    currency: props.company?.currency ?? 'DOP',
    tax_rate: props.company?.tax_rate ?? 18,
    billing_mode: props.company?.billing_mode ?? 'direct',
    invoice_template: props.company?.invoice_template ?? 'standard',
});

function save() {
    form.patch(route('settings.company.update'), { preserveScroll: true });
}
</script>

<template>
    <Head title="Empresa" />

    <AppLayout>
        <template #header>Datos de la empresa</template>

        <div class="card card-body max-w-3xl">
            <p v-if="!canEdit" class="mb-4 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800">
                Solo el propietario o administrador pueden editar estos datos.
            </p>

            <form class="space-y-4" @submit.prevent="save">
                <fieldset :disabled="!canEdit" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <InputText v-model="form.business_name" label="Nombre comercial" required :error="form.errors.business_name" />
                        <InputText v-model="form.legal_name" label="Razón social" :error="form.errors.legal_name" />
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <InputText v-model="form.tax_id" label="RNC / Tax ID" :error="form.errors.tax_id" />
                        <InputText v-model="form.email" type="email" label="Email" required :error="form.errors.email" />
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <InputText v-model="form.phone" label="Teléfono" :error="form.errors.phone" />
                        <InputText v-model="form.address" label="Dirección" :error="form.errors.address" />
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <InputText v-model="form.city" label="Ciudad" :error="form.errors.city" />
                        <InputText v-model="form.country" label="País (ISO 2)" required :error="form.errors.country" />
                        <InputText v-model="form.currency" label="Moneda (ISO 3)" required :error="form.errors.currency" />
                    </div>
                    <InputText v-model.number="form.tax_rate" type="number" label="ITBIS / IVA %" required :error="form.errors.tax_rate" />

                    <SelectField v-model="form.billing_mode" label="Modo de facturación" :options="billing_modes" required :error="form.errors.billing_mode" />
                    <SelectField v-model="form.invoice_template" label="Plantilla de factura" :options="invoice_templates" required :error="form.errors.invoice_template" />
                </fieldset>

                <button v-if="canEdit" type="submit" class="btn-primary" :disabled="form.processing">
                    Guardar cambios
                </button>
            </form>
        </div>
    </AppLayout>
</template>
