<?php

namespace App\Services\Pos;

use App\Models\Product;

class CartCalculator
{
    /**
     * Toma un array de líneas crudas del POS y devuelve un breakdown calculado:
     * - Cada línea con sus totales (subtotal, tax, total)
     * - Totales del carrito
     *
     * Entrada esperada por línea:
     *   ['product_id' => int, 'quantity' => float, 'discount' => float]
     *
     * Aplica el ITBIS del tenant a todas las líneas (lo recibe como parámetro).
     */
    public function compute(array $lines, float $taxRate, int $tenantId): array
    {
        $items = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;

        foreach ($lines as $i => $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $quantity = max(0, (float) ($line['quantity'] ?? 0));
            $discount = max(0, (float) ($line['discount'] ?? 0));

            $product = Product::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('id', $productId)
                ->first();

            if (! $product) {
                throw new \DomainException("Producto no encontrado en la línea #".($i + 1));
            }

            if ($quantity <= 0) {
                throw new \DomainException("La cantidad debe ser mayor a 0 (línea #".($i + 1).")");
            }

            $unitPrice = (float) $product->price;
            $unitCost = (float) $product->last_cost;

            $lineGross = $unitPrice * $quantity;
            $lineDiscount = min($discount, $lineGross); // no permitir descuento mayor al bruto
            $lineSubtotal = $lineGross - $lineDiscount;
            $lineTax = round($lineSubtotal * ($taxRate / 100), 2);
            $lineTotal = $lineSubtotal + $lineTax;

            $items[] = [
                'product_id' => $product->id,
                'product_code' => $product->external_code,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => round($unitPrice, 2),
                'unit_cost' => round($unitCost, 2),
                'line_discount' => round($lineDiscount, 2),
                'line_subtotal' => round($lineSubtotal, 2),
                'line_tax' => $lineTax,
                'line_total' => round($lineTotal, 2),
                'tax_rate' => round($taxRate, 2),
            ];

            $subtotal += $lineSubtotal;
            $discountTotal += $lineDiscount;
            $taxTotal += $lineTax;
        }

        $total = $subtotal + $taxTotal;

        return [
            'items' => $items,
            'totals' => [
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'tax_total' => round($taxTotal, 2),
                'total' => round($total, 2),
            ],
        ];
    }
}
