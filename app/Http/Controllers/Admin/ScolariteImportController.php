<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ScolariteImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ScolariteImportController extends Controller
{
    public function __construct(
        private readonly ScolariteImportService $importService,
    ) {}

    public function index(): View
    {
        return view('admin.imports.index', [
            'types' => ScolariteImportService::TYPES,
            'headersMap' => collect(ScolariteImportService::TYPES)
                ->mapWithKeys(fn (string $label, string $type): array => [$type => $this->importService->expectedHeaders($type)]),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        abort_unless(array_key_exists($type, ScolariteImportService::TYPES), 404);

        $request->validate([
            'fichier' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ], [
            'fichier.required' => 'Veuillez sélectionner un fichier .csv ou .xlsx.',
            'fichier.mimes' => 'Format autorisé : .csv ou .xlsx (UTF-8).',
        ]);

        $file = $request->file('fichier');
        $report = $this->importService->importFile(
            type: $type,
            filePath: $file->getRealPath(),
            originalExtension: $file->getClientOriginalExtension(),
            actor: $request->user(),
            writeAudit: true,
        );

        return redirect()->route('admin.imports.index')
            ->with('import_report', $report->toArray())
            ->with($report->hasErrors() ? 'warning' : 'success', sprintf(
                'Import %s terminé : %d créée(s), %d mise(s) à jour, %d avertissement(s), %d erreur(s).',
                $type,
                $report->created,
                $report->updated,
                count($report->warnings),
                count($report->errors),
            ));
    }

    public function template(string $type): BinaryFileResponse
    {
        abort_unless(array_key_exists($type, ScolariteImportService::TYPES), 404);

        $tmpFile = tempnam(sys_get_temp_dir(), 'utt_tpl_').'.xlsx';
        $this->importService->generateTemplateXlsx($type, $tmpFile);

        return response()
            ->download($tmpFile, "modele_{$type}_utt_loko_iter.xlsx")
            ->deleteFileAfterSend(true);
    }
}
