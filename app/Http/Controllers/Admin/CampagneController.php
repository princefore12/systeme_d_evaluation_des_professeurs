<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Departement;
use App\Models\JetonEvaluation;
use App\Services\AnonymizationVoteService;
use App\Services\AuditLoggerService;
use App\Services\TokenCouponPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CampagneController extends Controller
{
    public function __construct(
        private readonly AnonymizationVoteService $voteService,
        private readonly TokenCouponPdfService $couponPdfService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(): View
    {
        Campagne::cloturerCampagnesExpirees();

        $campagnes = Campagne::with(['anneeAcademique', 'departement', 'classes'])
            ->withCount(['affectations', 'jetons', 'soumissions'])
            ->orderByDesc('created_at')
            ->get();

        return view('admin.campagnes.index', [
            'campagnes' => $campagnes,
        ]);
    }

    public function create(): View
    {
        $annees = AnneeAcademique::orderByDesc('libelle')->get();
        $classes = Classe::with('filiere')->orderBy('code')->get();
        $affectations = Affectation::with(['classe', 'ecue.ue.filiere', 'enseignant', 'filiere'])
            ->orderBy('semestre')
            ->orderBy('classe_id')
            ->orderBy('ecue_id')
            ->get();

        return view('admin.campagnes.create', [
            'annees' => $annees,
            'classes' => $classes,
            'affectations' => $affectations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'titre' => ['required', 'string', 'max:180'],
            'annee_academique_id' => ['required', 'exists:annees_academiques,id'],
            'semestre' => ['required', 'in:S1,S2,S3,S4,S5,S6'],
            'cible_enseignants' => ['required', 'in:tous,permanents_uniquement'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:today'],
            'inclure_volet_semestriel' => ['nullable', 'boolean'],
            'seuil_k_anonymat' => ['nullable', 'integer', 'min:3', 'max:20'],
            'seuil_alerte_participation_pct' => ['nullable', 'integer', 'min:10', 'max:90'],
            'plafond_echantillon_cames' => ['nullable', 'integer', 'min:10', 'max:50'],
            'effectifs' => ['required', 'array'],
            'effectifs.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'affectation_ids' => ['required', 'array', 'min:1'],
            'affectation_ids.*' => ['integer', 'exists:affectations,id'],
        ], [
            'affectation_ids.required' => 'Sélectionnez au moins un enseignement (ECUE).',
            'date_fin.after_or_equal' => 'La date de fin ne peut pas être antérieure à la date du jour.',
        ]);

        $selectedAffectations = Affectation::with('classe')->whereIn('id', $data['affectation_ids'])->get();
        $missingEffectifs = [];
        foreach ($selectedAffectations->pluck('classe_id')->unique() as $classeId) {
            $eff = (int) ($data['effectifs'][$classeId] ?? 0);
            if ($eff < 1) {
                $classeCode = $selectedAffectations->firstWhere('classe_id', $classeId)?->classe?->code ?? (string) $classeId;
                $missingEffectifs[] = $classeCode;
            }
        }
        if ($missingEffectifs !== []) {
            return back()
                ->withInput()
                ->withErrors(['effectifs' => 'Veuillez saisir un effectif attendu ≥ 1 pour chaque classe sélectionnée : '.implode(', ', $missingEffectifs).'.']);
        }

        $departement = Departement::where('code', 'ITER')->firstOrFail();

        $campagne = DB::transaction(function () use ($data, $departement, $request, $selectedAffectations): Campagne {
            $campagne = Campagne::create([
                'annee_academique_id' => $data['annee_academique_id'],
                'departement_id' => $departement->id,
                'titre' => trim($data['titre']),
                'semestre' => $data['semestre'],
                'cible_enseignants' => $data['cible_enseignants'],
                'inclure_volet_semestriel' => $request->boolean('inclure_volet_semestriel', true),
                'statut' => Campagne::STATUT_BROUILLON,
                'date_cloture' => ! empty($data['date_fin']) ? Carbon::parse($data['date_fin'])->endOfDay() : null,
                'seuil_k_anonymat' => (int) ($data['seuil_k_anonymat'] ?? 5),
                'seuil_alerte_participation_pct' => (int) ($data['seuil_alerte_participation_pct'] ?? 35),
                'plafond_echantillon_cames' => (int) ($data['plafond_echantillon_cames'] ?? 50),
            ]);

            $campagne->affectations()->sync($selectedAffectations->pluck('id')->all());

            $pivotClasses = [];
            foreach ($selectedAffectations->pluck('classe_id')->unique() as $classeId) {
                $pivotClasses[$classeId] = ['effectif_attendu' => (int) $data['effectifs'][$classeId]];
            }
            $campagne->classes()->sync($pivotClasses);

            return $campagne;
        });

        $this->auditLogger->log('create_campagne', $request->user(), Campagne::class, $campagne->id, ['titre' => $campagne->titre], $request);

        return redirect()->route('admin.campagnes.show', $campagne)
            ->with('success', 'Campagne créée en brouillon. Vérifiez les effectifs attendus par classe avant ouverture.');
    }

    public function show(Campagne $campagne): View
    {
        if ($campagne->cloturerSiExpiree()) {
            $campagne->refresh();
        }

        $campagne->load([
            'anneeAcademique',
            'departement',
            'classes.filiere',
            'affectations.ecue.ue',
            'affectations.classe',
            'affectations.enseignant',
            'affectations.salle',
            'affectations.ficheSequence',
        ]);

        $jetonsStats = JetonEvaluation::where('campagne_id', $campagne->id)
            ->selectRaw('classe_id, COUNT(*) as total, SUM(CASE WHEN is_epuise THEN 1 ELSE 0 END) as epuises')
            ->groupBy('classe_id')
            ->get()
            ->keyBy('classe_id');

        return view('admin.campagnes.show', [
            'campagne' => $campagne,
            'jetonsStats' => $jetonsStats,
        ]);
    }

    public function ouvrir(Request $request, Campagne $campagne): RedirectResponse
    {
        $error = DB::transaction(function () use ($campagne): ?string {
            /** @var Campagne $locked */
            $locked = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

            if ($locked->statut !== Campagne::STATUT_BROUILLON) {
                return 'Seule une campagne en brouillon peut être ouverte.';
            }

            if ($locked->affectations()->count() < 1) {
                return 'Impossible d’ouvrir : aucune affectation rattachée.';
            }

            if ($locked->classes()->wherePivot('effectif_attendu', '>', 0)->count() < 1) {
                return 'Impossible d’ouvrir : saisissez au moins un effectif attendu > 0.';
            }

            if ($locked->date_cloture !== null && $locked->date_cloture->isPast()) {
                return 'Impossible d’ouvrir : la date de fin programmée ('.$locked->date_cloture->format('d/m/Y').') est déjà dépassée. Modifiez ou retirez la date de fin avant l’ouverture.';
            }

            $locked->update([
                'statut' => Campagne::STATUT_OUVERTE,
                'date_ouverture' => now(),
            ]);

            return null;
        });

        if ($error !== null) {
            return back()->withErrors(['campagne' => $error]);
        }

        $this->auditLogger->log('ouvrir_campagne', $request->user(), Campagne::class, $campagne->id, [], $request);

        return back()->with('success', 'Campagne ouverte : vous pouvez désormais imprimer les coupons PDF/QR par classe.');
    }

    public function cloturer(Request $request, Campagne $campagne): RedirectResponse
    {
        $closed = DB::transaction(function () use ($campagne): bool {
            /** @var Campagne $locked */
            $locked = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

            if ($locked->statut === Campagne::STATUT_CLOTUREE) {
                return false;
            }

            $locked->update([
                'statut' => Campagne::STATUT_CLOTUREE,
                'date_cloture' => now(),
            ]);

            // Tous les jetons non épuisés expirent immédiatement à la clôture
            JetonEvaluation::where('campagne_id', $locked->id)
                ->where('is_epuise', false)
                ->update([
                    'is_epuise' => true,
                    'epuise_date' => now()->toDateString(),
                ]);

            // Remplacer tout éventuel hash hérité (SHA-256 non salé) par un HMAC aléatoire non inversible
            $legacyIds = JetonEvaluation::where('campagne_id', $locked->id)
                ->where('is_hmac_peppered', false)
                ->pluck('id');
            foreach ($legacyIds as $legacyId) {
                JetonEvaluation::whereKey($legacyId)->update([
                    'token_hash' => hash_hmac('sha256', bin2hex(random_bytes(32)), JetonEvaluation::resolveTokenPepper()),
                    'is_hmac_peppered' => true,
                ]);
            }

            return true;
        });

        if (! $closed) {
            return back()->with('info', 'Cette campagne est déjà clôturée.');
        }

        $this->auditLogger->log('cloturer_campagne', $request->user(), Campagne::class, $campagne->id, [], $request);

        return back()->with('success', 'Campagne clôturée et tous les jetons restants ont été expirés.');
    }

    public function genererCoupons(Request $request, Campagne $campagne, Classe $classe): Response|RedirectResponse
    {
        abort_unless($campagne->classes()->where('classes.id', $classe->id)->exists(), 404);

        $user = $request->user();
        abort_unless(
            $user->isDirection() || $user->filiere_id === null || $classe->filiere_id === $user->filiere_id,
            403,
            'Vous ne pouvez générer des coupons que pour les classes de votre filière.',
        );

        if ($campagne->cloturerSiExpiree()) {
            $campagne->refresh();
        }

        $data = $request->validate([
            'quantite' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        /** @var array{error?: array<string, string>, lot?: array{lot_reference: string, codes: list<string>}, quantite?: int, pdf?: string, mode_emission?: string} $txResult */
        $txResult = DB::transaction(function () use ($campagne, $classe, $data): array {
            /** @var Campagne $locked */
            $locked = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

            if (! $locked->estOuverte()) {
                return ['error' => ['campagne' => 'La campagne doit être ouverte avant de générer des coupons.']];
            }

            $effectifAttendu = $locked->effectifAttenduPourClasse($classe->id);
            $marge = Campagne::margeRemplacementJetons($effectifAttendu);
            $plafondEmission = Campagne::plafondEmissionJetons($effectifAttendu);
            $dejaEmis = JetonEvaluation::where('campagne_id', $locked->id)
                ->where('classe_id', $classe->id)
                ->count();

            $modeEmission = $dejaEmis < $effectifAttendu ? 'initial' : 'secours_remplacement';
            $maxTirage = $modeEmission === 'initial'
                ? max(0, $effectifAttendu - $dejaEmis)
                : max(0, $plafondEmission - $dejaEmis);

            $quantite = (int) ($data['quantite'] ?? ($dejaEmis === 0 ? max(1, $effectifAttendu) : 1));

            if ($maxTirage < 1 || $quantite > $maxTirage) {
                if ($modeEmission === 'initial') {
                    return [
                        'error' => [
                            'quantite' => sprintf(
                                'Au tirage initial pour %s, vous ne pouvez émettre que jusqu’à l’effectif attendu (%d). Déjà émis : %d — reste initial : %d. Les +%d coupons de remplacement ne s’impriment qu’ensuite en cas de perte.',
                                $classe->code,
                                $effectifAttendu,
                                $dejaEmis,
                                $maxTirage,
                                $marge,
                            ),
                        ],
                    ];
                }

                return [
                    'error' => [
                        'quantite' => sprintf(
                            'Plafond d’émission dépassé pour %s : effectif attendu de %d (+%d coupons de remplacement autorisés en cas de perte, soit %d au maximum). Déjà émis : %d — reste disponible : %d.',
                            $classe->code,
                            $effectifAttendu,
                            $marge,
                            $plafondEmission,
                            $dejaEmis,
                            $maxTirage,
                        ),
                    ],
                ];
            }

            $lot = $this->voteService->genererLotJetons($locked, $classe, $quantite);

            return [
                'lot' => $lot,
                'quantite' => $quantite,
                'mode_emission' => $modeEmission,
            ];
        });

        if (isset($txResult['error'])) {
            return back()->withErrors($txResult['error']);
        }

        $lot = $txResult['lot'];
        $quantite = $txResult['quantite'];
        $modeEmission = $txResult['mode_emission'];

        // Rendu PDF hors verrou SQL (évite de bloquer les votes concurrents) avec compensation en cas d'erreur DomPDF
        try {
            $pdfBinary = $this->couponPdfService->renderPdf($campagne, $classe, $lot['lot_reference'], $lot['codes']);
        } catch (\Throwable $e) {
            JetonEvaluation::where('campagne_id', $campagne->id)
                ->where('lot_reference', $lot['lot_reference'])
                ->delete();

            throw $e;
        }

        $this->auditLogger->log(
            'generer_coupons_jetons',
            $request->user(),
            Campagne::class,
            $campagne->id,
            [
                'classe' => $classe->code,
                'lot_reference' => $lot['lot_reference'],
                'quantite' => $quantite,
                'mode_emission' => $modeEmission,
            ],
            $request,
        );

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="coupons-'.$classe->code.'-'.$lot['lot_reference'].'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateDateFin(Request $request, Campagne $campagne): RedirectResponse
    {
        $data = $request->validate([
            'date_fin' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'date_fin.after_or_equal' => 'La date de fin ne peut pas être antérieure à la date du jour.',
        ]);

        // Clôturer immédiatement hors transaction si la campagne a déjà expiré
        if ($campagne->cloturerSiExpiree()) {
            $campagne->refresh();
        }

        $dateCloture = ! empty($data['date_fin']) ? Carbon::parse($data['date_fin'])->endOfDay() : null;

        $updated = DB::transaction(function () use ($campagne, $dateCloture): bool {
            /** @var Campagne $locked */
            $locked = Campagne::whereKey($campagne->id)->lockForUpdate()->firstOrFail();

            if ($locked->statut === Campagne::STATUT_CLOTUREE || ($locked->statut === Campagne::STATUT_OUVERTE && $locked->estExpiree())) {
                return false;
            }

            $locked->update(['date_cloture' => $dateCloture]);

            return true;
        });

        if (! $updated) {
            return back()->withErrors(['date_fin' => 'Impossible de modifier la date de fin d’une campagne déjà clôturée ou expirée.']);
        }

        $this->auditLogger->log(
            'update_date_fin_campagne',
            $request->user(),
            Campagne::class,
            $campagne->id,
            ['date_fin' => $data['date_fin'] ?: null],
            $request,
        );

        return back()->with(
            'success',
            $dateCloture !== null
                ? 'Date de clôture automatique enregistrée au '.$dateCloture->format('d/m/Y').' à 23h59.'
                : 'Date de fin retirée : la campagne devra être clôturée manuellement.',
        );
    }

    public function updateContexte(Request $request, Campagne $campagne, Affectation $affectation): RedirectResponse
    {
        abort_unless($campagne->affectations()->where('affectations.id', $affectation->id)->exists(), 404);
        abort_unless($request->user()->canAccessAffectation($affectation), 403);

        $data = $request->validate([
            'contexte_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $affectation->update(['contexte_notes' => $data['contexte_notes'] ?: null]);

        $this->auditLogger->log('update_contexte_cours', $request->user(), Affectation::class, $affectation->id, [], $request);

        return back()->with('success', 'Contexte pédagogique du cours mis à jour.');
    }
}
