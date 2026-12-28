<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Classe;
use App\Models\Ecue;
use App\Models\Enseignant;
use App\Models\Filiere;
use App\Models\Salle;
use App\Models\Ue;
use App\Services\AuditLoggerService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReferentielController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'affectations');
        $filiereId = $request->query('filiere_id');

        $affQuery = Affectation::with([
            'classe', 'filiere', 'ecue.ue', 'enseignant', 'salle',
        ])->orderBy('classe_id')->orderBy('semestre')->orderBy('ecue_id');

        if ($filiereId) {
            $affQuery->where('filiere_id', (int) $filiereId);
        }

        return view('admin.referentiel.index', [
            'tab' => $tab,
            'filiereId' => $filiereId,
            'annees' => AnneeAcademique::orderByDesc('libelle')->get(),
            'filieres' => Filiere::orderBy('code')->get(),
            'classes' => Classe::with('filiere')->orderBy('code')->get(),
            'salles' => Salle::orderBy('code')->get(),
            'enseignants' => Enseignant::withCount('affectations')
                ->orderBy('matricule_interne')->get(),
            'ues' => Ue::with(['filiere', 'ecues'])
                ->orderBy('niveau')->orderBy('semestre')->orderBy('code')->get(),
            'affectations' => $affQuery->get(),
        ]);
    }

    // =========================================================
    // SALLES
    // =========================================================

    public function storeSalle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:24', 'unique:salles,code'],
            'intitule' => ['required', 'string', 'max:120'],
            'batiment_ou_zone' => ['nullable', 'string', 'max:120'],
            'capacite' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $salle = Salle::create([
            'code' => strtoupper(trim($data['code'])),
            'intitule' => trim($data['intitule']),
            'batiment_ou_zone' => $data['batiment_ou_zone'] ?? null,
            'capacite' => $data['capacite'] ?? null,
        ]);

        $this->auditLogger->log(
            'create_salle', $request->user(), Salle::class,
            $salle->id, ['code' => $salle->code], $request
        );

        return $this->success('salles', 'Salle ajoutée.');
    }

    public function updateSalle(Request $request, Salle $salle): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:24', Rule::unique('salles', 'code')->ignore($salle->id)],
            'intitule' => ['required', 'string', 'max:120'],
            'batiment_ou_zone' => ['nullable', 'string', 'max:120'],
            'capacite' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $salle->update($data);

        $this->auditLogger->log(
            'update_salle', $request->user(), Salle::class,
            $salle->id, ['code' => $salle->code], $request
        );

        return $this->success('salles', 'Salle modifiée.');
    }

    public function destroySalle(Request $request, Salle $salle): RedirectResponse
    {
        if ($salle->affectations()->exists()) {
            throw ValidationException::withMessages([
                'salle' => 'Impossible de supprimer cette salle : elle est utilisée dans des affectations.',
            ]);
        }

        $id = $salle->id;
        $code = $salle->code;
        $salle->delete();

        $this->auditLogger->log(
            'delete_salle', $request->user(), Salle::class,
            $id, ['code' => $code], $request
        );

        return $this->success('salles', 'Salle supprimée.');
    }

    // =========================================================
    // ENSEIGNANTS
    // =========================================================

    public function storeEnseignant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'matricule_interne' => ['required', 'string', 'max:24', 'unique:enseignants,matricule_interne'],
            'civilite' => ['required', 'string', 'max:10'],
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['nullable', 'string', 'max:120'],
            'statut' => ['required', Rule::in(['permanent', 'vacataire', 'associe'])],
            'grade_cames' => ['nullable', 'string', 'max:40'],
            'cts_cames' => ['nullable', 'string', 'max:40'],
            'fonction_actuelle' => ['nullable', 'string', 'max:180'],
        ]);

        $enseignant = Enseignant::create($this->enseignantData($data));

        $this->auditLogger->log(
            'create_enseignant', $request->user(), Enseignant::class,
            $enseignant->id, ['matricule' => $enseignant->matricule_interne], $request
        );

        return $this->success('enseignants', 'Enseignant ajouté.');
    }

    public function updateEnseignant(Request $request, Enseignant $enseignant): RedirectResponse
    {
        $data = $request->validate([
            'matricule_interne' => [
                'required', 'string', 'max:24',
                Rule::unique('enseignants', 'matricule_interne')->ignore($enseignant->id),
            ],
            'civilite' => ['required', 'string', 'max:10'],
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['nullable', 'string', 'max:120'],
            'statut' => ['required', Rule::in(['permanent', 'vacataire', 'associe'])],
            'grade_cames' => ['nullable', 'string', 'max:40'],
            'cts_cames' => ['nullable', 'string', 'max:40'],
            'fonction_actuelle' => ['nullable', 'string', 'max:180'],
        ]);

        $enseignant->update($this->enseignantData($data));

        $this->auditLogger->log(
            'update_enseignant', $request->user(), Enseignant::class,
            $enseignant->id, ['matricule' => $enseignant->matricule_interne], $request
        );

        return $this->success('enseignants', 'Enseignant modifié.');
    }

    public function destroyEnseignant(Request $request, Enseignant $enseignant): RedirectResponse
    {
        if ($enseignant->affectations()->exists()) {
            throw ValidationException::withMessages([
                'enseignant' => 'Impossible de supprimer cet enseignant : il possède des affectations.',
            ]);
        }

        $id = $enseignant->id;
        $matricule = $enseignant->matricule_interne;
        $enseignant->delete();

        $this->auditLogger->log(
            'delete_enseignant', $request->user(), Enseignant::class,
            $id, ['matricule' => $matricule], $request
        );

        return $this->success('enseignants', 'Enseignant supprimé.');
    }

    // =========================================================
    // UE
    // =========================================================

    public function storeUe(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'filiere_id' => ['required', 'exists:filieres,id'],
            'code' => ['required', 'string', 'max:10', 'unique:ues,code'],
            'intitule' => ['required', 'string', 'max:180'],
            'niveau' => ['required', 'string', 'max:4'],
            'semestre' => ['required', 'string', 'max:4'],
            'credits_cect' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $ue = Ue::create($data);

        $this->auditLogger->log(
            'create_ue', $request->user(), Ue::class,
            $ue->id, ['code' => $ue->code], $request
        );

        return $this->success('ues', 'UE ajoutée.');
    }

    public function updateUe(Request $request, Ue $ue): RedirectResponse
    {
        $data = $request->validate([
            'filiere_id' => ['required', 'exists:filieres,id'],
            'code' => ['required', 'string', 'max:10', Rule::unique('ues', 'code')->ignore($ue->id)],
            'intitule' => ['required', 'string', 'max:180'],
            'niveau' => ['required', 'string', 'max:4'],
            'semestre' => ['required', 'string', 'max:4'],
            'credits_cect' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $ue->update($data);

        $this->auditLogger->log(
            'update_ue', $request->user(), Ue::class,
            $ue->id, ['code' => $ue->code], $request
        );

        return $this->success('ues', 'UE modifiée.');
    }

    public function destroyUe(Request $request, Ue $ue): RedirectResponse
    {
        if ($ue->ecues()->exists()) {
            throw ValidationException::withMessages([
                'ue' => 'Impossible de supprimer cette UE : elle contient des ECUE.',
            ]);
        }

        $id = $ue->id;
        $code = $ue->code;
        $ue->delete();

        $this->auditLogger->log(
            'delete_ue', $request->user(), Ue::class,
            $id, ['code' => $code], $request
        );

        return $this->success('ues', 'UE supprimée.');
    }

    // =========================================================
    // ECUE
    // =========================================================

    public function storeEcue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ue_id' => ['required', 'exists:ues,id'],
            'code' => ['required', 'string', 'max:12', 'unique:ecues,code'],
            'intitule' => ['required', 'string', 'max:180'],
            'vh_cm' => ['required', 'integer', 'min:0', 'max:65535'],
            'vh_td' => ['required', 'integer', 'min:0', 'max:65535'],
            'vh_tp' => ['required', 'integer', 'min:0', 'max:65535'],
            'credits_cect' => ['nullable', 'integer', 'min:0', 'max:255'],
            'has_tp' => ['sometimes', 'boolean'],
            'source_donnee' => ['nullable', 'string', 'max:60'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['has_tp'] = $request->boolean('has_tp');

        $ecue = Ecue::create($data);

        $this->auditLogger->log(
            'create_ecue', $request->user(), Ecue::class,
            $ecue->id, ['code' => $ecue->code], $request
        );

        return $this->success('ues', 'ECUE ajouté.');
    }

    public function updateEcue(Request $request, Ecue $ecue): RedirectResponse
    {
        $data = $request->validate([
            'ue_id' => ['required', 'exists:ues,id'],
            'code' => ['required', 'string', 'max:12', Rule::unique('ecues', 'code')->ignore($ecue->id)],
            'intitule' => ['required', 'string', 'max:180'],
            'vh_cm' => ['required', 'integer', 'min:0', 'max:65535'],
            'vh_td' => ['required', 'integer', 'min:0', 'max:65535'],
            'vh_tp' => ['required', 'integer', 'min:0', 'max:65535'],
            'credits_cect' => ['nullable', 'integer', 'min:0', 'max:255'],
            'has_tp' => ['sometimes', 'boolean'],
            'source_donnee' => ['nullable', 'string', 'max:60'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['has_tp'] = $request->boolean('has_tp');

        $ecue->update($data);

        $this->auditLogger->log(
            'update_ecue', $request->user(), Ecue::class,
            $ecue->id, ['code' => $ecue->code], $request
        );

        return $this->success('ues', 'ECUE modifié.');
    }

    public function destroyEcue(Request $request, Ecue $ecue): RedirectResponse
    {
        if ($ecue->affectations()->exists()) {
            throw ValidationException::withMessages([
                'ecue' => 'Impossible de supprimer cet ECUE : il est utilisé dans des affectations.',
            ]);
        }

        $id = $ecue->id;
        $code = $ecue->code;
        $ecue->delete();

        $this->auditLogger->log(
            'delete_ecue', $request->user(), Ecue::class,
            $id, ['code' => $code], $request
        );

        return $this->success('ues', 'ECUE supprimé.');
    }

    // =========================================================
    // AFFECTATIONS
    // =========================================================

    public function storeAffectation(Request $request): RedirectResponse
    {
        $data = $this->validateAffectation($request);

        $affectation = Affectation::create($data);

        $this->auditLogger->log(
            'create_affectation', $request->user(), Affectation::class,
            $affectation->id, [
                'classe_id' => $affectation->classe_id,
                'ecue_id' => $affectation->ecue_id,
            ], $request
        );

        return $this->success('affectations', 'Affectation créée.');
    }

    public function updateAffectation(Request $request, Affectation $affectation): RedirectResponse
    {
        $data = $this->validateAffectation($request, $affectation);

        $affectation->update($data);

        $this->auditLogger->log(
            'update_affectation', $request->user(), Affectation::class,
            $affectation->id, [
                'enseignant_id' => $affectation->enseignant_id,
                'salle_id' => $affectation->salle_id,
            ], $request
        );

        return $this->success('affectations', 'Affectation modifiée.');
    }

    public function destroyAffectation(Request $request, Affectation $affectation): RedirectResponse
    {
        if (
            $affectation->campagnes()->exists()
            || $affectation->ficheSequence()->exists()
            || $affectation->synthesesCames()->exists()
        ) {
            throw ValidationException::withMessages([
                'affectation' => 'Impossible de supprimer cette affectation : elle est liée à des données de campagne ou de suivi.',
            ]);
        }

        $id = $affectation->id;
        $affectation->delete();

        $this->auditLogger->log(
            'delete_affectation', $request->user(), Affectation::class,
            $id, [], $request
        );

        return $this->success('affectations', 'Affectation supprimée.');
    }

    // =========================================================
    // OUTILS PRIVÉS
    // =========================================================

    private function enseignantData(array $data): array
    {
        $civilite = trim($data['civilite']);
        $nom = strtoupper(trim($data['nom']));
        $prenoms = isset($data['prenoms']) ? strtoupper(trim($data['prenoms'])) : null;

        return [
            'matricule_interne' => strtoupper(trim($data['matricule_interne'])),
            'civilite' => $civilite,
            'nom' => $nom,
            'prenoms' => $prenoms ?: null,
            'nom_affiche_edt' => trim($civilite.' '.$nom.' '.($prenoms ?? '')),
            'statut' => $data['statut'],
            'grade_cames' => $data['grade_cames'] ?? null,
            'cts_cames' => $data['cts_cames'] ?? null,
            'fonction_actuelle' => $data['fonction_actuelle'] ?? null,
        ];
    }

    private function validateAffectation(
        Request $request,
        ?Affectation $affectation = null
    ): array {
        $unique = Rule::unique('affectations', 'id');

        $data = $request->validate([
            'annee_academique_id' => ['required', 'exists:annees_academiques,id'],
            'classe_id' => ['required', 'exists:classes,id'],
            'filiere_id' => ['required', 'exists:filieres,id'],
            'ecue_id' => ['required', 'exists:ecues,id'],
            'enseignant_id' => ['nullable', 'exists:enseignants,id'],
            'salle_id' => ['nullable', 'exists:salles,id'],
            'semestre' => [
                'required', 'string', 'max:4',
                Rule::unique('affectations', 'semestre')
                    ->where(fn ($query) => $query
                        ->where('annee_academique_id', $request->input('annee_academique_id'))
                        ->where('classe_id', $request->input('classe_id'))
                        ->where('ecue_id', $request->input('ecue_id')))
                    ->ignore($affectation?->id),
            ],
            'creneau_edt' => ['nullable', 'string', 'max:120'],
            'contexte_notes' => ['nullable', 'string'],
        ]);

        $classe = Classe::findOrFail($data['classe_id']);
        $ecue = Ecue::with('ue')->findOrFail($data['ecue_id']);

        if ((int) $classe->filiere_id !== (int) $data['filiere_id']
            || (int) $ecue->ue->filiere_id !== (int) $data['filiere_id']) {
            throw ValidationException::withMessages([
                'filiere_id' => 'La filière doit correspondre à la classe et à l’UE de l’ECUE.',
            ]);
        }

        return $data;
    }

    private function success(string $tab, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.referentiel.index', ['tab' => $tab])
            ->with('success', $message);
    }
}