<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\DesignationEvaluateur;
use App\Models\SyntheseCames;
use App\Services\AuditLoggerService;
use App\Services\CamesComplianceValidator;
use App\Services\CamesPdfGeneratorService;
use App\Services\StatisticalAggregationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SyntheseCamesController extends Controller
{
    public function __construct(
        private readonly CamesComplianceValidator $validator,
        private readonly CamesPdfGeneratorService $pdfGenerator,
        private readonly StatisticalAggregationService $stats,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $syntheses = SyntheseCames::with([
            'campagne',
            'affectation.ecue',
            'affectation.classe',
            'affectation.enseignant',
            'designationEvaluateur.user',
        ])
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn (SyntheseCames $s): bool => $user->canAccessAffectation($s->affectation))
            ->values();

        return view('admin.syntheses.index', [
            'syntheses' => $syntheses,
        ]);
    }

    public function edit(Request $request, Campagne $campagne, Affectation $affectation): View
    {
        abort_unless($campagne->affectations()->where('affectations.id', $affectation->id)->exists(), 404);

        $user = $request->user();
        abort_unless($user->canEvaluateForCames($affectation), 403, 'Accès interdit ou conflit d’intérêts détecté (Note CAMES 139.2025).');

        $affectation->load(['ecue.ue', 'classe.filiere', 'enseignant', 'salle', 'ficheSequence']);
        $synthese = SyntheseCames::where('campagne_id', $campagne->id)
            ->where('affectation_id', $affectation->id)
            ->first();

        $designations = DesignationEvaluateur::with('user')
            ->where('annee_academique_id', $campagne->annee_academique_id)
            ->when(! $user->isDirection(), fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('date_signature_lettre')
            ->get();

        $agg = $this->stats->agregerAffectation($campagne, $affectation, false);
        $anomalies = $synthese ? $this->validator->verifier($synthese) : [];
        $camesPreview = ! $agg['masque_k_anonymat']
            ? $this->stats->agregerPourCames($campagne, $affectation, $synthese?->graine_echantillonnage)
            : null;

        $guardrails = [
            [
                'num' => 1,
                'title' => 'Titulaire permanent CAMES',
                'ok' => $affectation->enseignant !== null && $affectation->enseignant->isPermanentCames(),
                'detail' => $affectation->enseignant !== null
                    ? $affectation->enseignant->nom_affiche_edt.' ('.$affectation->enseignant->statut.')'
                    : 'Aucun enseignant affecté à cet ECUE.',
            ],
            [
                'num' => 2,
                'title' => 'Seuil k-anonymat atteint (N ≥ '.$campagne->seuil_k_anonymat.')',
                'ok' => $agg['n_repondants'] >= $campagne->seuil_k_anonymat,
                'detail' => $agg['n_repondants'].' répondant(s) anonyme(s) enregistré(s).',
            ],
            [
                'num' => 3,
                'title' => 'Lettre antérieure (Note 139.2025)',
                'ok' => $synthese !== null
                    && ! collect($anomalies)->contains(fn (string $e): bool => str_contains($e, 'Contrôle 3')),
                'detail' => $synthese?->designationEvaluateur
                    ? 'Signée le '.$synthese->designationEvaluateur->date_signature_lettre->format('d/m/Y')
                    : 'Sélectionnez une lettre signée avant la date de synthèse.',
            ],
            [
                'num' => 4,
                'title' => 'Indépendance des 3 acteurs',
                'ok' => $synthese !== null
                    && ! collect($anomalies)->contains(fn (string $e): bool => str_contains($e, 'Contrôle 4')),
                'detail' => $synthese?->evaluateur_pedagogique_nom
                    ? 'Évaluateur pédagogique : '.$synthese->evaluateur_pedagogique_nom
                    : 'Évaluateur pédagogique distinct obligatoire.',
            ],
            [
                'num' => 5,
                'title' => '3 encadrés & Code d’Éthique CAMES',
                'ok' => $synthese !== null
                    && ! collect($anomalies)->contains(fn (string $e): bool => str_contains($e, 'Contrôle 5')),
                'detail' => ($synthese !== null && ! collect($anomalies)->contains(fn (string $e): bool => str_contains($e, 'Contrôle 5')))
                    ? '3 encadrés complétés et engagement déontologique coché.'
                    : 'Complétez les 3 encadrés et cochez l’engagement CAMES.',
            ],
        ];

        return view('admin.syntheses.edit', [
            'campagne' => $campagne,
            'affectation' => $affectation,
            'synthese' => $synthese,
            'designations' => $designations,
            'agg' => $agg,
            'anomalies' => $anomalies,
            'guardrails' => $guardrails,
            'camesPreview' => $camesPreview,
        ]);
    }

    public function save(Request $request, Campagne $campagne, Affectation $affectation): RedirectResponse
    {
        abort_unless($campagne->affectations()->where('affectations.id', $affectation->id)->exists(), 404);

        $user = $request->user();
        abort_unless($user->canEvaluateForCames($affectation), 403, 'Accès interdit ou conflit d’intérêts détecté (Note CAMES 139.2025).');

        $existing = SyntheseCames::where('campagne_id', $campagne->id)
            ->where('affectation_id', $affectation->id)
            ->first();
        if ($existing !== null && $existing->estVerrouillee()) {
            return back()->withErrors(['synthese' => 'Cette synthèse est validée et scellée (SHA-256) : elle ne peut plus être modifiée.']);
        }

        $data = $request->validate([
            'designation_evaluateur_id' => ['required', 'exists:designations_evaluateurs,id'],
            'evaluateur_pedagogique_nom' => ['required', 'string', 'max:150'],
            'encadre_forts' => ['required', 'string', 'max:4000'],
            'encadre_ameliorer' => ['required', 'string', 'max:4000'],
            'encadre_remarques' => ['required', 'string', 'max:4000'],
            'date_fiche_synthese' => ['required', 'date'],
            'code_ethique_cames_accepte' => ['nullable', 'boolean'],
        ]);

        $designation = DesignationEvaluateur::findOrFail($data['designation_evaluateur_id']);
        abort_unless(
            $designation->annee_academique_id === $campagne->annee_academique_id
                && ($user->isDirection() || $designation->user_id === $user->id),
            403,
            'Lettre de désignation invalide pour cet évaluateur ou cette année académique.'
        );

        $agg = $this->stats->agregerAffectation($campagne, $affectation, false);
        $echantillonRetenu = min($agg['n_repondants'], $campagne->plafond_echantillon_cames);

        $synthese = DB::transaction(function () use ($campagne, $affectation, $data, $echantillonRetenu, $request): SyntheseCames {
            $locked = SyntheseCames::where('campagne_id', $campagne->id)
                ->where('affectation_id', $affectation->id)
                ->lockForUpdate()
                ->first();

            if ($locked !== null && $locked->estVerrouillee()) {
                abort(409, 'Cette synthèse est validée et scellée (SHA-256) : elle ne peut plus être modifiée.');
            }

            return SyntheseCames::updateOrCreate(
                [
                    'campagne_id' => $campagne->id,
                    'affectation_id' => $affectation->id,
                ],
                [
                    'designation_evaluateur_id' => $data['designation_evaluateur_id'],
                    'evaluateur_pedagogique_nom' => trim($data['evaluateur_pedagogique_nom']),
                    'effectif_echantillon_retenu' => $echantillonRetenu,
                    'encadre_forts' => trim($data['encadre_forts']),
                    'encadre_ameliorer' => trim($data['encadre_ameliorer']),
                    'encadre_remarques' => trim($data['encadre_remarques']),
                    'date_fiche_synthese' => $data['date_fiche_synthese'],
                    'code_ethique_cames_accepte' => $request->boolean('code_ethique_cames_accepte'),
                    'statut' => SyntheseCames::STATUT_BROUILLON,
                ],
            );
        });

        $this->auditLogger->log(
            'save_synthese_cames',
            $user,
            SyntheseCames::class,
            $synthese->id,
            ['campagne_id' => $campagne->id, 'affectation_id' => $affectation->id],
            $request,
        );

        return redirect()->route('admin.syntheses.edit', [$campagne, $affectation])
            ->with('success', 'Brouillon de Fiche Synthèse CAMES enregistré.');
    }

    public function exportPdf(Request $request, SyntheseCames $synthese): Response
    {
        $result = $this->pdfGenerator->generateAndSeal($synthese, $request->user());

        return response($result['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="fiche-synthese-cames-'.$synthese->id.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Document-SHA256' => $result['sha256'],
        ]);
    }

    public function downloadPdf(Request $request, SyntheseCames $synthese): Response
    {
        $path = (string) ($synthese->pdf_path ?? '');
        if (
            ! $synthese->estVerrouillee()
            || $path === ''
            || ! str_starts_with($path, 'syntheses_cames/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || ! Storage::disk('local')->exists($path)
        ) {
            abort(404, 'PDF scellé introuvable pour cette synthèse.');
        }

        $binary = (string) Storage::disk('local')->get($path);

        $this->auditLogger->log(
            'download_pdf_cames',
            $request->user(),
            SyntheseCames::class,
            $synthese->id,
            ['sha256' => (string) $synthese->pdf_sha256],
            $request,
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="fiche-synthese-cames-'.$synthese->id.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Document-SHA256' => (string) $synthese->pdf_sha256,
        ]);
    }

    public function verifierIntegrite(Request $request, SyntheseCames $synthese): RedirectResponse
    {
        $synthese->loadMissing('affectation.classe', 'affectation.ecue');
        abort_unless($request->user()->canAccessAffectation($synthese->affectation), 403);

        if (! $synthese->estVerrouillee() || ! $synthese->pdf_sha256) {
            return back()->withErrors(['synthese' => 'Cette synthèse n’a pas encore été scellée en PDF (SHA-256).']);
        }

        $path = (string) ($synthese->pdf_path ?? '');
        $exists = $path !== ''
            && str_starts_with($path, 'syntheses_cames/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && Storage::disk('local')->exists($path);

        $calculee = $exists ? hash('sha256', (string) Storage::disk('local')->get($path)) : null;
        $enregistree = (string) $synthese->pdf_sha256;
        $intact = $calculee !== null && hash_equals($enregistree, $calculee);

        $this->auditLogger->log(
            'verify_sha256_cames',
            $request->user(),
            SyntheseCames::class,
            $synthese->id,
            [
                'intact' => $intact,
                'fichier_present' => $exists,
            ],
            $request,
        );

        return back()->with('integrity_check', [
            'synthese_id' => $synthese->id,
            'ecue_code' => $synthese->affectation->ecue->code,
            'classe_code' => $synthese->affectation->classe->code,
            'intact' => $intact,
            'fichier_present' => $exists,
            'enregistree' => $enregistree,
            'calculee' => $calculee,
            'verifie_le' => now()->format('d/m/Y à H:i:s'),
        ]);
    }

    public function marquerRemiseEntretien(Request $request, SyntheseCames $synthese): RedirectResponse
    {
        if ($synthese->statut !== SyntheseCames::STATUT_VALIDEE) {
            return back()->withErrors(['synthese' => 'Le PDF doit d’abord être validé et scellé avant la remise en entretien.']);
        }

        $synthese->update([
            'statut' => SyntheseCames::STATUT_REMISE_ENTRETIEN,
            'date_remise_entretien' => now()->toDateString(),
        ]);

        $this->auditLogger->log(
            'remise_entretien_cames',
            $request->user(),
            SyntheseCames::class,
            $synthese->id,
            ['date_remise_entretien' => $synthese->date_remise_entretien?->toDateString()],
            $request,
        );

        return back()->with('success', 'Remise physique du PDF en entretien individuel enregistrée.');
    }
}
