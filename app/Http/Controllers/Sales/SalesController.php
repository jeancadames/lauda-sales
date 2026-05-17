<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Sale::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $sales = Sale::query()
            ->with(['user:id,name', 'customer:id,name'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('invoice_number', 'like', "%{$search}%")
                       ->orWhere('customer_name', 'like', "%{$search}%")
                       ->orWhere('customer_tax_id', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($from !== '', fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Sale $s) => [
                'id' => $s->id,
                'invoice_number' => $s->invoice_number,
                'created_at' => $s->created_at?->toIso8601String(),
                'paid_at' => $s->paid_at?->toIso8601String(),
                'customer_name' => $s->customer_name,
                'total' => (float) $s->total,
                'status' => $s->status?->value,
                'status_label' => $s->status?->label(),
                'payment_method' => $s->payment_method?->value,
                'payment_method_label' => $s->payment_method?->label(),
                'user_name' => $s->user?->name,
            ]);

        return Inertia::render('sales/Index', [
            'sales' => $sales,
            'filters' => compact('search', 'status', 'from', 'to'),
            'statuses' => array_map(
                fn (SaleStatus $s) => ['value' => $s->value, 'label' => $s->label()],
                SaleStatus::cases(),
            ),
        ]);
    }

    public function show(Sale $sale)
    {
        $this->authorize('view', $sale);

        $sale->load(['items', 'user:id,name', 'cashier:id,name', 'customer:id,name,tax_id']);

        return Inertia::render('sales/Show', [
            'sale' => $this->serialize($sale),
        ]);
    }

    /**
     * Genera el PDF de la factura usando la plantilla aplicada en la venta.
     */
    public function pdf(Sale $sale): Response
    {
        $this->authorize('view', $sale);

        $sale->load('items');
        $tenant = TenantContext::current();

        $template = $sale->invoice_template?->value ?? 'standard';
        $view = $template === 'supermarket'
            ? 'invoices.supermarket'
            : 'invoices.standard';

        $paperConfig = $template === 'supermarket'
            ? ['paper' => [0, 0, 226.77, 800], 'orientation' => 'portrait'] // 80mm = 226.77pt; alto generoso
            : ['paper' => 'letter', 'orientation' => 'portrait'];

        $pdf = Pdf::loadView($view, [
            'sale' => $sale,
            'tenant' => $tenant,
        ])->setPaper($paperConfig['paper'], $paperConfig['orientation']);

        $filename = "factura-{$sale->invoice_number}.pdf";

        return $pdf->stream($filename);
    }

    protected function serialize(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'created_at' => $sale->created_at?->toIso8601String(),
            'paid_at' => $sale->paid_at?->toIso8601String(),
            'customer_name' => $sale->customer_name,
            'customer_tax_id' => $sale->customer_tax_id,
            'mode' => $sale->mode,
            'status' => $sale->status?->value,
            'status_label' => $sale->status?->label(),
            'subtotal' => (float) $sale->subtotal,
            'discount_total' => (float) $sale->discount_total,
            'tax_total' => (float) $sale->tax_total,
            'total' => (float) $sale->total,
            'payment_method' => $sale->payment_method?->value,
            'payment_method_label' => $sale->payment_method?->label(),
            'paid_cash' => (float) $sale->paid_cash,
            'paid_card' => (float) $sale->paid_card,
            'paid_transfer' => (float) $sale->paid_transfer,
            'change_due' => (float) $sale->change_due,
            'invoice_template' => $sale->invoice_template?->value,
            'notes' => $sale->notes,
            'user_name' => $sale->user?->name,
            'cashier_name' => $sale->cashier?->name,
            'items' => $sale->items->map(fn ($i) => [
                'id' => $i->id,
                'product_code' => $i->product_code,
                'product_name' => $i->product_name,
                'quantity' => (float) $i->quantity,
                'unit_price' => (float) $i->unit_price,
                'line_discount' => (float) $i->line_discount,
                'line_subtotal' => (float) $i->line_subtotal,
                'line_tax' => (float) $i->line_tax,
                'line_total' => (float) $i->line_total,
                'tax_rate' => (float) $i->tax_rate,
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
