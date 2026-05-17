export type UserRole = 'owner' | 'admin' | 'seller' | 'clerk' | 'cashier';

export type BillingMode = 'direct' | 'counter';

export type InvoiceTemplate = 'standard' | 'supermarket';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: UserRole | null;
    role_label: string | null;
}

export interface TenantInfo {
    id: number;
    uuid: string;
    business_name: string;
    currency: string;
    tax_rate: number;
    billing_mode: BillingMode | null;
    invoice_template: InvoiceTemplate | null;
    onboarded: boolean;
}

export interface FlashBag {
    success?: string | null;
    error?: string | null;
    info?: string | null;
}

export interface OptionItem {
    value: string;
    label: string;
    description?: string;
}

export interface PageProps {
    auth: { user: AuthUser | null };
    tenant: TenantInfo | null;
    flash: FlashBag;
    errors: Record<string, string>;
    [key: string]: unknown;
}


