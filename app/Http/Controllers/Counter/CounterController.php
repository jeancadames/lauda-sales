<?php

namespace App\Http\Controllers\Counter;

use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\Pos\CounterOrderService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CounterController extends Controller
{
    public function __construct(protected CounterOrderService $service) {}

    /**
     * Pantalla principal del mostrador: nueva orden.
     */
    public function index(Request $request): Response
    {
        $this->authorize('createCounter', Sale::class);

        $tenant = TenantContext::current();

        return Inertia::render('counter/Index', [
            'tenant_info' => [
                'currency' => $tenant?->currency ?? 'DOP',
                'tax_rate' => (float) ($tenant?->tax_rate ?? 0),
            ],
        ]);
    }

    /**
     * Reutilizamos las búsquedas del POS (productos y clientes).
     */
    public function searchProducts(Request $request): JsonResponse
    {
        $this->authorize('createCounter', Sale::class);

        $q = trim((string) $request->query('q', ''));
        $limit = min(20, max(1, (int) $request->query('limit', 10)));

        $products = \App\Models\Product::query()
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
            ->map(fn ($p) => [
                'id' => $p->id,
                'external_code' => $p->external_code,
                'name' => $p->name,
                'stock' => (float) $p->stock,
                'price' => (float) $p->price,
            ]);

        return response()->json(['products' => $products]);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $this->authorize('createCounter', Sale::class);

        $q = trim((string) $request->query('q', ''));
        $limit = min(20, max(1, (int) $request->query('limit', 10)));

        $customers = \App\Models\Customer::query()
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
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'tax_id' => $c->tax_id,
                'phone' => $c->phone,
            ]);

        return response()->json(['customers' => $customers]);
    }

    /**
     * Crea una nueva orden pendiente de cobro.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('createCounter', Sale::class);

        $validated = $this->validatePayload($request);

        try {
            $sale = $this->service->create($request->user(), $validated);
        } catch (\DomainException $e) {
            return back()->withErrors(['cart' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('counter.orders')
            ->with('success', "Orden {$sale->invoice_number} enviada a caja.");
    }

    /**
     * Pantalla de edición de una orden pendiente.
     */
    public function edit(Sale $sale): Response
    {
        $this->authorize('updateCounter', $sale);

        $sale->load(['items', 'customer:id,name,tax_id,phone']);
        $tenant = TenantContext::current();

        return Inertia::render('counter/Edit', [
            'sale' => $this->serializeForEdit($sale),
            'tenant_info' => [
                'currency' => $tenant?->currency ?? 'DOP',
                'tax_rate' => (float) ($tenant?->tax_rate ?? 0),
            ],
        ]);
    }

    public function update(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorize('updateCounter', $sale);

        $validated = $this->validatePayload($request);

        try {
            $this->service->update($sale, $validated);
        } catch (\DomainException $e) {
            return back()->withErrors(['cart' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('counter.orders')
            ->with('success', "Orden {$sale->invoice_number} actualizada.");
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        $this->authorize('cancelCounter', $sale);

        try {
            $this->service->cancel($sale);
        } catch (\DomainException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()
            ->route('counter.orders')
            ->with('success', "Orden {$sale->invoice_number} cancelada.");
    }

    /**
     * Historial del clerk: sus propias órdenes.
     * Owner/admin ven todas las del tenant.
     */
    public function orders(Request $request): Response
    {
        $this->authorize('createCounter', Sale::class);

        $user = $request->user();
        $isPrivileged = $user->isPrivileged();

        $status = (string) $request->query('status', '');

        $orders = Sale::query()
            ->where('mode', 'counter')
            ->when(! $isPrivileged, fn ($q) => $q->where('user_id', $user->id))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->with(['user:id,name', 'cashier:id,name'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Sale $s) => [
                'id' => $s->id,
                'invoice_number' => $s->invoice_number,
                'status' => $s->status?->value,
                'status_label' => $s->status?->label(),
                'customer_name' => $s->customer_name,
                'total' => (float) $s->total,
                'user_name' => $s->user?->name,
                'cashier_name' => $s->cashier?->name,
                'created_at' => $s->created_at?->toIso8601String(),
                'paid_at' => $s->paid_at?->toIso8601String(),
                'can_edit' => $s->status === SaleStatus::PendingPayment
                    && ($isPrivileged || $s->user_id === $user->id),
            ]);

        return Inertia::render('counter/Orders', [
            'orders' => $orders,
            'filters' => ['status' => $status],
            'is_privileged' => $isPrivileged,
        ]);
    }

    protected function validatePayload(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_tax_id' => ['nullable', 'string', 'max:50'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    protected function serializeForEdit(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'customer_id' => $sale->customer_id,
            'customer_name' => $sale->customer_name,
            'customer_tax_id' => $sale->customer_tax_id,
            'customer' => $sale->customer ? [
                'id' => $sale->customer->id,
                'name' => $sale->customer->name,
                'tax_id' => $sale->customer->tax_id,
                'phone' => $sale->customer->phone,
            ] : null,
            'notes' => $sale->notes,
            'items' => $sale->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'code' => $i->product_code,
                'name' => $i->product_name,
                'quantity' => (float) $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'discount' => (float) $i->line_discount,
                'stock' => $i->product?->stock ? (float) $i->product->stock : 0,
            ]),
        ];
    }

    protected function authorize(string $ability, $arguments): void
    {
        if (! \Illuminate\Support\Facades\Gate::allows($ability, $arguments)) {
            abort(403);
        }
    }
}
