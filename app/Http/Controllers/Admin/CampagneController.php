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
        $affectations = Affectation::with(['classe', 'ecue.ue', 'enseignant', 'filiere'])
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
        if ($campagne->affectations()->count() < 1) {
            return back()->withErrors(['campagne' => 'Impossible d’ouvrir : aucune affectation rattachée.']);
        }

        if ($campagne->classes()->wherePivot('effectif_attendu', '>', 0)->count() < 1) {
            return back()->withErrors(['campagne' => 'Impossible d’ouvrir : saisissez au moins un effectif attendu > 0.']);
        }

        $campagne->update([
            'statut' => Campagne::STATUT_OUVERTE,
            'date_ouverture' => now(),
        ]);

        $this->auditLogger->log('ouvrir_campagne', $request->user(), Campagne::class, $campagne->id, [], $request);

        return back()->with('success', 'Campagne ouverte : vous pouvez désormais imprimer les coupons PDF/QR par classe.');
    }

    public function cloturer(Request $request, Campagne $campagne): RedirectResponse
    {
        DB::transaction(function () use ($campagne): void {
            $campagne->update([
                'statut' => Campagne::STATUT_CLOTUREE,
                'date_cloture' => now(),
            ]);

            // Tous les jetons non épuisés expirent immédiatement à la clôture
            JetonEvaluation::where('campagne_id', $campagne->id)
                ->where('is_epuise', false)
                ->update([
                    'is_epuise' => true,
                    'epuise_date' => now()->toDateString(),
                ]);
        });

        $this->auditLogger->log('cloturer_campagne', $request->user(), Campagne::class, $campagne->id, [], $request);

        return back()->with('success', 'Campagne clôturée et tous les jetons restants ont été expirés.');
    }

    public function genererCoupons(Request $request, Campagne $campagne, Classe $classe): Response|RedirectResponse
    {
        abort_unless($campagne->classes()->where('classes.id', $classe->id)->exists(), 404);

        if (! $campagne->estOuverte()) {
            return back()->withErrors(['campagne' => 'La campagne doit être ouverte avant de générer des coupons.']);
        }

        $effectifParDefaut = $campagne->effectifAttenduPourClasse($classe->id);
        $data = $request->validate([
            'quantite' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
        $quantite = (int) ($data['quantite'] ?? max(1, $effectifParDefaut));

        $lot = $this->voteService->genererLotJetons($campagne, $classe, $quantite);
        $pdfBinary = $this->couponPdfService->renderPdf($campagne, $classe, $lot['lot_reference'], $lot['codes']);

        $this->auditLogger->log(
            'generer_coupons_jetons',
            $request->user(),
            Campagne::class,
            $campagne->id,
            [
                'classe' => $classe->code,
                'lot_reference' => $lot['lot_reference'],
                'quantite' => $quantite,
            ],
            $request,
        );

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="coupons-'.$classe->code.'-'.$lot['lot_reference'].'.pdf"',
        ]);
    }

    public function updateContexte(Request $request, Campagne $campagne, Affectation $affectation): RedirectResponse
    {
        abort_unless($campagne->affectations()->where('affectations.id', $affectation->id)->exists(), 404);

        $data = $request->validate([
            'contexte_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $affectation->update(['contexte_notes' => $data['contexte_notes'] ?: null]);

        $this->auditLogger->log('update_contexte_cours', $request->user(), Affectation::class, $affectation->id, [], $request);

        return back()->with('success', 'Contexte pédagogique du cours mis à jour.');
    }
}
