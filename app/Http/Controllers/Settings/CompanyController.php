<?php

namespace App\Http\Controllers\Settings;

use App\Enums\BillingMode;
use App\Enums\InvoiceTemplate;
use App\Http\Controllers\Controller;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function edit(Request $request): Response
    {
        $tenant = TenantContext::current();

        return Inertia::render('settings/Company', [
            'company' => $tenant ? [
                'business_name' => $tenant->business_name,
                'legal_name' => $tenant->legal_name,
                'tax_id' => $tenant->tax_id,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'address' => $tenant->address,
                'city' => $tenant->city,
                'country' => $tenant->country,
                'currency' => $tenant->currency,
                'tax_rate' => (float) $tenant->tax_rate,
                'billing_mode' => $tenant->billing_mode?->value,
                'invoice_template' => $tenant->invoice_template?->value,
            ] : null,
            'billing_modes' => BillingMode::options(),
            'invoice_templates' => InvoiceTemplate::options(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isPrivileged(), 403);

        $tenant = TenantContext::current();
        abort_unless($tenant, 404);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'billing_mode' => ['required', Rule::in(array_column(BillingMode::cases(), 'value'))],
            'invoice_template' => ['required', Rule::in(array_column(InvoiceTemplate::cases(), 'value'))],
        ]);

        $tenant->update([
            ...$validated,
            'country' => strtoupper($validated['country']),
            'currency' => strtoupper($validated['currency']),
        ]);

        return back()->with('success', 'Datos de la empresa actualizados.');
    }
}
