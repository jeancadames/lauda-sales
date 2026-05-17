<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

interface TemplateDef {
    type: 'products' | 'customers' | 'suppliers';
    label: string;
    headers: string[];
    required: string[];
}

interface ImportJob {
    id: number;
    type: string;
    type_label: string;
    status: string;
    original_filename: string;
    total_rows: number;
    imported_rows: number;
    failed_rows: number;
    errors: Array<{ row: number | null; errors: string[]; data: Record<string, string> }>;
    user_name: string | null;
    created_at: string | null;
    processed_at: string | null;
}

defineProps<{ templates: TemplateDef[]; jobs: ImportJob[] }>();

const uploads = reactive<Record<string, { file: File | null; processing: boolean }>>({
    products: { file: null, processing: false },
    customers: { file: null, processing: false },
    suppliers: { file: null, processing: false },
});

const expandedJob = ref<number | null>(null);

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
            router.reload({ only: ['jobs'] });
        },
    });
}

function statusClass(status: string) {
    return {
        'bg-green-50 text-green-700 border-green-200': status === 'completed',
        'bg-red-50 text-red-700 border-red-200': status === 'failed',
        'bg-amber-50 text-amber-700 border-amber-200': status === 'processing' || status === 'pending',
    };
}

function fmtDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString();
}
</script>

<template>
    <Head title="Importar datos" />

    <AppLayout>
        <template #header>Importar datos</template>

        <div class="mb-4">
            <Link :href="route('contact.custom-inventory')" class="text-sm text-indigo-600 hover:underline">
                ¿Tu data está en otro formato? Solicita carga personalizada →
            </Link>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div v-for="t in templates" :key="t.type" class="card card-body">
                <h3 class="font-semibold">{{ t.label }}</h3>

                <a
                    :href="route('imports.template', t.type)"
                    class="btn-secondary mt-3 w-full"
                >
                    ⬇ Descargar plantilla CSV
                </a>

                <div class="mt-3 text-xs text-neutral-500">
                    Columnas:
                    <code class="block rounded bg-neutral-100 px-1 py-0.5 text-[10px]">
                        {{ t.headers.join(', ') }}
                    </code>
                </div>

                <div class="mt-4 border-t border-neutral-200 pt-4">
                    <label class="label">Subir CSV completado</label>
                    <input
                        type="file"
                        accept=".csv,text/csv"
                        class="block w-full text-sm"
                        @change="pickFile(t.type, $event)"
                    />
                    <p v-if="uploads[t.type].file" class="mt-2 text-xs text-neutral-600">
                        Archivo seleccionado: <strong>{{ uploads[t.type].file?.name }}</strong>
                    </p>
                    <button
                        class="btn-primary mt-3 w-full"
                        :disabled="!uploads[t.type].file || uploads[t.type].processing"
                        @click="upload(t.type)"
                    >
                        {{ uploads[t.type].processing ? 'Procesando...' : 'Subir' }}
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-8">
            <h2 class="mb-3 text-lg font-semibold">Historial</h2>

            <div v-if="jobs.length === 0" class="card card-body text-sm text-neutral-500">
                Aún no has hecho ninguna importación.
            </div>

            <div v-else class="card overflow-hidden">
                <table class="min-w-full divide-y divide-neutral-200">
                    <thead class="bg-neutral-50 text-xs uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Fecha</th>
                            <th class="px-4 py-3 text-left">Tipo</th>
                            <th class="px-4 py-3 text-left">Archivo</th>
                            <th class="px-4 py-3 text-left">Usuario</th>
                            <th class="px-4 py-3 text-left">Estado</th>
                            <th class="px-4 py-3 text-right">Filas</th>
                            <th class="px-4 py-3" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-sm">
                        <template v-for="job in jobs" :key="job.id">
                            <tr>
                                <td class="px-4 py-3 text-neutral-500">{{ fmtDate(job.created_at) }}</td>
                                <td class="px-4 py-3">{{ job.type_label }}</td>
                                <td class="px-4 py-3 truncate">{{ job.original_filename }}</td>
                                <td class="px-4 py-3 text-neutral-500">{{ job.user_name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex rounded-full border px-2 py-0.5 text-xs"
                                        :class="statusClass(job.status)"
                                    >
                                        {{ job.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    ✅ {{ job.imported_rows }} · ❌ {{ job.failed_rows }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        v-if="job.errors && job.errors.length > 0"
                                        class="text-indigo-600 hover:underline"
                                        @click="expandedJob = expandedJob === job.id ? null : job.id"
                                    >
                                        {{ expandedJob === job.id ? 'Ocultar' : 'Ver errores' }}
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="expandedJob === job.id">
                                <td colspan="7" class="bg-red-50 px-4 py-3 text-xs">
                                    <div
                                        v-for="(err, idx) in job.errors"
                                        :key="idx"
                                        class="py-1"
                                    >
                                        <strong v-if="err.row">Fila {{ err.row }}:</strong>
                                        <span class="text-red-700">{{ err.errors.join(' · ') }}</span>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>