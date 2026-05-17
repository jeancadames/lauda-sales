<?php

namespace App\Services\Pos;

use App\Enums\BillingMode;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        protected CartCalculator $calculator,
        protected InvoiceNumberGenerator $numberGenerator,
    ) {}

    /**
     * Crea y cobra una venta en POS directo, todo en una transacción.
     *
     * @param  array  $payload
     * Estructura esperada:
     *   [
     *     'customer_id' => int|null,
     *     'customer_name' => string|null,
     *     'customer_tax_id' => string|null,
     *     'lines' => [ ['product_id'=>int, 'quantity'=>float, 'discount'=>float], ... ],
     *     'paid_cash' => float,
     *     'paid_card' => float,
     *     'paid_transfer' => float,
     *     'notes' => string|null,
     *   ]
     */
    public function createDirect(User $user, array $payload): Sale
    {
        $tenant = TenantContext::current();
        if (! $tenant) {
            throw new \RuntimeException('Tenant no resuelto.');
        }

        $lines = $payload['lines'] ?? [];
        if (count($lines) === 0) {
            throw new \DomainException('El carrito está vacío.');
        }

        // Calcular antes de tocar BD
        $computed = $this->calculator->compute($lines, (float) $tenant->tax_rate, $tenant->id);
        $totals = $computed['totals'];

        // Validar pagos
        $paidCash = round((float) ($payload['paid_cash'] ?? 0), 2);
        $paidCard = round((float) ($payload['paid_card'] ?? 0), 2);
        $paidTransfer = round((float) ($payload['paid_transfer'] ?? 0), 2);
        $totalPaid = $paidCash + $paidCard + $paidTransfer;

        if ($totalPaid + 0.01 < $totals['total']) {
            throw new \DomainException(sprintf(
                'El total pagado (%.2f) es menor al total de la venta (%.2f).',
                $totalPaid,
                $totals['total'],
            ));
        }

        // El vuelto solo aplica al efectivo. Tarjeta/transferencia deben coincidir exactos.
        $cashRequired = max(0, $totals['total'] - $paidCard - $paidTransfer);
        $changeDue = max(0, $paidCash - $cashRequired);

        // Determinar método de pago resultante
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

        // Resolver cliente
        $customerId = $payload['customer_id'] ?? null;
        $customerName = trim((string) ($payload['customer_name'] ?? '')) ?: 'Consumidor Final';
        $customerTaxId = trim((string) ($payload['customer_tax_id'] ?? '')) ?: null;

        if ($customerId) {
            $customer = Customer::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('id', $customerId)
                ->first();
            if (! $customer) {
                throw new \DomainException('Cliente no encontrado.');
            }
            $customerName = $customer->name;
            $customerTaxId = $customer->tax_id ?? $customerTaxId;
        }

        // Transacción: stock + numeración + venta
        return DB::transaction(function () use (
            $tenant,
            $user,
            $computed,
            $totals,
            $customerId,
            $customerName,
            $customerTaxId,
            $method,
            $paidCash,
            $paidCard,
            $paidTransfer,
            $changeDue,
            $payload,
        ) {
            // Lock + descuento de stock
            foreach ($computed['items'] as $item) {
                $product = Product::withoutGlobalScopes()
                    ->where('id', $item['product_id'])
                    ->where('tenant_id', $tenant->id)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    throw new \DomainException("Producto desaparecido: {$item['product_name']}");
                }

                // Política: permitir stock negativo (servicios o productos no stockeables podrían entrar)
                // pero avisar si pasa a negativo. Por ahora descontamos sin bloquear.
                $product->stock = (float) $product->stock - (float) $item['quantity'];
                $product->save();
            }

            $invoiceNumber = $this->numberGenerator->next($tenant->id);

            $sale = Sale::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'cashier_id' => $user->id,
                'customer_id' => $customerId,
                'invoice_number' => $invoiceNumber,
                'customer_name' => $customerName,
                'customer_tax_id' => $customerTaxId,
                'mode' => BillingMode::Direct->value,
                'status' => SaleStatus::Paid->value,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'tax_total' => $totals['tax_total'],
                'total' => $totals['total'],
                'payment_method' => $method->value,
                'paid_cash' => $paidCash,
                'paid_card' => $paidCard,
                'paid_transfer' => $paidTransfer,
                'change_due' => $changeDue,
                'invoice_template' => $tenant->invoice_template?->value ?? 'standard',
                'notes' => $payload['notes'] ?? null,
                'paid_at' => now(),
            ]);

            foreach ($computed['items'] as $item) {
                SaleItem::create(array_merge(['sale_id' => $sale->id, 'tenant_id' => $tenant->id], $item));
            }

            return $sale->fresh(['items']);
        });
    }
}
