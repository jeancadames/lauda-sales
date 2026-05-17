<script setup lang="ts">
interface Option {
    value: string;
    label: string;
    description?: string;
}

interface Props {
    modelValue: string | null;
    options: Option[];
    label?: string;
    id?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
    hint?: string;
}

defineProps<Props>();

defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="mb-1.5 flex items-center gap-1 text-[10px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-400">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>

        <select
            :id="id"
            :value="modelValue ?? ''"
            :required="required"
            :disabled="disabled"
            class="w-full rounded-xl border bg-white px-4 py-2.5 text-sm font-medium text-slate-900 transition focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-slate-50 disabled:text-slate-500 dark:bg-slate-900/50 dark:text-white dark:disabled:bg-slate-900"
            :class="error
                ? 'border-red-300 focus:border-red-500 focus:ring-red-100 dark:border-red-900/60'
                : 'border-slate-200 focus:border-slate-900 focus:ring-slate-100 dark:border-slate-700 dark:focus:border-white dark:focus:ring-slate-800'"
            @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
        >
            <option value="" disabled>Seleccionar...</option>
            <option v-for="opt in options" :key="opt.value" :value="opt.value">
                {{ opt.label }}
            </option>
        </select>

        <p v-if="hint && !error" class="mt-1 text-[11px] text-slate-400">
            {{ hint }}
        </p>
        <p v-if="error" class="mt-1 flex items-center gap-1 text-[11px] font-bold text-red-600 dark:text-red-400">
            <span class="inline-block h-1 w-1 rounded-full bg-red-500" />
            {{ error }}
        </p>
    </div>
</template>