<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ImportJob;
use App\Models\Product;
use App\Models\Supplier;
use App\Support\ImportTemplate;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $tenant = TenantContext::current();

        if ($tenant && $tenant->onboarded_at) {
            return redirect()->route('dashboard');
        }

        // Resumen de cargas existentes (para que el usuario sepa qué ya hizo)
        $counts = [
            'products' => Product::count(),
            'customers' => Customer::count(),
            'suppliers' => Supplier::count(),
        ];

        $recentJobs = ImportJob::query()
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (ImportJob $j) => [
                'id' => $j->id,
                'type' => $j->type,
                'type_label' => ImportTemplate::definition($j->type)['label'] ?? $j->type,
                'status' => $j->status,
                'imported_rows' => $j->imported_rows,
                'failed_rows' => $j->failed_rows,
                'errors' => $j->errors ?? [],
                'created_at' => $j->created_at?->toIso8601String(),
            ]);

        return Inertia::render('onboarding/Index', [
            'templates' => ImportTemplate::all(),
            'counts' => $counts,
            'recent_jobs' => $recentJobs,
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $tenant = TenantContext::current();

        if ($tenant && ! $tenant->onboarded_at) {
            $tenant->forceFill(['onboarded_at' => now()])->save();
        }

        return redirect()->route('dashboard')
            ->with('success', '¡Listo! Ya puedes empezar a usar Lauda Sales.');
    }

    public function skip(Request $request): RedirectResponse
    {
        return $this->complete($request);
    }
}
