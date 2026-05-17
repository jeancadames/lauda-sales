<?php

namespace App\Services\Imports;

use App\Models\Supplier;

class SupplierImporter extends AbstractImporter
{
    public function type(): string
    {
        return 'suppliers';
    }

    protected function rowRules(): array
    {
        return [
            'codigo' => ['nullable', 'string', 'max:255'],
            'nombre' => ['required', 'string', 'max:255'],
            'rnc' => ['nullable', 'string', 'max:50'],
            'contacto' => ['nullable', 'string', 'max:255'],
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
            'rnc' => trim((string) ($rawRow['rnc'] ?? '')),
            'contacto' => trim((string) ($rawRow['contacto'] ?? '')),
            'email' => trim((string) ($rawRow['email'] ?? '')),
            'telefono' => trim((string) ($rawRow['telefono'] ?? '')),
            'direccion' => trim((string) ($rawRow['direccion'] ?? '')),
            'ciudad' => trim((string) ($rawRow['ciudad'] ?? '')),
        ];
    }

    protected function importRow(array $row, int $tenantId): bool
    {
        $code = $row['codigo'] !== '' ? $row['codigo'] : null;

        if ($code !== null) {
            $existing = Supplier::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('external_code', $code)
                ->first();

            if ($existing) {
                $existing->update($this->payload($row));
                return true;
            }
        }

        Supplier::create(array_merge(
            ['tenant_id' => $tenantId, 'external_code' => $code, 'is_active' => true],
            $this->payload($row),
        ));

        return true;
    }

    protected function payload(array $row): array
    {
        return [
            'name' => $row['nombre'],
            'tax_id' => $row['rnc'] ?: null,
            'contact_name' => $row['contacto'] ?: null,
            'email' => $row['email'] ?: null,
            'phone' => $row['telefono'] ?: null,
            'address' => $row['direccion'] ?: null,
            'city' => $row['ciudad'] ?: null,
        ];
    }
}
