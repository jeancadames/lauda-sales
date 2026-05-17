<?php

namespace App\Services\Pos;

use App\Enums\BillingMode;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class CounterOrderService
{
    public function __construct(protected CartCalculator $calculator) {}

    /**
     * Crea una orden pendiente de cobro (mostrador → caja).
     * NO descuenta stock. NO asigna invoice_number definitivo.
     */
    public function create(User $user, array $payload): Sale
    {
        $tenant = TenantContext::current();
        if (! $tenant) {
            throw new \RuntimeException('Tenant no resuelto.');
        }

        $lines = $payload['lines'] ?? [];
        if (count($lines) === 0) {
            throw new \DomainException('La orden está vacía.');
        }

        $computed = $this->calculator->compute($lines, (float) $tenant->tax_rate, $tenant->id);
        $totals = $computed['totals'];

        [$customerId, $customerName, $customerTaxId] = $this->resolveCustomer($tenant->id, $payload);

        return DB::transaction(function () use (
            $tenant,
            $user,
            $computed,
            $totals,
            $customerId,
            $customerName,
            $customerTaxId,
            $payload,
        ) {
            // Crear la venta con número temporal (lo reemplazamos al cobrar)
            $sale = Sale::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'cashier_id' => null, // aún no asignado
                'customer_id' => $customerId,
                'invoice_number' => $this->tempNumber(),
                'customer_name' => $customerName,
                'customer_tax_id' => $customerTaxId,
                'mode' => BillingMode::Counter->value,
                'status' => SaleStatus::PendingPayment->value,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'tax_total' => $totals['tax_total'],
                'total' => $totals['total'],
                'payment_method' => null,
                'paid_cash' => 0,
                'paid_card' => 0,
                'paid_transfer' => 0,
                'change_due' => 0,
                'invoice_template' => $tenant->invoice_template?->value ?? 'standard',
                'notes' => $payload['notes'] ?? null,
                'paid_at' => null,
            ]);

            // Como el invoice_number temporal usa el id, lo actualizamos al ID real
            $sale->invoice_number = 'T-'.str_pad((string) $sale->id, 8, '0', STR_PAD_LEFT);
            $sale->save();

            foreach ($computed['items'] as $item) {
                SaleItem::create(array_merge(['sale_id' => $sale->id, 'tenant_id' => $tenant->id], $item));
            }

            return $sale->fresh(['items']);
        });
    }

    /**
     * Actualiza una orden pendiente (solo si sigue en pending_payment).
     */
    public function update(Sale $sale, array $payload): Sale
    {
        if ($sale->status !== SaleStatus::PendingPayment) {
            throw new \DomainException('Solo se pueden modificar órdenes pendientes de cobro.');
        }

        $tenant = TenantContext::current();
        if (! $tenant || $tenant->id !== $sale->tenant_id) {
            throw new \RuntimeException('Tenant no coincide con la orden.');
        }

        $lines = $payload['lines'] ?? [];
        if (count($lines) === 0) {
            throw new \DomainException('La orden está vacía.');
        }

        $computed = $this->calculator->compute($lines, (float) $tenant->tax_rate, $tenant->id);
        $totals = $computed['totals'];

        [$customerId, $customerName, $customerTaxId] = $this->resolveCustomer($tenant->id, $payload);

        return DB::transaction(function () use (
            $sale,
            $tenant,
            $computed,
            $totals,
            $customerId,
            $customerName,
            $customerTaxId,
            $payload,
        ) {
            $sale->update([
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'customer_tax_id' => $customerTaxId,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'tax_total' => $totals['tax_total'],
                'total' => $totals['total'],
                'notes' => $payload['notes'] ?? null,
            ]);

            // Reemplazar items
            SaleItem::where('sale_id', $sale->id)->delete();
            foreach ($computed['items'] as $item) {
                SaleItem::create(array_merge(['sale_id' => $sale->id, 'tenant_id' => $tenant->id], $item));
            }

            return $sale->fresh(['items']);
        });
    }

    /**
     * Cancela una orden pendiente.
     */
    public function cancel(Sale $sale): Sale
    {
        if ($sale->status !== SaleStatus::PendingPayment) {
            throw new \DomainException('Solo se pueden cancelar órdenes pendientes.');
        }

        $sale->update(['status' => SaleStatus::Cancelled->value]);
        return $sale->fresh();
    }

    protected function resolveCustomer(int $tenantId, array $payload): array
    {
        $customerId = $payload['customer_id'] ?? null;
        $customerName = trim((string) ($payload['customer_name'] ?? '')) ?: 'Consumidor Final';
        $customerTaxId = trim((string) ($payload['customer_tax_id'] ?? '')) ?: null;

        if ($customerId) {
            $customer = Customer::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('id', $customerId)
                ->first();
            if (! $customer) {
                throw new \DomainException('Cliente no encontrado.');
            }
            $customerName = $customer->name;
            $customerTaxId = $customer->tax_id ?? $customerTaxId;
        }

        return [$customerId, $customerName, $customerTaxId];
    }

    protected function tempNumber(): string
    {
        // Placeholder; se reemplaza inmediatamente con T-{id} después del insert.
        return 'T-PENDING-'.uniqid();
    }
}
