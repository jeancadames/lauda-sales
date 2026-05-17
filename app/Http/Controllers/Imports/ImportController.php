<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ImportJob;
use App\Services\Imports\ImporterFactory;
use App\Support\CsvReader;
use App\Support\ImportTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

class ImportController extends Controller
{
    /**
     * Lista los tipos de templates disponibles + historial reciente.
     */
    public function index(Request $request)
    {
        $templates = ImportTemplate::all();

        $jobs = ImportJob::query()
            ->with('user:id,name')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (ImportJob $j) => [
                'id' => $j->id,
                'type' => $j->type,
                'type_label' => ImportTemplate::definition($j->type)['label'] ?? $j->type,
                'status' => $j->status,
                'original_filename' => $j->original_filename,
                'total_rows' => $j->total_rows,
                'imported_rows' => $j->imported_rows,
                'failed_rows' => $j->failed_rows,
                'errors' => $j->errors ?? [],
                'user_name' => $j->user?->name,
                'created_at' => $j->created_at?->toIso8601String(),
                'processed_at' => $j->processed_at?->toIso8601String(),
            ]);

        return Inertia::render('imports/Index', [
            'templates' => $templates,
            'jobs' => $jobs,
        ]);
    }

    /**
     * Descarga el template CSV con headers + filas de ejemplo.
     */
    public function downloadTemplate(string $type): Response
    {
        abort_unless(ImportTemplate::isValid($type), 404);

        $def = ImportTemplate::definition($type);
        $content = CsvReader::toString($def['headers'], $def['samples']);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$def['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Recibe un CSV y lo procesa síncronamente.
     */
    public function upload(Request $request, string $type): RedirectResponse
    {
        abort_unless(ImportTemplate::isValid($type), 404);
        abort_unless($request->user()->isPrivileged(), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:5120'],
        ]);

        $storedPath = $request->file('file')->store('imports/'.$request->user()->tenant_id);

        $importer = ImporterFactory::make($type);
        $job = $importer->run(
            $storedPath,
            $request->file('file')->getClientOriginalName(),
            $request->user(),
        );

        $msg = match ($job->status) {
            'completed' => "Importación completa: {$job->imported_rows} filas importadas, {$job->failed_rows} con error.",
            'failed' => 'La importación falló. Revisa los errores debajo.',
            default => 'Importación procesada con advertencias.',
        };

        return back()->with($job->status === 'completed' ? 'success' : 'error', $msg);
    }
}
