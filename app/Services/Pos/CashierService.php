<?php

namespace App\Services\Pos;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class CashierService
{
    public function __construct(protected InvoiceNumberGenerator $numberGenerator) {}

    /**
     * Cobra una orden pendiente: valida pago, descuenta stock,
     * asigna número de factura definitivo, marca como pagada.
     */
    public function payOrder(Sale $sale, User $cashier, array $payload): Sale
    {
        if ($sale->status !== SaleStatus::PendingPayment) {
            throw new \DomainException('Esta orden ya no está pendiente de cobro.');
        }

        $tenant = TenantContext::current();
        if (! $tenant || $tenant->id !== $sale->tenant_id) {
            throw new \RuntimeException('Tenant no coincide con la orden.');
        }

        $paidCash = round((float) ($payload['paid_cash'] ?? 0), 2);
        $paidCard = round((float) ($payload['paid_card'] ?? 0), 2);
        $paidTransfer = round((float) ($payload['paid_transfer'] ?? 0), 2);
        $totalPaid = $paidCash + $paidCard + $paidTransfer;

        $total = (float) $sale->total;

        if ($totalPaid + 0.01 < $total) {
            throw new \DomainException(sprintf(
                'El total pagado (%.2f) es menor al total de la orden (%.2f).',
                $totalPaid,
                $total,
            ));
        }

        // Vuelto solo aplica al efectivo
        $cashRequired = max(0, $total - $paidCard - $paidTransfer);
        $changeDue = max(0, $paidCash - $cashRequired);

        $methodsUsed = array_filter([
            'cash' => $paidCash > 0,
            'card' => $paidCard > 0,
            'transfer' => $paidTransfer > 0,
        ]);
        if (count($methodsUsed) > 1) {
            $method = PaymentMethod::Mixed;
        } elseif (isset($methodsUsed['card'])) {
            $method = PaymentMethod::Card;
        } elseif (isset($methodsUsed['transfer'])) {
            $method = PaymentMethod::Transfer;
        } else {
            $method = PaymentMethod::Cash;
        }

        return DB::transaction(function () use (
            $sale,
            $cashier,
            $tenant,
            $paidCash,
            $paidCard,
            $paidTransfer,
            $changeDue,
            $method,
        ) {
            // Recargar items dentro de la transacción y descontar stock con lock
            $sale->load('items');

            foreach ($sale->items as $item) {
                if (! $item->product_id) {
                    continue; // producto eliminado, no descontamos
                }

                $product = Product::withoutGlobalScopes()
                    ->where('id', $item->product_id)
                    ->where('tenant_id', $tenant->id)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    continue;
                }

                $product->stock = (float) $product->stock - (float) $item->quantity;
                $product->save();
            }

            // Asignar número definitivo de factura
            $invoiceNumber = $this->numberGenerator->next($tenant->id);

            $sale->update([
                'invoice_number' => $invoiceNumber,
                'cashier_id' => $cashier->id,
                'status' => SaleStatus::Paid->value,
                'payment_method' => $method->value,
                'paid_cash' => $paidCash,
                'paid_card' => $paidCard,
                'paid_transfer' => $paidTransfer,
                'change_due' => $changeDue,
                'paid_at' => now(),
            ]);

            return $sale->fresh(['items']);
        });
    }
}
