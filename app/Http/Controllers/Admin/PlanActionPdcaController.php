<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\Filiere;
use App\Models\PlanActionPdca;
use App\Models\Salle;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PlanActionPdcaController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();
        $scopedFiliereId = (! $user->isDirection() && $user->filiere_id !== null) ? $user->filiere_id : null;

        $baseQuery = PlanActionPdca::query();
        if ($scopedFiliereId !== null) {
            $baseQuery->where(function ($q) use ($scopedFiliereId): void {
                $q->where('filiere_id', $scopedFiliereId)
                    ->orWhereHas('affectation', fn ($aq) => $aq->where('filiere_id', $scopedFiliereId)
                        ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $scopedFiliereId)));
            });
        }

        $allPlans = (clone $baseQuery)->get(['statut', 'echeance']);
        $kpis = [
            'total' => $allPlans->count(),
            'planifie' => $allPlans->where('statut', PlanActionPdca::STATUT_PLANIFIE)->count(),
            'en_cours' => $allPlans->where('statut', PlanActionPdca::STATUT_EN_COURS)->count(),
            'realise' => $allPlans->where('statut', PlanActionPdca::STATUT_REALISE)->count(),
            'en_retard' => $allPlans->filter(
                fn (PlanActionPdca $p): bool => $p->statut !== PlanActionPdca::STATUT_REALISE
                    && $p->echeance !== null
                    && $p->echeance->toDateString() < $today
            )->count(),
        ];

        $filters = [
            'statut' => trim((string) $request->query('statut', '')),
            'axe_concerne' => trim((string) $request->query('axe_concerne', '')),
            'filiere_id' => trim((string) $request->query('filiere_id', '')),
            'retard' => $request->query('retard') === '1',
        ];

        $query = (clone $baseQuery)
            ->with(['campagne', 'filiere', 'affectation.ecue', 'affectation.classe', 'salle', 'responsable'])
            ->orderByDesc('created_at');

        if (in_array($filters['statut'], [PlanActionPdca::STATUT_PLANIFIE, PlanActionPdca::STATUT_EN_COURS, PlanActionPdca::STATUT_REALISE], true)) {
            $query->where('statut', $filters['statut']);
        }

        if (array_key_exists($filters['axe_concerne'], PlanActionPdca::AXES)) {
            $query->where('axe_concerne', $filters['axe_concerne']);
        }

        if ($scopedFiliereId === null && $filters['filiere_id'] !== '' && ctype_digit($filters['filiere_id'])) {
            $query->where('filiere_id', (int) $filters['filiere_id']);
        }

        if ($filters['retard']) {
            $query->where('statut', '!=', PlanActionPdca::STATUT_REALISE)
                ->whereNotNull('echeance')
                ->whereDate('echeance', '<', $today);
        }

        $filieresQuery = Filiere::orderBy('code');
        $affectationsQuery = Affectation::with(['ecue', 'classe'])->orderBy('classe_id');
        if ($scopedFiliereId !== null) {
            $filieresQuery->where('id', $scopedFiliereId);
            $affectationsQuery->where(function ($q) use ($scopedFiliereId): void {
                $q->where('filiere_id', $scopedFiliereId)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $scopedFiliereId));
            });
        }

        return view('admin.pdca.index', [
            'plans' => $query->get(),
            'campagnes' => Campagne::orderByDesc('created_at')->get(),
            'filieres' => $filieresQuery->get(),
            'salles' => Salle::orderBy('code')->get(),
            'affectations' => $affectationsQuery->get(),
            'responsables' => User::where('is_actif', true)->orderBy('nom_complet')->get(),
            'axes' => PlanActionPdca::AXES,
            'filters' => $filters,
            'kpis' => $kpis,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'campagne_id' => ['required', 'exists:campagnes,id'],
            'filiere_id' => ['nullable', 'exists:filieres,id'],
            'affectation_id' => ['nullable', 'exists:affectations,id'],
            'salle_id' => ['nullable', 'exists:salles,id'],
            'axe_concerne' => ['required', 'in:pedagogie,tp,organisation,infrastructure,supports'],
            'constat' => ['required', 'string', 'max:2000'],
            'action_decidee' => ['required', 'string', 'max:2000'],
            'responsable_user_id' => ['nullable', 'exists:users,id'],
            'echeance' => ['nullable', 'date'],
        ])->validateWithBag('createPdca');

        $this->assertCanTargetScope(
            $request->user(),
            isset($data['filiere_id']) && $data['filiere_id'] !== '' ? (int) $data['filiere_id'] : null,
            isset($data['affectation_id']) && $data['affectation_id'] !== '' ? (int) $data['affectation_id'] : null,
            (int) $data['campagne_id'],
        );

        $plan = PlanActionPdca::create([
            ...$data,
            'statut' => PlanActionPdca::STATUT_PLANIFIE,
        ]);

        $this->auditLogger->log('create_pdca', $request->user(), PlanActionPdca::class, $plan->id, ['axe' => $plan->axe_concerne], $request);

        return redirect()->route('admin.pdca.index')
            ->with('success', 'Action corrective PDCA créée (preuve DGQE C.1.4.6.5).');
    }

    public function update(Request $request, PlanActionPdca $planActionPdca): RedirectResponse
    {
        abort_unless($this->canAccessPlan($request->user(), $planActionPdca), 403, 'Accès restreint à votre filière.');

        if ($request->input('edit_mode') === 'full') {
            $data = Validator::make($request->all(), [
                'campagne_id' => ['required', 'exists:campagnes,id'],
                'filiere_id' => ['nullable', 'exists:filieres,id'],
                'affectation_id' => ['nullable', 'exists:affectations,id'],
                'salle_id' => ['nullable', 'exists:salles,id'],
                'axe_concerne' => ['required', 'in:pedagogie,tp,organisation,infrastructure,supports'],
                'constat' => ['required', 'string', 'max:2000'],
                'action_decidee' => ['required', 'string', 'max:2000'],
                'responsable_user_id' => ['nullable', 'exists:users,id'],
                'echeance' => ['nullable', 'date'],
                'statut' => ['required', 'in:planifie,en_cours,realise'],
            ])->validateWithBag('editPdca');

            $this->assertCanTargetScope(
                $request->user(),
                isset($data['filiere_id']) && $data['filiere_id'] !== '' ? (int) $data['filiere_id'] : null,
                isset($data['affectation_id']) && $data['affectation_id'] !== '' ? (int) $data['affectation_id'] : null,
                (int) $data['campagne_id'],
            );

            $planActionPdca->update($data);

            $this->auditLogger->log(
                'update_pdca',
                $request->user(),
                PlanActionPdca::class,
                $planActionPdca->id,
                ['axe' => $planActionPdca->axe_concerne, 'statut' => $planActionPdca->statut],
                $request,
            );

            return redirect()->route('admin.pdca.index')
                ->with('success', 'Action corrective PDCA mise à jour.');
        }

        $data = $request->validate([
            'statut' => ['required', 'in:planifie,en_cours,realise'],
        ]);

        $planActionPdca->update($data);

        $this->auditLogger->log('update_pdca_statut', $request->user(), PlanActionPdca::class, $planActionPdca->id, ['statut' => $planActionPdca->statut], $request);

        return back()->with('success', 'Statut du plan d’action PDCA mis à jour.');
    }

    public function destroy(Request $request, PlanActionPdca $planActionPdca): RedirectResponse
    {
        abort_unless($this->canAccessPlan($request->user(), $planActionPdca), 403, 'Accès restreint à votre filière.');

        $id = $planActionPdca->id;
        $axe = $planActionPdca->axe_concerne;

        $this->auditLogger->log(
            'delete_pdca',
            $request->user(),
            PlanActionPdca::class,
            $id,
            ['axe' => $axe],
            $request,
        );

        $planActionPdca->delete();

        return redirect()->route('admin.pdca.index')
            ->with('success', 'Action corrective PDCA supprimée.');
    }

    private function canAccessPlan(User $user, PlanActionPdca $plan): bool
    {
        if ($user->isDirection() || $user->filiere_id === null) {
            return true;
        }

        if ($plan->affectation_id !== null) {
            $plan->loadMissing('affectation.classe');

            return $plan->affectation !== null && $user->canAccessAffectation($plan->affectation);
        }

        return $plan->filiere_id === $user->filiere_id;
    }

    private function assertCanTargetScope(User $user, ?int $filiereId, ?int $affectationId, int $campagneId): void
    {
        if ($affectationId !== null) {
            $aff = Affectation::with('classe')->findOrFail($affectationId);
            abort_unless(
                $aff->campagnes()->where('campagnes.id', $campagneId)->exists(),
                422,
                'Cette affectation n’appartient pas à la campagne sélectionnée.'
            );
            abort_unless($user->canAccessAffectation($aff), 403, 'Accès restreint à votre filière.');
        }

        if (! $user->isDirection() && $user->filiere_id !== null) {
            abort_unless(
                $filiereId === $user->filiere_id || ($affectationId !== null && $filiereId === null),
                403,
                'Accès restreint à votre filière.'
            );
        }
    }
}
