<?php

namespace App\Services\Imports;

class ImporterFactory
{
    public static function make(string $type): AbstractImporter
    {
        return match ($type) {
            'products' => new ProductImporter(),
            'customers' => new CustomerImporter(),
            'suppliers' => new SupplierImporter(),
            default => throw new \InvalidArgumentException("Tipo de importación desconocido: {$type}"),
        };
    }
}
