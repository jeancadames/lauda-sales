declare module '*.vue' {
    import type { DefineComponent } from 'vue';
    const component: DefineComponent<object, object, unknown>;
    export default component;
}

declare global {
    function route(name?: string, params?: unknown, absolute?: boolean): string;
}

export {};
