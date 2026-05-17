<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Props {
    links: PageLink[];
}

defineProps<Props>();
</script>

<template>
    <nav v-if="links.length > 3" class="mt-4 flex flex-wrap gap-1">
        <template v-for="(link, idx) in links" :key="idx">
            <span
                v-if="!link.url"
                class="rounded border border-neutral-200 px-3 py-1 text-sm text-neutral-300"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                class="rounded border px-3 py-1 text-sm"
                :class="link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-neutral-200 hover:bg-neutral-100'"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
