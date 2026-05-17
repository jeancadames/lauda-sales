<?php

namespace App\Enums;

enum BillingMode: string
{
    case Direct = 'direct';       // POS directo: factura y cobra el mismo usuario
    case Counter = 'counter';     // Mostrador → Caja: facturador crea, cajero cobra

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Punto de Venta Directo',
            self::Counter => 'Mostrador a Caja',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Direct => 'Un mismo usuario factura y cobra. Ideal para tiendas pequeñas.',
            self::Counter => 'El facturador crea la orden y la envía a caja. El cajero cobra. Ideal para supermercados.',
        };
    }

    public static function options(): array
    {
        return array_map(
            fn (self $c) => ['value' => $c->value, 'label' => $c->label(), 'description' => $c->description()],
            self::cases(),
        );
    }
}
