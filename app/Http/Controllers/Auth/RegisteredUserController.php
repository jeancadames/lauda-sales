<?php

namespace App\Http\Controllers\Auth;

use App\Enums\BillingMode;
use App\Enums\InvoiceTemplate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/Register', [
            'billing_modes' => BillingMode::options(),
            'invoice_templates' => InvoiceTemplate::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Datos de la empresa
            'business_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'business_email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'billing_mode' => ['required', Rule::in(array_column(BillingMode::cases(), 'value'))],
            'invoice_template' => ['required', Rule::in(array_column(InvoiceTemplate::cases(), 'value'))],

            // Datos del owner
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Verificación cross-tenant: el email del owner no puede estar en otra empresa.
        $emailExists = User::withoutGlobalScopes()
            ->where('email', $validated['email'])
            ->exists();

        if ($emailExists) {
            return back()->withErrors([
                'email' => 'Este correo ya está registrado en otra empresa.',
            ])->withInput();
        }

        $user = DB::transaction(function () use ($validated) {
            $tenant = Tenant::create([
                'business_name' => $validated['business_name'],
                'legal_name' => $validated['legal_name'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'email' => $validated['business_email'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'country' => strtoupper($validated['country']),
                'currency' => strtoupper($validated['currency']),
                'tax_rate' => $validated['tax_rate'],
                'billing_mode' => $validated['billing_mode'],
                'invoice_template' => $validated['invoice_template'],
                'is_active' => true,
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::Owner,
                'is_active' => true,
            ]);
        });

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('onboarding.index');
    }
}
