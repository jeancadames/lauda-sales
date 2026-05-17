<script setup lang="ts">
interface Props {
    modelValue: string | number | null;
    label?: string;
    type?: string;
    id?: string;
    placeholder?: string;
    error?: string;
    required?: boolean;
    autocomplete?: string;
    disabled?: boolean;
    hint?: string;
}

withDefaults(defineProps<Props>(), {
    type: 'text',
    required: false,
    disabled: false,
});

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

        <input
            :id="id"
            :type="type"
            :value="modelValue ?? ''"
            :placeholder="placeholder"
            :required="required"
            :autocomplete="autocomplete"
            :disabled="disabled"
            class="w-full rounded-xl border bg-white px-4 py-2.5 text-sm font-medium text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-slate-50 disabled:text-slate-500 dark:bg-slate-900/50 dark:text-white dark:placeholder:text-slate-500 dark:disabled:bg-slate-900"
            :class="error
                ? 'border-red-300 focus:border-red-500 focus:ring-red-100 dark:border-red-900/60 dark:focus:ring-red-900/30'
                : 'border-slate-200 focus:border-slate-900 focus:ring-slate-100 dark:border-slate-700 dark:focus:border-white dark:focus:ring-slate-800'"
            @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        />

        <p v-if="hint && !error" class="mt-1 text-[11px] text-slate-400">
            {{ hint }}
        </p>
        <p v-if="error" class="mt-1 flex items-center gap-1 text-[11px] font-bold text-red-600 dark:text-red-400">
            <span class="inline-block h-1 w-1 rounded-full bg-red-500" />
            {{ error }}
        </p>
    </div>
</template>