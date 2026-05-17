<?php

namespace App\Support;

class ImportTemplate
{
    public const TYPES = ['products', 'customers', 'suppliers'];

    public static function definition(string $type): array
    {
        return match ($type) {
            'products' => [
                'label' => 'Productos / Inventario',
                'filename' => 'plantilla-productos.csv',
                'headers' => ['codigo', 'nombre', 'descripcion', 'existencia', 'ultimo_costo', 'precio'],
                'help' => [
                    'codigo' => 'Tu código/SKU. Debe ser único en tu inventario.',
                    'nombre' => 'Nombre del producto (obligatorio).',
                    'descripcion' => 'Descripción opcional.',
                    'existencia' => 'Cantidad disponible. Acepta decimales.',
                    'ultimo_costo' => 'Último costo de adquisición.',
                    'precio' => 'Precio de venta al público.',
                ],
                'samples' => [
                    ['SKU-001', 'Coca Cola 600ml', 'Botella plástica', '120', '35.00', '60.00'],
                    ['SKU-002', 'Pan de Sandwich', 'Bolsa 20 rebanadas', '45', '120.00', '180.00'],
                    ['SKU-003', 'Jabón Líquido 1L', '', '30', '95.00', '160.00'],
                ],
                'required' => ['codigo', 'nombre'],
            ],

            'customers' => [
                'label' => 'Clientes',
                'filename' => 'plantilla-clientes.csv',
                'headers' => ['codigo', 'nombre', 'rnc_cedula', 'email', 'telefono', 'direccion', 'ciudad'],
                'help' => [
                    'codigo' => 'Código interno del cliente. Opcional pero único si se llena.',
                    'nombre' => 'Nombre o razón social (obligatorio).',
                    'rnc_cedula' => 'RNC / cédula / RFC.',
                    'email' => 'Correo electrónico.',
                    'telefono' => 'Teléfono de contacto.',
                    'direccion' => 'Dirección.',
                    'ciudad' => 'Ciudad.',
                ],
                'samples' => [
                    ['CLI-001', 'Juan Pérez', '40212345678', 'juan@example.com', '809-555-0101', 'Calle Falsa 123', 'Santo Domingo'],
                    ['CLI-002', 'Distribuidora La Estrella SRL', '101234567', 'ventas@estrella.do', '809-555-0202', 'Av. Independencia 50', 'Santiago'],
                ],
                'required' => ['nombre'],
            ],

            'suppliers' => [
                'label' => 'Proveedores',
                'filename' => 'plantilla-proveedores.csv',
                'headers' => ['codigo', 'nombre', 'rnc', 'contacto', 'email', 'telefono', 'direccion', 'ciudad'],
                'help' => [
                    'codigo' => 'Código interno del proveedor. Opcional pero único.',
                    'nombre' => 'Nombre o razón social (obligatorio).',
                    'rnc' => 'RNC / tax ID.',
                    'contacto' => 'Nombre del contacto.',
                    'email' => 'Correo del contacto.',
                    'telefono' => 'Teléfono.',
                    'direccion' => 'Dirección.',
                    'ciudad' => 'Ciudad.',
                ],
                'samples' => [
                    ['SUP-001', 'Cervecería Nacional', '101000111', 'Ana López', 'compras@cn.do', '809-555-0301', 'Zona Industrial', 'Santo Domingo'],
                    ['SUP-002', 'Distribuidora Andina', '101000222', 'Pedro Sánchez', 'andina@example.com', '809-555-0302', 'Km 10 Autopista', 'Santiago'],
                ],
                'required' => ['nombre'],
            ],

            default => throw new \InvalidArgumentException("Tipo de plantilla desconocido: {$type}"),
        };
    }

    public static function all(): array
    {
        return array_map(
            fn (string $type) => array_merge(['type' => $type], self::definition($type)),
            self::TYPES,
        );
    }

    public static function isValid(string $type): bool
    {
        return in_array($type, self::TYPES, true);
    }
}
