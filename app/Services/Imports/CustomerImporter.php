<?php

namespace App\Services\Imports;

use App\Models\Customer;

class CustomerImporter extends AbstractImporter
{
    public function type(): string
    {
        return 'customers';
    }

    protected function rowRules(): array
    {
        return [
            'codigo' => ['nullable', 'string', 'max:255'],
            'nombre' => ['required', 'string', 'max:255'],
            'rnc_cedula' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'ciudad' => ['nullable', 'string', 'max:120'],
        ];
    }

    protected function normalizeRow(array $rawRow): array
    {
        return [
            'codigo' => trim((string) ($rawRow['codigo'] ?? '')),
            'nombre' => trim((string) ($rawRow['nombre'] ?? '')),
            'rnc_cedula' => trim((string) ($rawRow['rnc_cedula'] ?? '')),
            'email' => trim((string) ($rawRow['email'] ?? '')),
            'telefono' => trim((string) ($rawRow['telefono'] ?? '')),
            'direccion' => trim((string) ($rawRow['direccion'] ?? '')),
            'ciudad' => trim((string) ($rawRow['ciudad'] ?? '')),
        ];
    }

    protected function importRow(array $row, int $tenantId): bool
    {
        $code = $row['codigo'] !== '' ? $row['codigo'] : null;

        // Si tiene código, upsert por código. Si no, siempre crea.
        if ($code !== null) {
            $existing = Customer::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('external_code', $code)
                ->first();

            if ($existing) {
                $existing->update($this->payload($row));
                return true;
            }
        }

        Customer::create(array_merge(
            ['tenant_id' => $tenantId, 'external_code' => $code, 'is_active' => true],
            $this->payload($row),
        ));

        return true;
    }

    protected function payload(array $row): array
    {
        return [
            'name' => $row['nombre'],
            'tax_id' => $row['rnc_cedula'] ?: null,
            'email' => $row['email'] ?: null,
            'phone' => $row['telefono'] ?: null,
            'address' => $row['direccion'] ?: null,
            'city' => $row['ciudad'] ?: null,
        ];
    }
}
