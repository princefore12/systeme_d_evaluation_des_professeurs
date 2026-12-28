<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\FicheSequence;
use App\Models\Filiere;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Contrôle administratif des fiches de séquence déposées (cadrage M. CAMARA).
 * Zéro compte enseignant : saisie et vérification par Direction ITER / RF / Scolarité.
 */
class FicheSequenceController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filiereId = $request->query('filiere_id');

        $query = Affectation::with(['classe.filiere', 'filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence.controlePar'])
            ->orderBy('classe_id')
            ->orderBy('ecue_id');

        if ($user->isEvaluateur()) {
            abort_if($user->filiere_id === null, 403, 'Aucune filière n’est rattachée à votre compte évaluateur.');
            $query->where(function ($q) use ($user): void {
                $q->where('filiere_id', $user->filiere_id)
                    ->orWhereHas('classe', fn ($cq) => $cq->where('filiere_id', $user->filiere_id));
            });
        } elseif ($filiereId) {
            $query->where('filiere_id', (int) $filiereId);
        }

        return view('admin.fiches-sequences.index', [
            'affectations' => $query->get(),
            'filieres' => Filiere::orderBy('code')->get(),
            'filiereId' => $filiereId,
        ]);
    }

    public function edit(Request $request, Affectation $affectation): View
    {
        $user = $request->user();
        if ($user->isEvaluateur()) {
            abort_unless($user->canAccessAffectation($affectation), 403);
        }

        $affectation->load(['classe.filiere', 'ecue.ue', 'enseignant', 'salle', 'ficheSequence']);
        $vhPrevuDefaut = $affectation->ecue->volumeHoraireTotal();

        return view('admin.fiches-sequences.edit', [
            'affectation' => $affectation,
            'fiche' => $affectation->ficheSequence,
            'vhPrevuDefaut' => $vhPrevuDefaut,
        ]);
    }

    public function update(Request $request, Affectation $affectation): RedirectResponse
    {
        $user = $request->user();
        if ($user->isEvaluateur()) {
            abort_unless($user->canAccessAffectation($affectation), 403);
        }

        $data = $request->validate([
            'statut_depot' => ['required', 'in:non_deposee,deposee_retard,deposee_a_temps'],
            'date_depot' => ['nullable', 'date'],
            'qualite_remplissage' => ['nullable', 'in:incomplet,partiel,complet'],
            'vh_prevu_total' => ['required', 'integer', 'min:0', 'max:500'],
            'vh_realise_total' => ['required', 'integer', 'min:0', 'max:500'],
            'couverture_notions' => ['nullable', 'in:non,partielle,complete'],
            'observations_direction' => ['nullable', 'string', 'max:2000'],
            'scan_fiche' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $payload = [
            'statut_depot' => $data['statut_depot'],
            'date_depot' => $data['date_depot'] ?: null,
            'qualite_remplissage' => $data['qualite_remplissage'] ?: null,
            'vh_prevu_total' => (int) $data['vh_prevu_total'],
            'vh_realise_total' => (int) $data['vh_realise_total'],
            'couverture_notions' => $data['couverture_notions'] ?: null,
            'observations_direction' => $data['observations_direction'] ?: null,
            'controle_par_user_id' => $user->id,
            'date_controle' => now()->toDateString(),
        ];

        if ($request->hasFile('scan_fiche')) {
            $payload['scan_fiche_path'] = $request->file('scan_fiche')->store('fiches_sequences', 'local');
        }

        $fiche = FicheSequence::updateOrCreate(
            ['affectation_id' => $affectation->id],
            $payload,
        );

        $this->auditLogger->log(
            'update_fiche_sequence',
            $user,
            FicheSequence::class,
            $fiche->id,
            ['affectation_id' => $affectation->id, 'statut_depot' => $fiche->statut_depot],
            $request,
        );

        return redirect()->route('admin.fiches-sequences.index')
            ->with('success', "Fiche de séquence {$affectation->ecue->code} ({$affectation->classe->code}) mise à jour.");
    }
   public function download(Request $request, Affectation $affectation)
{
    $user = $request->user();

    if ($user->isEvaluateur()) {
        abort_unless($user->canAccessAffectation($affectation), 403);
    }

    $fiche = $affectation->ficheSequence;

    abort_unless($fiche !== null, 404, 'Fiche de séquence introuvable.');
    abort_unless($fiche->scan_fiche_path, 404, 'Aucun scan disponible.');

    $path = $fiche->scan_fiche_path;

    abort_unless(
        Storage::disk('local')->exists($path),
        404,
        'Fichier introuvable.'
    );

    $this->auditLogger->log(
        'download_fiche_sequence',
        $user,
        FicheSequence::class,
        $fiche->id,
        ['affectation_id' => $affectation->id],
        $request,
    );

    return Storage::disk('local')->download(
        $path,
        'fiche-sequence-'.$affectation->id.'.'.pathinfo($path, PATHINFO_EXTENSION),
    );
}

}
