<?php

namespace App\Services\Imports;

use App\Models\Product;
use Illuminate\Support\Str;

class ProductImporter extends AbstractImporter
{
    public function type(): string
    {
        return 'products';
    }

    protected function rowRules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:255'],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'existencia' => ['nullable', 'numeric', 'min:0'],
            'ultimo_costo' => ['nullable', 'numeric', 'min:0'],
            'precio' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function normalizeRow(array $rawRow): array
    {
        return [
            'codigo' => trim((string) ($rawRow['codigo'] ?? '')),
            'nombre' => trim((string) ($rawRow['nombre'] ?? '')),
            'descripcion' => trim((string) ($rawRow['descripcion'] ?? '')),
            'existencia' => $this->asDecimal($rawRow['existencia'] ?? null, 0),
            'ultimo_costo' => $this->asDecimal($rawRow['ultimo_costo'] ?? null, 0),
            'precio' => $this->asDecimal($rawRow['precio'] ?? null, 0),
        ];
    }

    protected function importRow(array $row, int $tenantId): bool
    {
        // Upsert por external_code dentro del tenant.
        $existing = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('external_code', $row['codigo'])
            ->first();

        if ($existing) {
            $existing->update([
                'name' => $row['nombre'],
                'description' => $row['descripcion'] ?: null,
                'stock' => $row['existencia'],
                'last_cost' => $row['ultimo_costo'],
                'price' => $row['precio'],
            ]);
            return true;
        }

        Product::create([
            'tenant_id' => $tenantId,
            'internal_code' => (string) Str::ulid(),
            'external_code' => $row['codigo'],
            'name' => $row['nombre'],
            'description' => $row['descripcion'] ?: null,
            'stock' => $row['existencia'],
            'last_cost' => $row['ultimo_costo'],
            'price' => $row['precio'],
            'is_active' => true,
        ]);

        return true;
    }
}
