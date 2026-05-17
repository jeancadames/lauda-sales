declare module 'ziggy-js' {
    import type { Plugin } from 'vue';
    export const ZiggyVue: Plugin;
    export function route(name?: string, params?: unknown, absolute?: boolean): string;
}
