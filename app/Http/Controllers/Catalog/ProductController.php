<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('name', 'like', "%{$search}%")
                       ->orWhere('external_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'internal_code' => $p->internal_code,
                'external_code' => $p->external_code,
                'name' => $p->name,
                'description' => $p->description,
                'stock' => (float) $p->stock,
                'last_cost' => (float) $p->last_cost,
                'price' => (float) $p->price,
                'is_active' => $p->is_active,
            ]);

        return Inertia::render('products/Index', [
            'products' => $products,
            'filters' => ['q' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $validated = $request->validate([
            'external_code' => [
                'required', 'string', 'max:255',
                Rule::unique('products', 'external_code')
                    ->where('tenant_id', $request->user()->tenant_id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'stock' => ['required', 'numeric', 'min:0'],
            'last_cost' => ['required', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        Product::create($validated);

        return back()->with('success', 'Producto creado.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $validated = $request->validate([
            'external_code' => [
                'required', 'string', 'max:255',
                Rule::unique('products', 'external_code')
                    ->where('tenant_id', $request->user()->tenant_id)
                    ->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'stock' => ['required', 'numeric', 'min:0'],
            'last_cost' => ['required', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $product->update($validated);

        return back()->with('success', 'Producto actualizado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);
        $product->delete();
        return back()->with('success', 'Producto eliminado.');
    }

    protected function authorize(string $ability, $arguments): void
    {
        if (! \Illuminate\Support\Facades\Gate::allows($ability, $arguments)) {
            abort(403);
        }
    }
}
