<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use App\Models\AnneeAcademique;
use App\Models\Departement;
use App\Models\DesignationEvaluateur;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DesignationEvaluateurController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(): View
    {
        $designations = DesignationEvaluateur::with(['user', 'departement', 'anneeAcademique'])
            ->orderByDesc('date_signature_lettre')
            ->get();

        $evaluateurs = User::whereIn('role', [User::ROLE_DIRECTION_ITER, User::ROLE_EVALUATEUR])
            ->where('is_actif', true)
            ->orderBy('nom_complet')
            ->get();

        $annees = AnneeAcademique::orderByDesc('libelle')->get();

        return view('admin.designations.index', [
            'designations' => $designations,
            'evaluateurs' => $evaluateurs,
            'annees' => $annees,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'annee_academique_id' => ['required', 'exists:annees_academiques,id'],
            'reference_lettre' => ['required', 'string', 'max:80'],
            'date_signature_lettre' => ['required', 'date'],
            'autorite_signataire' => ['required', 'string', 'max:150'],
            'fichier_lettre' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $departement = Departement::where('code', 'ITER')->firstOrFail();
        $path = $request->hasFile('fichier_lettre')
            ? $request->file('fichier_lettre')->store('designations', 'local')
            : null;

        $designation = DesignationEvaluateur::create([
            'user_id' => $data['user_id'],
            'departement_id' => $departement->id,
            'annee_academique_id' => $data['annee_academique_id'],
            'reference_lettre' => trim($data['reference_lettre']),
            'date_signature_lettre' => $data['date_signature_lettre'],
            'autorite_signataire' => trim($data['autorite_signataire']),
            'fichier_lettre_path' => $path,
        ]);

        $this->auditLogger->log(
            'create_designation_cames',
            $request->user(),
            DesignationEvaluateur::class,
            $designation->id,
            [
                'reference_lettre' => $designation->reference_lettre,
                'date_signature_lettre' => $designation->date_signature_lettre->toDateString(),
            ],
            $request,
        );

        return redirect()->route('admin.designations.index')
            ->with('success', 'Lettre de désignation enregistrée (Note CAMES 139.2025).');
    }
    public function download(Request $request, DesignationEvaluateur $designation)
{
    $path = $designation->fichier_lettre_path;

    abort_unless($path, 404, 'Aucune lettre de désignation disponible.');

    abort_unless(
        Storage::disk('local')->exists($path),
        404,
        'Fichier introuvable.'
    );

    $this->auditLogger->log(
        'download_lettre_designation',
        $request->user(),
        DesignationEvaluateur::class,
        $designation->id,
        ['reference_lettre' => $designation->reference_lettre],
        $request,
    );

    return Storage::disk('local')->download(
        $path,
        'lettre-designation-'.$designation->id.'.'.pathinfo($path, PATHINFO_EXTENSION),
    );
}
}
