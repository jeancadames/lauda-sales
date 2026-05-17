<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

interface TemplateDef {
    type: 'products' | 'customers' | 'suppliers';
    label: string;
    filename: string;
    headers: string[];
    help: Record<string, string>;
    samples: string[][];
    required: string[];
}

interface ImportJobLite {
    id: number;
    type: string;
    type_label: string;
    status: string;
    imported_rows: number;
    failed_rows: number;
    errors: Array<{ row: number | null; errors: string[]; data: Record<string, string> }>;
    created_at: string | null;
}

const props = defineProps<{
    templates: TemplateDef[];
    counts: Record<string, number>;
    recent_jobs: ImportJobLite[];
}>();

const step = ref<'welcome' | 'load' | 'finish'>('welcome');

const uploads = reactive<Record<string, { file: File | null; processing: boolean }>>({
    products: { file: null, processing: false },
    customers: { file: null, processing: false },
    suppliers: { file: null, processing: false },
});

function pickFile(type: string, event: Event) {
    const target = event.target as HTMLInputElement;
    uploads[type].file = target.files?.[0] ?? null;
}

function upload(type: string) {
    const file = uploads[type].file;
    if (!file) return;

    const form = useForm({ file });
    uploads[type].processing = true;

    form.post(route('imports.upload', type), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            uploads[type].processing = false;
            uploads[type].file = null;
            router.reload({ only: ['counts', 'recent_jobs'] });
        },
    });
}

function complete() {
    router.post(route('onboarding.complete'));
}

function skip() {
    router.post(route('onboarding.skip'));
}

const totalLoaded = computed(() =>
    (props.counts.products || 0) + (props.counts.customers || 0) + (props.counts.suppliers || 0),
);
</script>

<template>
    <Head title="Configuración inicial" />

    <AppLayout>
        <template #header>Configuración inicial</template>

        <div class="mb-6 flex items-center gap-2 text-sm">
            <span
                class="rounded-full px-3 py-1"
                :class="step === 'welcome' ? 'bg-indigo-600 text-white' : 'bg-neutral-200 text-neutral-600'"
            >
                1. Bienvenida
            </span>
            <span class="text-neutral-400">→</span>
            <span
                class="rounded-full px-3 py-1"
                :class="step === 'load' ? 'bg-indigo-600 text-white' : 'bg-neutral-200 text-neutral-600'"
            >
                2. Cargar datos
            </span>
            <span class="text-neutral-400">→</span>
            <span
                class="rounded-full px-3 py-1"
                :class="step === 'finish' ? 'bg-indigo-600 text-white' : 'bg-neutral-200 text-neutral-600'"
            >
                3. Listo
            </span>
        </div>

        <div v-if="step === 'welcome'" class="card card-body max-w-3xl">
            <h2 class="text-xl font-semibold">¡Bienvenido a Lauda Sales!</h2>
            <p class="mt-2 text-sm text-neutral-600">
                Antes de empezar a vender, vamos a cargar tu inventario, clientes y proveedores.
                Tienes tres opciones:
            </p>
            <ul class="mt-4 space-y-2 text-sm text-neutral-700">
                <li>✅ <strong>Cargar desde plantilla CSV</strong> (recomendado si tienes pocos cientos de productos).</li>
                <li>✏️ <strong>Crear manualmente</strong> uno por uno desde el panel después.</li>
                <li>🛠️ <strong>Carga personalizada</strong>: contáctanos si tu data está en un formato diferente y nuestro equipo te ayuda.</li>
            </ul>

            <div class="mt-6 flex flex-wrap gap-2">
                <button class="btn-primary" @click="step = 'load'">Continuar</button>
                <Link :href="route('contact.custom-inventory')" class="btn-secondary">
                    Necesito carga personalizada
                </Link>
                <button class="btn-secondary" @click="skip">Saltar e ir al panel</button>
            </div>
        </div>

        <div v-if="step === 'load'" class="space-y-4">
            <div class="card card-body">
                <h2 class="text-lg font-semibold">Carga tus datos</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Descarga la plantilla, llénala con tus datos, y súbela. Puedes subir varias veces — registros con el
                    mismo código se actualizan, los nuevos se crean.
                </p>
            </div>

            <div v-for="t in templates" :key="t.type" class="card card-body">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold">{{ t.label }}</h3>
                        <p class="text-sm text-neutral-600">
                            Cargados actualmente: <strong>{{ counts[t.type] ?? 0 }}</strong>
                        </p>
                    </div>
                    <a
                        :href="route('imports.template', t.type)"
                        class="btn-secondary"
                    >
                        ⬇ Descargar plantilla
                    </a>
                </div>

                <div class="mt-3 text-xs text-neutral-500">
                    Columnas requeridas:
                    <code class="rounded bg-neutral-100 px-1 py-0.5">
                        {{ t.required.join(', ') }}
                    </code>
                    · Columnas totales:
                    <code class="rounded bg-neutral-100 px-1 py-0.5">
                        {{ t.headers.join(', ') }}
                    </code>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <input
                        type="file"
                        accept=".csv,text/csv"
                        class="text-sm"
                        @change="pickFile(t.type, $event)"
                    />
                    <span v-if="uploads[t.type].file" class="text-xs text-neutral-600">
                        ({{ uploads[t.type].file?.name }})
                    </span>
                    <button
                        class="btn-primary"
                        :disabled="!uploads[t.type].file || uploads[t.type].processing"
                        @click="upload(t.type)"
                    >
                        {{ uploads[t.type].processing ? 'Procesando...' : 'Subir CSV' }}
                    </button>
                </div>
            </div>

            <div v-if="recent_jobs.length > 0" class="card card-body">
                <h3 class="mb-3 font-semibold">Resultados recientes</h3>
                <div class="space-y-3">
                    <div v-for="job in recent_jobs" :key="job.id" class="rounded-md border border-neutral-200 p-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-medium">{{ job.type_label }}</span>
                                <span
                                    class="ml-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="{
                                        'bg-green-50 text-green-700': job.status === 'completed',
                                        'bg-red-50 text-red-700': job.status === 'failed',
                                        'bg-amber-50 text-amber-700': job.status === 'processing',
                                    }"
                                >
                                    {{ job.status }}
                                </span>
                            </div>
                            <div class="text-xs text-neutral-500">
                                ✅ {{ job.imported_rows }} · ❌ {{ job.failed_rows }}
                            </div>
                        </div>
                        <div v-if="job.errors && job.errors.length > 0" class="mt-2 max-h-40 overflow-y-auto text-xs">
                            <div
                                v-for="(err, idx) in job.errors.slice(0, 10)"
                                :key="idx"
                                class="border-t border-neutral-100 py-1 text-red-700"
                            >
                                <strong v-if="err.row">Fila {{ err.row }}:</strong>
                                {{ err.errors.join(' · ') }}
                            </div>
                            <div v-if="job.errors.length > 10" class="pt-1 text-neutral-400">
                                ... y {{ job.errors.length - 10 }} más
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button class="btn-primary" @click="step = 'finish'">Continuar</button>
                <button class="btn-secondary" @click="step = 'welcome'">Atrás</button>
            </div>
        </div>

        <div v-if="step === 'finish'" class="card card-body max-w-2xl">
            <h2 class="text-xl font-semibold">¡Todo listo!</h2>
            <p class="mt-2 text-sm text-neutral-600">
                Has cargado <strong>{{ totalLoaded }}</strong> registros en total.
            </p>
            <ul class="mt-3 space-y-1 text-sm text-neutral-700">
                <li>📦 Productos: {{ counts.products ?? 0 }}</li>
                <li>👥 Clientes: {{ counts.customers ?? 0 }}</li>
                <li>🚚 Proveedores: {{ counts.suppliers ?? 0 }}</li>
            </ul>
            <p class="mt-4 text-sm text-neutral-600">
                Podrás seguir cargando o ajustando datos en cualquier momento desde el menú lateral.
            </p>

            <div class="mt-6 flex gap-2">
                <button class="btn-primary" @click="complete">Entrar al panel</button>
                <button class="btn-secondary" @click="step = 'load'">Cargar más</button>
            </div>
        </div>
    </AppLayout>
</template>