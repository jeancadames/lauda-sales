<script setup lang="ts">
interface Props {
    open: boolean;
    title: string;
    size?: 'sm' | 'md' | 'lg';
}

withDefaults(defineProps<Props>(), { size: 'md' });

defineEmits<{ (e: 'close'): void }>();
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            @click.self="$emit('close')"
        >
            <div
                class="card max-h-[90vh] w-full overflow-y-auto"
                :class="{
                    'max-w-md': size === 'sm',
                    'max-w-xl': size === 'md',
                    'max-w-3xl': size === 'lg',
                }"
            >
                <div class="card-body">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold">{{ title }}</h3>
                        <button class="text-neutral-400 hover:text-neutral-700" @click="$emit('close')">✕</button>
                    </div>
                    <slot />
                </div>
            </div>
        </div>
    </Teleport>
</template>
