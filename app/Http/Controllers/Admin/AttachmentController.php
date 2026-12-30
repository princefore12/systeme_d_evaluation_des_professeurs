<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DesignationEvaluateur;
use App\Models\FicheSequence;
use App\Models\SeanceSequence;
use App\Services\AuditLoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement privé et audité des justificatifs stockés sur le disque local.
 * Protégé contre toute traversée de répertoire et tout accès inter-périmètre.
 */
class AttachmentController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function downloadFicheScan(Request $request, FicheSequence $ficheSequence): StreamedResponse
    {
        $ficheSequence->loadMissing('affectation.classe');
        $user = $request->user();

        abort_unless($user->canAccessAffectation($ficheSequence->affectation), 403, 'Accès refusé à cette fiche de séquence.');

        $path = $this->validatedLocalPath($ficheSequence->scan_fiche_path, 'fiches_sequences/', true);

        $this->auditLogger->log(
            action: 'download_scan_fiche_sequence',
            user: $user,
            cibleType: FicheSequence::class,
            cibleId: $ficheSequence->id,
            details: ['affectation_id' => $ficheSequence->affectation_id],
            request: $request,
        );

        return Storage::disk('local')->download($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function downloadSeanceScan(Request $request, SeanceSequence $seance): StreamedResponse
    {
        $seance->loadMissing('affectation.classe');
        $user = $request->user();

        abort_unless($user->canAccessAffectation($seance->affectation), 403, 'Accès refusé à cette fiche de séance.');

        $path = $this->validatedLocalPath($seance->scan_seance_path, 'fiches_sequences/seances/', true);

        $this->auditLogger->log(
            action: 'download_scan_seance_sequence',
            user: $user,
            cibleType: SeanceSequence::class,
            cibleId: $seance->id,
            details: ['affectation_id' => $seance->affectation_id],
            request: $request,
        );

        return Storage::disk('local')->download($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function downloadDesignationLettre(Request $request, DesignationEvaluateur $designation): StreamedResponse
    {
        $user = $request->user();

        abort_unless(
            $user->isDirection() || $designation->user_id === $user->id,
            403,
            'Accès refusé à cette lettre de désignation.'
        );

        $path = $this->validatedLocalPath($designation->fichier_lettre_path, 'designations/', true);

        $this->auditLogger->log(
            action: 'download_lettre_designation',
            user: $user,
            cibleType: DesignationEvaluateur::class,
            cibleId: $designation->id,
            details: ['reference_lettre' => $designation->reference_lettre],
            request: $request,
        );

        return Storage::disk('local')->download($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    private function validatedLocalPath(?string $rawPath, string $allowedPrefix, bool $exactDir = false): string
    {
        $path = (string) ($rawPath ?? '');
        $expectedDir = rtrim($allowedPrefix, '/');

        if (
            $path === ''
            || ! str_starts_with($path, $allowedPrefix)
            || ($exactDir && dirname($path) !== $expectedDir)
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || ! Storage::disk('local')->exists($path)
        ) {
            abort(404, 'Pièce justificative introuvable.');
        }

        return $path;
    }
}
