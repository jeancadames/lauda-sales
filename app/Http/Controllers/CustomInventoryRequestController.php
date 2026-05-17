<?php

namespace App\Http\Controllers;

use App\Models\CustomInventoryRequest;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomInventoryRequestController extends Controller
{
    public function create(): Response
    {
        $tenant = TenantContext::current();
        $user = request()->user();

        return Inertia::render('contact/CustomInventory', [
            'prefill' => [
                'business_name' => $tenant?->business_name ?? '',
                'contact_name' => $user?->name ?? '',
                'email' => $user?->email ?? '',
                'phone' => $tenant?->phone ?? '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        CustomInventoryRequest::create(array_merge($validated, [
            'tenant_id' => TenantContext::id(),
            'status' => 'open',
        ]));

        return back()->with('success', 'Solicitud enviada. Nuestro equipo te contactará pronto.');
    }
}
