<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\DesignationEvaluateur;
use App\Models\FicheSequence;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Téléchargement privé du scan d'une fiche de séquence.
     */
   public function downloadFicheSequence(Request $request, Affectation $affectation): BinaryFileResponse
{
    $user = $request->user();

    abort_unless(
        $user->hasRole(User::ROLE_DIRECTION_ITER, User::ROLE_EVALUATEUR),
        403
    );

    if ($user->isEvaluateur()) {
        abort_unless(
            $user->canAccessAffectation($affectation),
            403,
            'Vous ne pouvez pas consulter cette fiche hors de votre filière.'
        );
    }

    $fiche = $affectation->ficheSequence;

    abort_unless($fiche !== null, 404, 'Fiche de séquence introuvable.');

    $path = $fiche->scan_fiche_path;

    abort_unless(
        is_string($path)
        && str_starts_with($path, 'fiches_sequences/')
        && basename($path) === substr($path, strlen('fiches_sequences/'))
        && ! str_contains($path, '..'),
        404,
        'Chemin du fichier invalide.'
    );

    $disk = Storage::disk('local');

    abort_unless($disk->exists($path), 404, 'Fichier introuvable.');

    $this->auditLogger->log(
        'download_fiche_sequence',
        $user,
        FicheSequence::class,
        $fiche->id,
        ['affectation_id' => $affectation->id],
        $request,
    );

    return $disk->download(
        $path,
        'fiche-sequence-'.$affectation->id.'.'.pathinfo($path, PATHINFO_EXTENSION),
        ['X-Content-Type-Options' => 'nosniff'],
    );
}

    /**
     * Téléchargement privé de la lettre de désignation CAMES.
     */
    public function downloadDesignationLetter(Request $request, DesignationEvaluateur $designation): BinaryFileResponse
    {
        $user = $request->user();

        abort_unless(
            $user->isDirection() || $designation->user_id === $user->id,
            403,
            'Vous ne pouvez pas télécharger cette lettre de désignation.'
        );

        $path = $designation->fichier_lettre_path;

        abort_unless(
            is_string($path)
            && str_starts_with($path, 'designations/')
            && basename($path) === substr($path, strlen('designations/'))
            && ! str_contains($path, '..'),
            404,
            'Chemin du fichier invalide.'
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404, 'Fichier introuvable.');

        $this->auditLogger->log(
            'download_lettre_designation',
            $user,
            DesignationEvaluateur::class,
            $designation->id,
            ['reference_lettre' => $designation->reference_lettre],
            $request,
        );

        return $disk->download(
            $path,
            'lettre-designation-'.$designation->id.'.'.pathinfo($path, PATHINFO_EXTENSION),
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}