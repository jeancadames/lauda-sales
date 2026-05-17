<script setup lang="ts">
import InputText from '@/components/ui/InputText.vue';
import TextArea from '@/components/ui/TextArea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    prefill: {
        business_name: string;
        contact_name: string;
        email: string;
        phone: string;
    };
}>();

const form = useForm({
    business_name: props.prefill.business_name,
    contact_name: props.prefill.contact_name,
    email: props.prefill.email,
    phone: props.prefill.phone,
    message: '',
});

function submit() {
    form.post(route('contact.custom-inventory'), {
        preserveScroll: true,
        onSuccess: () => form.reset('message'),
    });
}
</script>

<template>
    <Head title="Solicitar carga personalizada" />

    <AppLayout>
        <template #header>Solicitar carga personalizada</template>

        <div class="card card-body max-w-2xl">
            <p class="text-sm text-neutral-600">
                ¿Tu inventario está en un formato distinto al de nuestra plantilla? Cuéntanos qué tienes
                y te ayudamos a importarlo. Si es algo común (Excel con muchas columnas, exportación de otro sistema, etc.)
                lo hacemos sin costo.
            </p>

            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <InputText v-model="form.business_name" label="Nombre de tu empresa" required :error="form.errors.business_name" />
                <InputText v-model="form.contact_name" label="Tu nombre" required :error="form.errors.contact_name" />
                <InputText v-model="form.email" type="email" label="Correo de contacto" required :error="form.errors.email" />
                <InputText v-model="form.phone" label="Teléfono (opcional)" :error="form.errors.phone" />
                <TextArea
                    v-model="form.message"
                    label="Cuéntanos qué necesitas"
                    placeholder="Ej: Tengo 5000 productos en un Excel exportado de mi sistema viejo, las columnas son código, descripción larga, precio mayorista, precio detal, etc."
                    :rows="6"
                    required
                    :error="form.errors.message"
                />

                <div class="flex justify-between">
                    <Link :href="route('imports.index')" class="btn-secondary">Volver</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        Enviar solicitud
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
