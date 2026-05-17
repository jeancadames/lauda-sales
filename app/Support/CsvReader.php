<?php

namespace App\Support;

class CsvReader
{
    /**
     * Lee un archivo CSV y devuelve [headers, rows].
     * Detecta delimitador automáticamente entre `,` y `;`.
     * Elimina BOM UTF-8 si está presente.
     *
     * @return array{headers: array<int,string>, rows: array<int, array<string,string>>}
     */
    public static function read(string $path): array
    {
        if (! is_readable($path)) {
            throw new \RuntimeException("Archivo no legible: {$path}");
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException("No se pudo abrir el archivo: {$path}");
        }

        // Sniff de delimitador con la primera línea
        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);
            return ['headers' => [], 'rows' => []];
        }

        // Quitar BOM
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);

        $delimiter = (substr_count($first, ';') > substr_count($first, ',')) ? ';' : ',';

        $headers = str_getcsv(rtrim($first, "\r\n"), $delimiter);
        $headers = array_map(fn ($h) => trim((string) $h), $headers);

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            // Saltar filas completamente vacías
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }

            $row = [];
            foreach ($headers as $i => $header) {
                $row[$header] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }
            $rows[] = $row;
        }

        fclose($handle);

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * Genera contenido CSV en memoria desde headers + rows.
     *
     * @param  array<int,string>  $headers
     * @param  array<int, array<int|string, mixed>>  $rows
     */
    public static function toString(array $headers, array $rows, string $delimiter = ','): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo abrir buffer temporal.');
        }

        // BOM para que Excel detecte UTF-8
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, $headers, $delimiter);
        foreach ($rows as $row) {
            fputcsv($handle, array_values($row), $delimiter);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content === false ? '' : $content;
    }
}
