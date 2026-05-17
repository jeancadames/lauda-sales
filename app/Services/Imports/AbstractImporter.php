<?php

namespace App\Services\Imports;

use App\Models\ImportJob;
use App\Models\User;
use App\Support\CsvReader;
use App\Support\ImportTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

abstract class AbstractImporter
{
    abstract public function type(): string;

    /**
     * Reglas de validación aplicadas a cada fila ya normalizada.
     *
     * @return array<string, array<int, string>>
     */
    abstract protected function rowRules(): array;

    /**
     * Inserta una fila válida en la DB. Devuelve true si insertó, false si era duplicado/skip.
     */
    abstract protected function importRow(array $row, int $tenantId): bool;

    /**
     * Normaliza los headers del CSV a las claves esperadas internamente (acepta variaciones).
     */
    abstract protected function normalizeRow(array $rawRow): array;

    public function run(string $storedPath, string $originalFilename, User $user): ImportJob
    {
        $tenantId = $user->tenant_id;

        $job = ImportJob::create([
            'tenant_id' => $tenantId,
            'user_id' => $user->id,
            'type' => $this->type(),
            'status' => 'processing',
            'original_filename' => $originalFilename,
            'stored_path' => $storedPath,
        ]);

        try {
            // Usar el Storage facade para resolver la ruta correctamente
            // según el disco configurado (compatible con Laravel 11+/12 que cambió
            // storage/app/ por storage/app/private/).
            $absolutePath = \Illuminate\Support\Facades\Storage::disk('local')->path($storedPath);

            if (! is_readable($absolutePath)) {
                throw new \RuntimeException("Archivo no legible: {$absolutePath}");
            }

            $parsed = CsvReader::read($absolutePath);

            $this->assertHeadersMatch($parsed['headers']);

            $totalRows = count($parsed['rows']);
            $importedRows = 0;
            $failedRows = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($parsed['rows'] as $index => $rawRow) {
                $rowNumber = $index + 2;
                $row = $this->normalizeRow($rawRow);

                $validator = Validator::make($row, $this->rowRules());

                if ($validator->fails()) {
                    $failedRows++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'errors' => $validator->errors()->all(),
                        'data' => $row,
                    ];

                    if (count($errors) >= 50) {
                        $errors[] = ['row' => null, 'errors' => ['... y más errores. Corrige los anteriores y vuelve a intentar.'], 'data' => []];
                        break;
                    }
                    continue;
                }

                try {
                    if ($this->importRow($row, $tenantId)) {
                        $importedRows++;
                    }
                } catch (\Throwable $e) {
                    $failedRows++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'errors' => ['Error al guardar: '.$e->getMessage()],
                        'data' => $row,
                    ];
                }
            }

            DB::commit();

            $job->update([
                'status' => $failedRows > 0 && $importedRows === 0 ? 'failed' : 'completed',
                'total_rows' => $totalRows,
                'imported_rows' => $importedRows,
                'failed_rows' => $failedRows,
                'errors' => $errors,
                'processed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            $job->update([
                'status' => 'failed',
                'errors' => [['row' => null, 'errors' => [$e->getMessage()], 'data' => []]],
                'processed_at' => now(),
            ]);
        }

        return $job->fresh();
    }

    protected function assertHeadersMatch(array $headers): void
    {
        $expected = ImportTemplate::definition($this->type())['headers'];
        $missing = array_diff($expected, $headers);

        if (! empty($missing)) {
            throw new \RuntimeException(
                'El CSV no tiene las columnas esperadas. Faltan: '.implode(', ', $missing).
                '. Descarga la plantilla y úsala tal cual.'
            );
        }
    }

    protected function asDecimal(mixed $value, float $default = 0): float
    {
        if ($value === null || $value === '') {
            return $default;
        }
        // Acepta "1,234.56" o "1234.56"
        $clean = str_replace([','], [''], (string) $value);
        return is_numeric($clean) ? (float) $clean : $default;
    }
}
