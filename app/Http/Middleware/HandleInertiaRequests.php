<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $tenant = TenantContext::current();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                    'role_label' => $user->role?->label(),
                ] : null,
            ],
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'uuid' => $tenant->uuid,
                'business_name' => $tenant->business_name,
                'currency' => $tenant->currency,
                'tax_rate' => (float) $tenant->tax_rate,
                'billing_mode' => $tenant->billing_mode?->value,
                'invoice_template' => $tenant->invoice_template?->value,
                'onboarded' => $tenant->onboarded_at !== null,
            ] : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'ziggy' => fn () => array_merge((new Ziggy)->toArray(), [
                'location' => $request->url(),
            ]),
        ]);
    }
}
