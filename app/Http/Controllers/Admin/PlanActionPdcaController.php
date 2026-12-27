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
use Illuminate\View\View;

class PlanActionPdcaController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(): View
    {
        $plans = PlanActionPdca::with(['campagne', 'filiere', 'affectation.ecue', 'salle', 'responsable'])
            ->orderByDesc('created_at')
            ->get();

        return view('admin.pdca.index', [
            'plans' => $plans,
            'campagnes' => Campagne::orderByDesc('created_at')->get(),
            'filieres' => Filiere::orderBy('code')->get(),
            'salles' => Salle::orderBy('code')->get(),
            'affectations' => Affectation::with(['ecue', 'classe'])->orderBy('classe_id')->get(),
            'responsables' => User::where('is_actif', true)->orderBy('nom_complet')->get(),
            'axes' => PlanActionPdca::AXES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campagne_id' => ['required', 'exists:campagnes,id'],
            'filiere_id' => ['nullable', 'exists:filieres,id'],
            'affectation_id' => ['nullable', 'exists:affectations,id'],
            'salle_id' => ['nullable', 'exists:salles,id'],
            'axe_concerne' => ['required', 'in:pedagogie,tp,organisation,infrastructure,supports'],
            'constat' => ['required', 'string', 'max:2000'],
            'action_decidee' => ['required', 'string', 'max:2000'],
            'responsable_user_id' => ['nullable', 'exists:users,id'],
            'echeance' => ['nullable', 'date'],
        ]);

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
        $data = $request->validate([
            'statut' => ['required', 'in:planifie,en_cours,realise'],
        ]);

        $planActionPdca->update($data);

        $this->auditLogger->log('update_pdca_statut', $request->user(), PlanActionPdca::class, $planActionPdca->id, ['statut' => $planActionPdca->statut], $request);

        return back()->with('success', 'Statut du plan d’action PDCA mis à jour.');
    }
}
