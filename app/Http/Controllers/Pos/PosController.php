<?php

namespace App\Http\Controllers\Pos;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Pos\SaleService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function __construct(protected SaleService $sales) {}

    /**
     * Pantalla principal del POS directo.
     */
    public function index(Request $request): Response
    {
        $this->authorize('createDirect', Sale::class);

        $tenant = TenantContext::current();

        return Inertia::render('pos/Index', [
            'tenant_info' => [
                'currency' => $tenant?->currency ?? 'DOP',
                'tax_rate' => (float) ($tenant?->tax_rate ?? 0),
                'invoice_template' => $tenant?->invoice_template?->value ?? 'standard',
            ],
            'payment_methods' => PaymentMethod::options(),
        ]);
    }

    /**
     * Autocomplete de productos por código o nombre.
     */
    public function searchProducts(Request $request): JsonResponse
    {
        $this->authorize('createDirect', Sale::class);

        $q = trim((string) $request->query('q', ''));
        $limit = min(20, max(1, (int) $request->query('limit', 10)));

        $products = Product::query()
            ->where('is_active', true)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($qq) use ($q) {
                    $qq->where('external_code', 'like', "%{$q}%")
                       ->orWhere('name', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'external_code', 'name', 'stock', 'price'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'external_code' => $p->external_code,
                'name' => $p->name,
                'stock' => (float) $p->stock,
                'price' => (float) $p->price,
            ]);

        return response()->json(['products' => $products]);
    }

    /**
     * Autocomplete de clientes.
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $this->authorize('createDirect', Sale::class);

        $q = trim((string) $request->query('q', ''));
        $limit = min(20, max(1, (int) $request->query('limit', 10)));

        $customers = Customer::query()
            ->where('is_active', true)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($qq) use ($q) {
                    $qq->where('name', 'like', "%{$q}%")
                       ->orWhere('tax_id', 'like', "%{$q}%")
                       ->orWhere('external_code', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'tax_id', 'phone'])
            ->map(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'tax_id' => $c->tax_id,
                'phone' => $c->phone,
            ]);

        return response()->json(['customers' => $customers]);
    }

    /**
     * Cobra una venta directa.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $this->authorize('createDirect', Sale::class);

        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_tax_id' => ['nullable', 'string', 'max:50'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0'],
            'paid_cash' => ['nullable', 'numeric', 'min:0'],
            'paid_card' => ['nullable', 'numeric', 'min:0'],
            'paid_transfer' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $sale = $this->sales->createDirect($request->user(), $validated);
        } catch (\DomainException $e) {
            return back()->withErrors(['cart' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('sales.show', $sale->id)
            ->with('success', "Venta {$sale->invoice_number} cobrada.");
    }

    protected function authorize(string $ability, $arguments): void
    {
        if (! \Illuminate\Support\Facades\Gate::allows($ability, $arguments)) {
            abort(403);
        }
    }
}
