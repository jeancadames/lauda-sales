<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';                       // En POS, aún no cobrada
    case PendingPayment = 'pending_payment';    // Mostrador→Caja: clerk creó, falta cajero
    case Paid = 'paid';                         // Cobrada
    case Cancelled = 'cancelled';               // Anulada

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::PendingPayment => 'Pendiente de cobro',
            self::Paid => 'Pagada',
            self::Cancelled => 'Anulada',
        };
    }
}
