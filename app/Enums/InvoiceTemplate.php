<?php

namespace App\Enums;

enum InvoiceTemplate: string
{
    case Standard = 'standard';     // Hoja normal (carta/A4)
    case Supermarket = 'supermarket'; // Ticket angosto tipo supermercado (80mm)

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Hoja Normal',
            self::Supermarket => 'Supermercado (Ticket)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Standard => 'Factura en hoja tamaño carta o A4, ideal para impresión normal o envío por email.',
            self::Supermarket => 'Ticket angosto (80mm) para impresoras térmicas de punto de venta.',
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
