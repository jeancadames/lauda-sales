<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Supplier::class);

        $search = trim((string) $request->query('q', ''));

        $suppliers = Supplier::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('name', 'like', "%{$search}%")
                       ->orWhere('tax_id', 'like', "%{$search}%")
                       ->orWhere('external_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Supplier $s) => [
                'id' => $s->id,
                'external_code' => $s->external_code,
                'name' => $s->name,
                'tax_id' => $s->tax_id,
                'contact_name' => $s->contact_name,
                'email' => $s->email,
                'phone' => $s->phone,
                'address' => $s->address,
                'city' => $s->city,
                'is_active' => $s->is_active,
            ]);

        return Inertia::render('suppliers/Index', [
            'suppliers' => $suppliers,
            'filters' => ['q' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Supplier::class);

        $validated = $request->validate([
            'external_code' => [
                'nullable', 'string', 'max:255',
                Rule::unique('suppliers', 'external_code')
                    ->where('tenant_id', $request->user()->tenant_id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'is_active' => ['required', 'boolean'],
        ]);

        Supplier::create($validated);
        return back()->with('success', 'Proveedor creado.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);

        $validated = $request->validate([
            'external_code' => [
                'nullable', 'string', 'max:255',
                Rule::unique('suppliers', 'external_code')
                    ->where('tenant_id', $request->user()->tenant_id)
                    ->ignore($supplier->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'is_active' => ['required', 'boolean'],
        ]);

        $supplier->update($validated);
        return back()->with('success', 'Proveedor actualizado.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('delete', $supplier);
        $supplier->delete();
        return back()->with('success', 'Proveedor eliminado.');
    }

    protected function authorize(string $ability, $arguments): void
    {
        if (! \Illuminate\Support\Facades\Gate::allows($ability, $arguments)) {
            abort(403);
        }
    }
}
