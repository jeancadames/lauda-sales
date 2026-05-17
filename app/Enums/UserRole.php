<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Seller = 'seller';     // POS directo: factura y cobra
    case Clerk = 'clerk';       // Mostrador: solo crea órdenes
    case Cashier = 'cashier';   // Caja: solo cobra órdenes

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propietario',
            self::Admin => 'Administrador',
            self::Seller => 'Vendedor (POS)',
            self::Clerk => 'Facturador (Mostrador)',
            self::Cashier => 'Cajero',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => 'Dueño de la empresa. Control total. Único e intransferible.',
            self::Admin => 'Administra usuarios, inventario, clientes, proveedores y reportes.',
            self::Seller => 'Opera el punto de venta directo: factura y cobra en una sola operación.',
            self::Clerk => 'Mostrador: crea órdenes que pasan a caja para cobro.',
            self::Cashier => 'Caja: cobra las órdenes creadas por los facturadores.',
        };
    }

    public static function selectable(): array
    {
        // Roles asignables por un admin/owner desde el panel de usuarios.
        // Owner no es asignable: se crea automáticamente al registrar la empresa.
        return [
            self::Admin,
            self::Seller,
            self::Clerk,
            self::Cashier,
        ];
    }

    public function isPrivileged(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canSellDirectly(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Seller], true);
    }

    public function canCreateCounterOrder(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Clerk], true);
    }

    public function canCashCounterOrder(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Cashier], true);
    }
}
