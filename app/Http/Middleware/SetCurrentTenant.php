<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // Idempotente: si ya está seteado, no hace nada.
        if (TenantContext::current() !== null) {
            return $next($request);
        }

        $user = $request->user();

        if ($user && $user->tenant_id) {
            $tenant = $user->tenant;

            if (! $tenant || ! $tenant->is_active) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Tu empresa no está activa. Contacta a soporte.']);
            }

            TenantContext::set($tenant);
        }

        return $next($request);
    }
}