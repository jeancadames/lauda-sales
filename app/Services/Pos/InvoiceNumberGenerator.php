<?php

namespace App\Services\Pos;

use App\Models\InvoiceSequence;
use Illuminate\Support\Facades\DB;

class InvoiceNumberGenerator
{
    /**
     * Genera el siguiente número de factura para el tenant.
     * Thread-safe: usa lockForUpdate dentro de una transacción.
     *
     * Formato: {series}-{8 dígitos}, ej. A001-00000001
     */
    public function next(int $tenantId, string $series = 'A001'): string
    {
        return DB::transaction(function () use ($tenantId, $series) {
            $seq = InvoiceSequence::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('series', $series)
                ->lockForUpdate()
                ->first();

            if (! $seq) {
                $seq = InvoiceSequence::create([
                    'tenant_id' => $tenantId,
                    'series' => $series,
                    'last_number' => 0,
                ]);
            }

            $seq->last_number = $seq->last_number + 1;
            $seq->save();

            return sprintf('%s-%08d', $seq->series, $seq->last_number);
        });
    }
}
