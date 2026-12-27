<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\AnneeAcademique;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Filiere;
use App\Models\Salle;
use App\Models\Ue;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $annees = AnneeAcademique::orderByDesc('libelle')->get();
        $filieres = Filiere::orderBy('code')->get();
        $classes = Classe::with('filiere')->orderBy('code')->get();
        $salles = Salle::orderBy('code')->get();
        $enseignants = Enseignant::withCount('affectations')->orderBy('matricule_interne')->get();
        $ues = Ue::with(['filiere', 'ecues'])->orderBy('niveau')->orderBy('semestre')->orderBy('code')->get();

        $affQuery = Affectation::with(['classe', 'filiere', 'ecue.ue', 'enseignant', 'salle'])
            ->orderBy('classe_id')
            ->orderBy('semestre')
            ->orderBy('ecue_id');
        if ($filiereId) {
            $affQuery->where('filiere_id', (int) $filiereId);
        }

        return view('admin.referentiel.index', [
            'tab' => $tab,
            'filiereId' => $filiereId,
            'annees' => $annees,
            'filieres' => $filieres,
            'classes' => $classes,
            'salles' => $salles,
            'enseignants' => $enseignants,
            'ues' => $ues,
            'affectations' => $affQuery->get(),
        ]);
    }

    public function storeSalle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:24', 'unique:salles,code'],
            'intitule' => ['required', 'string', 'max:120'],
            'batiment_ou_zone' => ['nullable', 'string', 'max:120'],
            'capacite' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $salle = Salle::create([
            'code' => strtoupper(trim($data['code'])),
            'intitule' => trim($data['intitule']),
            'batiment_ou_zone' => $data['batiment_ou_zone'] ?? null,
            'capacite' => $data['capacite'] ?? null,
        ]);

        $this->auditLogger->log('create_salle', $request->user(), Salle::class, $salle->id, ['code' => $salle->code], $request);

        return redirect()->route('admin.referentiel.index', ['tab' => 'salles'])
            ->with('success', "Salle {$salle->code} ajoutée.");
    }

    public function storeEnseignant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'matricule_interne' => ['required', 'string', 'max:24', 'unique:enseignants,matricule_interne'],
            'civilite' => ['required', 'string', 'max:10'],
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['nullable', 'string', 'max:120'],
            'statut' => ['required', 'in:permanent,vacataire,associe'],
            'grade_cames' => ['nullable', 'string', 'max:40'],
            'cts_cames' => ['nullable', 'string', 'max:40'],
            'fonction_actuelle' => ['nullable', 'string', 'max:180'],
        ]);

        $nomAffiche = trim($data['civilite'].' '.$data['nom'].($data['prenoms'] ? ' '.$data['prenoms'] : ''));

        $ens = Enseignant::create([
            'matricule_interne' => strtoupper(trim($data['matricule_interne'])),
            'civilite' => trim($data['civilite']),
            'nom' => strtoupper(trim($data['nom'])),
            'prenoms' => $data['prenoms'] ? strtoupper(trim($data['prenoms'])) : null,
            'nom_affiche_edt' => $nomAffiche,
            'statut' => $data['statut'],
            'grade_cames' => $data['grade_cames'] ?: null,
            'cts_cames' => $data['cts_cames'] ?: null,
            'fonction_actuelle' => $data['fonction_actuelle'] ?: null,
        ]);

        $this->auditLogger->log('create_enseignant', $request->user(), Enseignant::class, $ens->id, ['matricule' => $ens->matricule_interne], $request);

        return redirect()->route('admin.referentiel.index', ['tab' => 'enseignants'])
            ->with('success', "Enseignant {$ens->nom_affiche_edt} enregistré (sans login en ligne).");
    }

    public function updateAffectation(Request $request, Affectation $affectation): RedirectResponse
    {
        $data = $request->validate([
            'enseignant_id' => ['nullable', 'exists:enseignants,id'],
            'salle_id' => ['nullable', 'exists:salles,id'],
            'creneau_edt' => ['nullable', 'string', 'max:120'],
        ]);

        $affectation->update($data);

        $this->auditLogger->log(
            'update_affectation',
            $request->user(),
            Affectation::class,
            $affectation->id,
            ['enseignant_id' => $affectation->enseignant_id, 'salle_id' => $affectation->salle_id],
            $request,
        );

        return back()->with('success', 'Affectation mise à jour.');
    }
}
