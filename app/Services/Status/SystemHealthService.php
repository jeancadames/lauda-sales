<?php

namespace App\Services\Status;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SystemHealthService
{
    /**
     * Devuelve el snapshot completo del estado del sistema.
     * Resultado cacheado 30s para evitar martillar la DB con cada hit a /status.
     *
     * @return array{
     *   overall: string,
     *   components: array<int, array{
     *     key: string, name: string, status: string,
     *     latency_ms: float|null, message: string|null
     *   }>,
     *   checked_at: string
     * }
     */
    public function snapshot(): array
    {
        return Cache::remember('status:snapshot', 30, function () {
            $components = [
                $this->checkDatabase(),
                $this->checkCache(),
                $this->checkStorage(),
                $this->checkQueue(),
                $this->checkScheduler(),
            ];

            $overall = $this->resolveOverall($components);

            return [
                'overall' => $overall,
                'components' => $components,
                'checked_at' => now()->toIso8601String(),
            ];
        });
    }

    protected function checkDatabase(): array
    {
        $start = microtime(true);
        try {
            DB::connection()->select('SELECT 1');
            $latency = round((microtime(true) - $start) * 1000, 2);

            $status = match (true) {
                $latency > 500 => 'degraded',
                $latency > 1500 => 'down',
                default => 'operational',
            };

            return [
                'key' => 'database',
                'name' => 'Base de datos',
                'status' => $status,
                'latency_ms' => $latency,
                'message' => $status === 'degraded' ? 'Latencia elevada' : null,
            ];
        } catch (\Throwable $e) {
            return [
                'key' => 'database',
                'name' => 'Base de datos',
                'status' => 'down',
                'latency_ms' => null,
                'message' => 'No se pudo conectar',
            ];
        }
    }

    protected function checkCache(): array
    {
        $start = microtime(true);
        try {
            $key = '__health:'.uniqid();
            Cache::put($key, 'ok', 5);
            $value = Cache::get($key);
            Cache::forget($key);
            $latency = round((microtime(true) - $start) * 1000, 2);

            $status = $value === 'ok' ? 'operational' : 'down';

            return [
                'key' => 'cache',
                'name' => 'Caché',
                'status' => $status,
                'latency_ms' => $latency,
                'message' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'key' => 'cache',
                'name' => 'Caché',
                'status' => 'down',
                'latency_ms' => null,
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function checkStorage(): array
    {
        $start = microtime(true);
        try {
            $disk = Storage::disk('local');
            $key = 'health/'.uniqid().'.txt';
            $disk->put($key, 'ok');
            $contents = $disk->get($key);
            $disk->delete($key);
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'key' => 'storage',
                'name' => 'Almacenamiento',
                'status' => $contents === 'ok' ? 'operational' : 'down',
                'latency_ms' => $latency,
                'message' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'key' => 'storage',
                'name' => 'Almacenamiento',
                'status' => 'down',
                'latency_ms' => null,
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function checkQueue(): array
    {
        // Si el driver de queue es 'sync' (no usa la tabla jobs), reportamos en orden.
        $driver = config('queue.default');
        if ($driver === 'sync') {
            return [
                'key' => 'queue',
                'name' => 'Cola de trabajos',
                'status' => 'operational',
                'latency_ms' => null,
                'message' => 'Modo síncrono (sin cola)',
            ];
        }

        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();

            $status = match (true) {
                $pending > 1000 => 'down',
                $pending > 100 => 'degraded',
                default => 'operational',
            };

            $messageParts = [];
            if ($pending > 0) {
                $messageParts[] = "$pending pendientes";
            }
            if ($failed > 0) {
                $messageParts[] = "$failed fallidos";
            }

            return [
                'key' => 'queue',
                'name' => 'Cola de trabajos',
                'status' => $status,
                'latency_ms' => null,
                'message' => empty($messageParts) ? 'Sin trabajos en cola' : implode(' · ', $messageParts),
            ];
        } catch (\Throwable $e) {
            return [
                'key' => 'queue',
                'name' => 'Cola de trabajos',
                'status' => 'down',
                'latency_ms' => null,
                'message' => 'No se pudo consultar',
            ];
        }
    }

    protected function checkScheduler(): array
    {
        // Estado opcional: hay quien lo monitorea con un "heartbeat" en cache
        // que el schedule:run actualiza. Si no existe, lo reportamos como info.
        $last = Cache::get('scheduler:heartbeat');

        if (! $last) {
            return [
                'key' => 'scheduler',
                'name' => 'Programador (cron)',
                'status' => 'operational',
                'latency_ms' => null,
                'message' => 'Sin heartbeat configurado',
            ];
        }

        $seconds = now()->diffInSeconds($last);
        $status = match (true) {
            $seconds > 600 => 'down',
            $seconds > 120 => 'degraded',
            default => 'operational',
        };

        return [
            'key' => 'scheduler',
            'name' => 'Programador (cron)',
            'status' => $status,
            'latency_ms' => null,
            'message' => 'Último heartbeat hace '.$seconds.'s',
        ];
    }

    protected function resolveOverall(array $components): string
    {
        foreach ($components as $c) {
            if ($c['status'] === 'down') return 'down';
        }
        foreach ($components as $c) {
            if ($c['status'] === 'degraded') return 'degraded';
        }
        return 'operational';
    }
}
