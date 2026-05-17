<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\Pos\CashierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashierController extends Controller
{
    public function __construct(protected CashierService $service) {}

    /**
     * Cola de órdenes pendientes de cobro + búsqueda.
     */
    public function queue(Request $request): Response
    {
        $this->authorize('viewQueue', Sale::class);

        $search = trim((string) $request->query('q', ''));

        $orders = Sale::query()
            ->where('mode', 'counter')
            ->where('status', SaleStatus::PendingPayment->value)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('invoice_number', 'like', "%{$search}%")
                       ->orWhere('customer_name', 'like', "%{$search}%")
                       ->orWhere('customer_tax_id', 'like', "%{$search}%");
                });
            })
            ->with(['user:id,name'])
            ->orderBy('created_at') // los más viejos primero (FIFO)
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Sale $s) => [
                'id' => $s->id,
                'invoice_number' => $s->invoice_number,
                'customer_name' => $s->customer_name,
                'customer_tax_id' => $s->customer_tax_id,
                'total' => (float) $s->total,
                'user_name' => $s->user?->name,
                'created_at' => $s->created_at?->toIso8601String(),
                'items_count' => $s->items()->count(),
            ]);

        return Inertia::render('cashier/Queue', [
            'orders' => $orders,
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Pantalla de cobro de una orden específica.
     */
    public function pay(Sale $sale): Response|RedirectResponse
    {
        $this->authorize('cashCounter', $sale);

        $sale->load(['items', 'user:id,name', 'customer:id,name,tax_id']);

        return Inertia::render('cashier/Pay', [
            'sale' => [
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'customer_name' => $sale->customer_name,
                'customer_tax_id' => $sale->customer_tax_id,
                'subtotal' => (float) $sale->subtotal,
                'discount_total' => (float) $sale->discount_total,
                'tax_total' => (float) $sale->tax_total,
                'total' => (float) $sale->total,
                'user_name' => $sale->user?->name,
                'created_at' => $sale->created_at?->toIso8601String(),
                'notes' => $sale->notes,
                'items' => $sale->items->map(fn ($i) => [
                    'id' => $i->id,
                    'product_code' => $i->product_code,
                    'product_name' => $i->product_name,
                    'quantity' => (float) $i->quantity,
                    'unit_price' => (float) $i->unit_price,
                    'line_discount' => (float) $i->line_discount,
                    'line_total' => (float) $i->line_total,
                ]),
            ],
            'payment_methods' => PaymentMethod::options(),
        ]);
    }

    /**
     * Procesa el cobro.
     */
    public function complete(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorize('cashCounter', $sale);

        $validated = $request->validate([
            'paid_cash' => ['nullable', 'numeric', 'min:0'],
            'paid_card' => ['nullable', 'numeric', 'min:0'],
            'paid_transfer' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $paid = $this->service->payOrder($sale, $request->user(), $validated);
        } catch (\DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('sales.show', $paid->id)
            ->with('success', "Factura {$paid->invoice_number} emitida.");
    }

    protected function authorize(string $ability, $arguments): void
    {
        if (! \Illuminate\Support\Facades\Gate::allows($ability, $arguments)) {
            abort(403);
        }
    }
}
