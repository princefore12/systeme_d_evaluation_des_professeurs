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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReferentielController extends Controller
{
    /**
     * @var array<string, list<string>>
     */
    private const SEMESTRES_PAR_NIVEAU = [
        'L1' => ['S1', 'S2'],
        'L2' => ['S3', 'S4'],
        'L3' => ['S5', 'S6'],
    ];

    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'affectations');
        $filiereId = $request->query('filiere_id');

        $annees = AnneeAcademique::orderByDesc('libelle')->get();
        $anneeCourante = $annees->firstWhere('is_courante', true) ?? $annees->first();
        $filieres = Filiere::orderBy('code')->get();
        $classes = Classe::with(['filiere', 'anneeAcademique'])->orderBy('niveau')->orderBy('code')->get();
        $salles = Salle::orderBy('code')->get();
        $enseignants = Enseignant::withCount('affectations')->orderBy('matricule_interne')->get();
        $ues = Ue::with(['filiere', 'ecues'])->orderBy('niveau')->orderBy('semestre')->orderBy('code')->get();
        $ecues = Ecue::with('ue.filiere')->orderBy('code')->get();

        $affQuery = Affectation::with(['classe.filiere', 'filiere', 'ecue.ue.filiere', 'enseignant', 'salle'])
            ->orderBy('classe_id')
            ->orderBy('semestre')
            ->orderBy('ecue_id');
        if ($filiereId) {
            $affQuery->forFiliereFilter((int) $filiereId);
        }

        return view('admin.referentiel.index', [
            'tab' => $tab,
            'filiereId' => $filiereId,
            'annees' => $annees,
            'anneeCourante' => $anneeCourante,
            'filieres' => $filieres,
            'classes' => $classes,
            'salles' => $salles,
            'enseignants' => $enseignants,
            'ues' => $ues,
            'ecues' => $ecues,
            'affectations' => $affQuery->get(),
        ]);
    }

    public function storeSalle(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validateWithBag('createSalle', [
            'code' => ['required', 'string', 'max:24', 'unique:salles,code'],
            'intitule' => ['required', 'string', 'max:120'],
            'batiment_ou_zone' => ['nullable', 'string', 'max:120'],
            'capacite' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $salle = Salle::create([
            'code' => $data['code'],
            'intitule' => trim($data['intitule']),
            'batiment_ou_zone' => isset($data['batiment_ou_zone']) && trim($data['batiment_ou_zone']) !== ''
                ? trim($data['batiment_ou_zone'])
                : null,
            'capacite' => $data['capacite'] ?? null,
        ]);

        $this->auditLogger->log('create_salle', $request->user(), Salle::class, $salle->id, ['code' => $salle->code], $request);

        return redirect()->route('admin.referentiel.index', ['tab' => 'salles'])
            ->with('success', "Salle {$salle->code} ajoutée.");
    }

    public function storeEnseignant(Request $request): RedirectResponse
    {
        $request->merge([
            'matricule_interne' => strtoupper(trim((string) $request->input('matricule_interne'))),
        ]);

        $data = $request->validateWithBag('createEnseignant', [
            'matricule_interne' => ['required', 'string', 'max:24', 'unique:enseignants,matricule_interne'],
            'civilite' => ['required', 'string', 'max:10'],
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['nullable', 'string', 'max:120'],
            'statut' => ['required', 'in:permanent,vacataire,associe'],
            'grade_cames' => ['nullable', 'string', 'in:Assistant,MA,MC,PT'],
            'cts_cames' => ['nullable', 'string', 'in:STI,MPC,SEG,LSH,SJP,SNV'],
            'fonction_actuelle' => ['nullable', 'string', 'max:180'],
        ]);

        $civilite = trim($data['civilite']);
        $nom = strtoupper(trim($data['nom']));
        $prenoms = isset($data['prenoms']) && trim($data['prenoms']) !== '' ? strtoupper(trim($data['prenoms'])) : null;
        $nomAffiche = trim($civilite.' '.$nom.($prenoms ? ' '.$prenoms : ''));

        $ens = Enseignant::create([
            'matricule_interne' => $data['matricule_interne'],
            'civilite' => $civilite,
            'nom' => $nom,
            'prenoms' => $prenoms,
            'nom_affiche_edt' => $nomAffiche,
            'statut' => $data['statut'],
            'grade_cames' => ($data['grade_cames'] ?? null) ?: null,
            'cts_cames' => ($data['cts_cames'] ?? null) ?: null,
            'fonction_actuelle' => isset($data['fonction_actuelle']) && trim($data['fonction_actuelle']) !== ''
                ? trim($data['fonction_actuelle'])
                : null,
        ]);

        $this->auditLogger->log('create_enseignant', $request->user(), Enseignant::class, $ens->id, ['matricule' => $ens->matricule_interne], $request);

        return redirect()->route('admin.referentiel.index', ['tab' => 'enseignants'])
            ->with('success', "Enseignant {$ens->nom_affiche_edt} enregistré (sans login en ligne).");
    }

    public function storeClasse(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validateWithBag('createClasse', [
            'annee_academique_id' => ['required', 'integer', 'exists:annees_academiques,id'],
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
            'niveau' => ['required', 'in:L1,L2,L3'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('classes', 'code')->where(
                    fn ($q) => $q->where('annee_academique_id', (int) $request->input('annee_academique_id')),
                ),
            ],
            'intitule' => ['required', 'string', 'max:150'],
            'batiment_ou_zone' => ['nullable', 'string', 'max:120'],
        ]);

        $filiere = Filiere::findOrFail((int) $data['filiere_id']);

        if ($data['niveau'] === 'L1' && $filiere->code !== 'TC_L1') {
            throw ValidationException::withMessages([
                'filiere_id' => 'En Licence 1 (L1), une classe relève obligatoirement du Tronc Commun L1 (TC_L1).',
            ])->errorBag('createClasse');
        }

        if (in_array($data['niveau'], ['L2', 'L3'], true) && in_array($filiere->code, ['TC_L1', 'TC'], true)) {
            throw ValidationException::withMessages([
                'filiere_id' => 'En L2 et L3, une classe étudiante doit être rattachée à une filière de spécialité (I, IMT ou EEA).',
            ])->errorBag('createClasse');
        }

        $classe = Classe::create([
            'annee_academique_id' => (int) $data['annee_academique_id'],
            'filiere_id' => $filiere->id,
            'code' => $data['code'],
            'intitule' => trim($data['intitule']),
            'niveau' => $data['niveau'],
            'batiment_ou_zone' => isset($data['batiment_ou_zone']) && trim($data['batiment_ou_zone']) !== ''
                ? trim($data['batiment_ou_zone'])
                : null,
        ]);

        $this->auditLogger->log(
            'create_classe',
            $request->user(),
            Classe::class,
            $classe->id,
            ['code' => $classe->code, 'niveau' => $classe->niveau, 'filiere' => $filiere->code],
            $request,
        );

        return redirect()->route('admin.referentiel.index', ['tab' => 'classes'])
            ->with('success', "Classe {$classe->code} ({$classe->niveau} · {$filiere->code}) ajoutée.");
    }

    public function storeUe(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validateWithBag('createUe', [
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
            'filieres_l3_ids' => ['nullable', 'array'],
            'filieres_l3_ids.*' => ['integer', 'exists:filieres,id'],
            'code' => ['required', 'string', 'max:10', 'unique:ues,code'],
            'intitule' => ['required', 'string', 'max:180'],
            'niveau' => ['required', 'in:L1,L2,L3'],
            'semestre' => ['required', 'in:S1,S2,S3,S4,S5,S6'],
            'credits_cect' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        if (! in_array($data['semestre'], self::SEMESTRES_PAR_NIVEAU[$data['niveau']] ?? [], true)) {
            $attendus = implode(' ou ', self::SEMESTRES_PAR_NIVEAU[$data['niveau']] ?? []);
            throw ValidationException::withMessages([
                'semestre' => "Pour le niveau {$data['niveau']}, le semestre doit être {$attendus}.",
            ])->errorBag('createUe');
        }

        $filiere = Filiere::findOrFail((int) $data['filiere_id']);

        if ($data['niveau'] === 'L1') {
            if ($filiere->code !== 'TC_L1') {
                throw ValidationException::withMessages([
                    'filiere_id' => 'En Licence 1 (L1), une UE relève obligatoirement du Tronc Commun L1 (TC_L1).',
                ])->errorBag('createUe');
            }
            $filieresCibles = ['TC_L1'];
        } elseif ($data['niveau'] === 'L2') {
            if ($filiere->code === 'TC_L1') {
                throw ValidationException::withMessages([
                    'filiere_id' => 'En Licence 2 (L2), choisissez le Tronc commun L2 (TC) ou une filière de spécialité (I, IMT ou EEA).',
                ])->errorBag('createUe');
            }
            $filieresCibles = [$filiere->code];
        } else {
            if (in_array($filiere->code, ['TC_L1', 'TC'], true)) {
                throw ValidationException::withMessages([
                    'filiere_id' => 'En Licence 3 (L3), il n’y a plus de cours de Tronc commun : sélectionnez uniquement une filière de spécialité (I, IMT ou EEA).',
                ])->errorBag('createUe');
            }

            $extraIds = array_map('intval', $data['filieres_l3_ids'] ?? []);
            $allIds = array_values(array_unique(array_merge([$filiere->id], $extraIds)));
            $selectedFilieres = Filiere::whereIn('id', $allIds)->get();

            foreach ($selectedFilieres as $selFiliere) {
                if (! in_array($selFiliere->code, Ue::SPECIALITE_CODES, true)) {
                    throw ValidationException::withMessages([
                        'filieres_l3_ids' => 'En Licence 3 (L3), seules les filières de spécialité (I, IMT, EEA) sont autorisées (aucun tronc commun).',
                    ])->errorBag('createUe');
                }
            }

            $selectedCodes = $selectedFilieres->pluck('code')->all();
            $filieresCibles = array_values(array_filter(
                Ue::SPECIALITE_CODES,
                fn (string $code): bool => in_array($code, $selectedCodes, true),
            ));
            $primaryCode = $filieresCibles[0];
            $filiere = $selectedFilieres->firstWhere('code', $primaryCode) ?? $filiere;
        }

        $ue = Ue::create([
            'filiere_id' => $filiere->id,
            'filieres_cibles' => $filieresCibles,
            'code' => $data['code'],
            'intitule' => trim($data['intitule']),
            'niveau' => $data['niveau'],
            'semestre' => $data['semestre'],
            'credits_cect' => $data['credits_cect'] ?? null,
        ]);

        $this->auditLogger->log(
            'create_ue',
            $request->user(),
            Ue::class,
            $ue->id,
            ['code' => $ue->code, 'niveau' => $ue->niveau, 'semestre' => $ue->semestre, 'filieres' => $filieresCibles],
            $request,
        );

        return redirect()->route('admin.referentiel.index', ['tab' => 'maquettes'])
            ->with('success', "UE {$ue->code} créée. Vous pouvez maintenant lui rattacher un ECUE.");
    }

    public function storeEcue(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validateWithBag('createEcue', [
            'ue_id' => ['required', 'integer', 'exists:ues,id'],
            'code' => ['required', 'string', 'max:12', 'unique:ecues,code'],
            'intitule' => ['required', 'string', 'max:180'],
            'vh_cm' => ['required', 'integer', 'min:0', 'max:300'],
            'vh_td' => ['required', 'integer', 'min:0', 'max:300'],
            'vh_tp' => ['required', 'integer', 'min:0', 'max:300'],
            'credits_cect' => ['nullable', 'integer', 'min:1', 'max:30'],
            'has_tp' => ['nullable', 'boolean'],
        ]);

        $totalHeures = (int) $data['vh_cm'] + (int) $data['vh_td'] + (int) $data['vh_tp'];
        if ($totalHeures <= 0) {
            throw ValidationException::withMessages([
                'vh_cm' => 'Le volume horaire total (CM + TD + TP) doit être supérieur à 0 heure.',
            ])->errorBag('createEcue');
        }

        $hasTp = array_key_exists('has_tp', $data) && $data['has_tp'] !== null
            ? (bool) $data['has_tp']
            : ((int) $data['vh_tp']) > 0;

        $ue = Ue::findOrFail((int) $data['ue_id']);

        $ecue = Ecue::create([
            'ue_id' => $ue->id,
            'code' => $data['code'],
            'intitule' => trim($data['intitule']),
            'vh_cm' => (int) $data['vh_cm'],
            'vh_td' => (int) $data['vh_td'],
            'vh_tp' => (int) $data['vh_tp'],
            'credits_cect' => $data['credits_cect'] ?? null,
            'has_tp' => $hasTp,
            'source_donnee' => 'Saisie back-office ITER',
        ]);

        $creditsSum = (int) $ue->ecues()->sum('credits_cect');
        if ($creditsSum > 0) {
            $ue->update(['credits_cect' => $creditsSum]);
        }

        $this->auditLogger->log(
            'create_ecue',
            $request->user(),
            Ecue::class,
            $ecue->id,
            ['code' => $ecue->code, 'ue_code' => $ue->code, 'has_tp' => $ecue->has_tp, 'vh_total' => $totalHeures],
            $request,
        );

        return redirect()->route('admin.referentiel.index', ['tab' => 'maquettes'])
            ->with('success', "ECUE {$ecue->code} ajouté à l’UE {$ue->code} ({$totalHeures}h).");
    }

    public function storeAffectation(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('createAffectation', [
            'annee_academique_id' => ['required', 'integer', 'exists:annees_academiques,id'],
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'ecue_id' => ['required', 'integer', 'exists:ecues,id'],
            'semestre' => ['required', 'in:S1,S2,S3,S4,S5,S6'],
            'enseignant_id' => ['nullable', 'integer', 'exists:enseignants,id'],
            'salle_id' => ['nullable', 'integer', 'exists:salles,id'],
            'creneau_edt' => ['nullable', 'string', 'max:120'],
        ]);

        $classe = Classe::with('filiere')->findOrFail((int) $data['classe_id']);
        $ecue = Ecue::with('ue.filiere')->findOrFail((int) $data['ecue_id']);

        if ($classe->annee_academique_id !== (int) $data['annee_academique_id']) {
            throw ValidationException::withMessages([
                'classe_id' => 'La classe sélectionnée n’appartient pas à cette année académique.',
            ])->errorBag('createAffectation');
        }

        if (! in_array($data['semestre'], self::SEMESTRES_PAR_NIVEAU[$classe->niveau] ?? [], true)) {
            $attendus = implode(' ou ', self::SEMESTRES_PAR_NIVEAU[$classe->niveau] ?? []);
            throw ValidationException::withMessages([
                'semestre' => "Pour la classe {$classe->code} ({$classe->niveau}), le semestre doit être {$attendus}.",
            ])->errorBag('createAffectation');
        }

        if ($ecue->ue->niveau !== $classe->niveau) {
            throw ValidationException::withMessages([
                'ecue_id' => "L’ECUE {$ecue->code} appartient au niveau {$ecue->ue->niveau}, incompatible avec la classe {$classe->code} ({$classe->niveau}).",
            ])->errorBag('createAffectation');
        }

        if ($ecue->ue->semestre !== $data['semestre']) {
            throw ValidationException::withMessages([
                'semestre' => "L’ECUE {$ecue->code} relève du semestre {$ecue->ue->semestre} (et non {$data['semestre']}).",
            ])->errorBag('createAffectation');
        }

        if (! $ecue->ue->acceptsClasse($classe)) {
            $cibles = implode('/', $ecue->ue->filiereCodes());
            $msg = $classe->niveau === 'L2'
                ? "En Licence 2 (L2), la classe {$classe->code} ({$classe->filiere?->code}) ne peut recevoir que des cours de Tronc commun L2 (TC) ou de sa filière ({$classe->filiere?->code}). L’ECUE {$ecue->code} relève de : {$cibles}."
                : "En Licence 3 (L3), il n’y a plus de tronc commun : la classe {$classe->code} ({$classe->filiere?->code}) ne peut recevoir que des cours de sa filière. L’ECUE {$ecue->code} relève de : {$cibles}.";

            throw ValidationException::withMessages([
                'ecue_id' => $msg,
            ])->errorBag('createAffectation');
        }

        $existe = Affectation::where('annee_academique_id', (int) $data['annee_academique_id'])
            ->where('classe_id', $classe->id)
            ->where('ecue_id', $ecue->id)
            ->where('semestre', $data['semestre'])
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'ecue_id' => "Une affectation existe déjà pour {$classe->code} × {$ecue->code} ({$data['semestre']}).",
            ])->errorBag('createAffectation');
        }

        $affectation = Affectation::create([
            'annee_academique_id' => (int) $data['annee_academique_id'],
            'classe_id' => $classe->id,
            'filiere_id' => $classe->filiere_id,
            'ecue_id' => $ecue->id,
            'enseignant_id' => ! empty($data['enseignant_id']) ? (int) $data['enseignant_id'] : null,
            'salle_id' => ! empty($data['salle_id']) ? (int) $data['salle_id'] : null,
            'semestre' => $data['semestre'],
            'creneau_edt' => isset($data['creneau_edt']) && trim($data['creneau_edt']) !== ''
                ? trim($data['creneau_edt'])
                : null,
        ]);

        $this->auditLogger->log(
            'create_affectation',
            $request->user(),
            Affectation::class,
            $affectation->id,
            ['classe' => $classe->code, 'ecue' => $ecue->code, 'semestre' => $affectation->semestre],
            $request,
        );

        return redirect()->route('admin.referentiel.index', ['tab' => 'affectations'])
            ->with('success', "Affectation {$classe->code} × {$ecue->code} ({$affectation->semestre}) créée.");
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
