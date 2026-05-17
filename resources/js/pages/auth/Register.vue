<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import SelectField from '@/components/ui/SelectField.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import type { OptionItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Building2, User } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    billing_modes: OptionItem[];
    invoice_templates: OptionItem[];
}>();

const step = ref<1 | 2>(1);

const form = useForm({
    // Empresa
    business_name: '',
    legal_name: '',
    tax_id: '',
    business_email: '',
    phone: '',
    address: '',
    city: '',
    country: 'DO',
    currency: 'DOP',
    tax_rate: 18,
    billing_mode: 'direct',
    invoice_template: 'standard',
    // Owner
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function goToStep2() {
    if (
        !form.business_name ||
        !form.business_email ||
        !form.country ||
        !form.currency ||
        !form.billing_mode ||
        !form.invoice_template
    ) {
        return;
    }
    step.value = 2;
}

function submit() {
    form.post(route('register'));
}

const billingDescription = computed(
    () => props.billing_modes.find(o => o.value === form.billing_mode)?.description,
);
const templateDescription = computed(
    () => props.invoice_templates.find(o => o.value === form.invoice_template)?.description,
);
</script>

<template>
    <GuestLayout>
        <Head title="Crear cuenta" />

        <!-- Header -->
        <div class="mb-6">
            <div class="inline-flex items-center gap-2 rounded-full border border-red-200 bg-red-50 px-3 py-1 mb-4 dark:border-red-900/50 dark:bg-red-950/30">
                <span class="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse" />
                <span class="text-[9px] font-black uppercase tracking-widest text-red-700 dark:text-red-400">
                    Registro · Sin tarjeta
                </span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                Crea tu empresa.
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ step === 1 ? 'Empezamos con los datos de tu negocio.' : 'Ahora tu cuenta personal.' }}
            </p>
        </div>

        <!-- Stepper -->
        <div class="mb-6 flex items-center gap-2">
            <div class="flex items-center gap-2 flex-1">
                <div :class="[
                    'flex h-7 w-7 items-center justify-center rounded-xl text-xs font-black shadow-sm transition',
                    step === 1 || step === 2
                        ? 'bg-red-500 text-white'
                        : 'bg-slate-200 text-slate-500',
                ]">
                    <Building2 class="h-3.5 w-3.5" />
                </div>
                <div class="flex-1">
                    <p class="text-[9px] font-black uppercase tracking-widest"
                       :class="step >= 1 ? 'text-slate-900 dark:text-white' : 'text-slate-400'">
                        Paso 1
                    </p>
                    <p class="text-[10px] text-slate-500">Empresa</p>
                </div>
            </div>

            <div class="h-px w-6 bg-slate-200 dark:bg-slate-700" />

            <div class="flex items-center gap-2 flex-1">
                <div :class="[
                    'flex h-7 w-7 items-center justify-center rounded-xl text-xs font-black shadow-sm transition',
                    step === 2 ? 'bg-red-500 text-white' : 'bg-slate-200 text-slate-500',
                ]">
                    <User class="h-3.5 w-3.5" />
                </div>
                <div class="flex-1">
                    <p class="text-[9px] font-black uppercase tracking-widest"
                       :class="step >= 2 ? 'text-slate-900 dark:text-white' : 'text-slate-400'">
                        Paso 2
                    </p>
                    <p class="text-[10px] text-slate-500">Propietario</p>
                </div>
            </div>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <!-- PASO 1 -->
            <div v-show="step === 1" class="space-y-4">
                <InputText
                    v-model="form.business_name"
                    label="Nombre comercial"
                    placeholder="Mi Tienda SRL"
                    required
                    :error="form.errors.business_name"
                />
                <InputText
                    v-model="form.legal_name"
                    label="Razón social"
                    placeholder="Opcional"
                    :error="form.errors.legal_name"
                />
                <InputText
                    v-model="form.tax_id"
                    label="RNC / Tax ID"
                    placeholder="Opcional"
                    :error="form.errors.tax_id"
                />
                <InputText
                    v-model="form.business_email"
                    type="email"
                    label="Email de contacto"
                    placeholder="contacto@miempresa.com"
                    required
                    :error="form.errors.business_email"
                />
                <InputText
                    v-model="form.phone"
                    label="Teléfono"
                    placeholder="809-555-0100"
                    :error="form.errors.phone"
                />
                <InputText
                    v-model="form.address"
                    label="Dirección"
                    :error="form.errors.address"
                />

                <div class="grid grid-cols-2 gap-3">
                    <InputText
                        v-model="form.city"
                        label="Ciudad"
                        :error="form.errors.city"
                    />
                    <InputText
                        v-model="form.country"
                        label="País"
                        hint="Código ISO 2 (DO, MX, etc.)"
                        required
                        :error="form.errors.country"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <InputText
                        v-model="form.currency"
                        label="Moneda"
                        hint="ISO 3 (DOP, USD, etc.)"
                        required
                        :error="form.errors.currency"
                    />
                    <InputText
                        v-model.number="form.tax_rate"
                        type="number"
                        label="ITBIS / IVA %"
                        required
                        :error="form.errors.tax_rate"
                    />
                </div>

                <div>
                    <SelectField
                        v-model="form.billing_mode"
                        label="Modo de facturación"
                        :options="billing_modes"
                        required
                        :error="form.errors.billing_mode"
                    />
                    <div v-if="billingDescription" class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-slate-600 dark:bg-slate-900/50 dark:text-slate-400">
                        {{ billingDescription }}
                    </div>
                </div>

                <div>
                    <SelectField
                        v-model="form.invoice_template"
                        label="Plantilla de factura"
                        :options="invoice_templates"
                        required
                        :error="form.errors.invoice_template"
                    />
                    <div v-if="templateDescription" class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-slate-600 dark:bg-slate-900/50 dark:text-slate-400">
                        {{ templateDescription }}
                    </div>
                </div>

                <button
                    type="button"
                    @click="goToStep2"
                    class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-bold text-white shadow-sm transition-colors hover:bg-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 dark:bg-white dark:text-slate-900 dark:hover:bg-red-500 dark:hover:text-white"
                >
                    Siguiente: tu cuenta
                    <ArrowRight class="h-4 w-4" />
                </button>
            </div>

            <!-- PASO 2 -->
            <div v-show="step === 2" class="space-y-4">
                <InputText
                    v-model="form.name"
                    label="Tu nombre"
                    placeholder="Juan Pérez"
                    required
                    :error="form.errors.name"
                />
                <InputText
                    v-model="form.email"
                    type="email"
                    label="Tu correo (para iniciar sesión)"
                    placeholder="tu@correo.com"
                    required
                    :error="form.errors.email"
                />
                <InputText
                    v-model="form.password"
                    type="password"
                    label="Contraseña"
                    placeholder="Mínimo 8 caracteres"
                    required
                    :error="form.errors.password"
                />
                <InputText
                    v-model="form.password_confirmation"
                    type="password"
                    label="Confirmar contraseña"
                    required
                />

                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="step = 1"
                        class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-300 focus-visible:ring-offset-2 dark:border-slate-800 dark:bg-slate-900/40 dark:text-slate-300 dark:hover:border-slate-700 dark:hover:bg-slate-900"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        Atrás
                    </button>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-11 flex-[2] items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-bold text-white shadow-sm transition-colors hover:bg-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-red-500 dark:hover:text-white"
                    >
                        {{ form.processing ? 'Creando cuenta...' : 'Crear mi empresa' }}
                    </button>
                </div>
            </div>
        </form>

        <!-- Footer -->
        <div class="mt-6 text-center">
            <Link
                :href="route('login')"
                class="text-xs font-bold text-slate-500 hover:text-slate-900 transition-colors dark:hover:text-white"
            >
                ¿Ya tienes cuenta? <span class="text-red-600 dark:text-red-400">Iniciar sesión</span>
            </Link>
        </div>
    </GuestLayout>
</template>