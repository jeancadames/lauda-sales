<script setup lang="ts">
interface Props {
    modelValue: string | null;
    label?: string;
    id?: string;
    placeholder?: string;
    error?: string;
    required?: boolean;
    rows?: number;
}

withDefaults(defineProps<Props>(), { rows: 4, required: false });

defineEmits<{ (e: 'update:modelValue', value: string): void }>();
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="label">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>
        <textarea
            :id="id"
            :rows="rows"
            :placeholder="placeholder"
            :required="required"
            :value="modelValue ?? ''"
            class="input"
            :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': error }"
            @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
        />
        <p v-if="error" class="error-text">{{ error }}</p>
    </div>
</template>
