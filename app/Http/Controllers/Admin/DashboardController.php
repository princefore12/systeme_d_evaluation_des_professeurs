<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Campagne;
use App\Models\Classe;
use App\Models\Ecue;
use App\Models\Enseignant;
use App\Models\FicheSequence;
use App\Models\PlanActionPdca;
use App\Models\Salle;
use App\Models\SoumissionAnonyme;
use App\Models\SyntheseCames;
use App\Models\Ue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        Campagne::cloturerCampagnesExpirees();

        $user = $request->user();

        $affectationsCount = Affectation::count();
        $fichesATemps = FicheSequence::where('statut_depot', FicheSequence::DEPOT_A_TEMPS)->count();
        $fichesRetard = FicheSequence::where('statut_depot', FicheSequence::DEPOT_RETARD)->count();
        $fichesNonDeposees = max(0, $affectationsCount - $fichesATemps - $fichesRetard);

        $ensPermanents = Enseignant::where('statut', Enseignant::STATUT_PERMANENT)->count();
        $ensVacataires = Enseignant::where('statut', Enseignant::STATUT_VACATAIRE)->count();
        $ensAssocies = Enseignant::where('statut', Enseignant::STATUT_ASSOCIE)->count();

        $counts = [
            'enseignants' => Enseignant::count(),
            'enseignants_permanents' => $ensPermanents,
            'enseignants_vacataires' => $ensVacataires,
            'enseignants_associes' => $ensAssocies,
            'ues' => Ue::count(),
            'ecues' => Ecue::count(),
            'ecues_tp' => Ecue::where('has_tp', true)->count(),
            'affectations' => $affectationsCount,
            'affectations_vacantes' => Affectation::whereNull('enseignant_id')->count(),
            'classes' => Classe::count(),
            'salles' => Salle::count(),
            'campagnes_ouvertes' => Campagne::where('statut', Campagne::STATUT_OUVERTE)->count(),
            'fiches_deposees' => $fichesATemps + $fichesRetard,
            'fiches_a_temps' => $fichesATemps,
            'fiches_retard' => $fichesRetard,
            'fiches_non_deposees' => $fichesNonDeposees,
            'syntheses_cames' => SyntheseCames::count(),
            'pdca_ouverts' => PlanActionPdca::where('statut', '!=', PlanActionPdca::STATUT_REALISE)->count(),
            'soumissions_total' => SoumissionAnonyme::count(),
        ];

        $campagnesRecentes = Campagne::with(['anneeAcademique', 'classes'])
            ->withCount(['affectations', 'jetons', 'soumissions'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // 1) Barres groupées : enseignements prévus vs fiches déposées par classe (zéro N+1)
        $repartitionClasses = Classe::withCount([
            'affectations',
            'affectations as fiches_deposees_count' => fn ($q) => $q->whereHas(
                'ficheSequence',
                fn ($fq) => $fq->where('statut_depot', '!=', FicheSequence::DEPOT_NON_DEPOSEE),
            ),
        ])->orderBy('code')->get();

        $chartClassesConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $repartitionClasses->pluck('code')->all(),
                'datasets' => [
                    [
                        'label' => 'Enseignements prévus',
                        'data' => $repartitionClasses->pluck('affectations_count')->all(),
                        'backgroundColor' => '#7F1D1D',
                        'borderRadius' => 5,
                        'maxBarThickness' => 28,
                    ],
                    [
                        'label' => 'Fiches déposées',
                        'data' => $repartitionClasses->pluck('fiches_deposees_count')->all(),
                        'backgroundColor' => '#166534',
                        'borderRadius' => 5,
                        'maxBarThickness' => 28,
                    ],
                ],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => [
                    'legend' => [
                        'display' => true,
                        'position' => 'top',
                        'align' => 'end',
                        'labels' => ['boxWidth' => 12, 'usePointStyle' => true, 'pointStyle' => 'circle'],
                    ],
                ],
                'scales' => [
                    'x' => ['grid' => ['display' => false]],
                    'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
                ],
            ],
        ];

        // 2) Anneau Doughnut : état de contrôle des fiches de séquence
        $chartFichesConfig = [
            'type' => 'doughnut',
            'data' => [
                'labels' => ['Déposées à temps', 'En retard', 'Non déposées'],
                'datasets' => [[
                    'data' => [$fichesATemps, $fichesRetard, $fichesNonDeposees],
                    'backgroundColor' => ['#166534', '#D97706', '#CBD5E1'],
                    'borderColor' => '#FFFFFF',
                    'borderWidth' => 2,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'cutout' => '66%',
                'plugins' => [
                    'legend' => ['display' => false],
                ],
            ],
        ];

        // 3) Anneau Doughnut : structure du corps enseignant ITER
        $chartEnseignantsConfig = [
            'type' => 'doughnut',
            'data' => [
                'labels' => ['Permanents CAMES', 'Vacataires', 'Associés'],
                'datasets' => [[
                    'data' => [$ensPermanents, $ensVacataires, $ensAssocies],
                    'backgroundColor' => ['#7F1D1D', '#1E293B', '#D97706'],
                    'borderColor' => '#FFFFFF',
                    'borderWidth' => 2,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'cutout' => '66%',
                'plugins' => [
                    'legend' => ['display' => false],
                ],
            ],
        ];

        return view('admin.dashboard', [
            'user' => $user,
            'counts' => $counts,
            'campagnesRecentes' => $campagnesRecentes,
            'chartConfig' => $chartClassesConfig,
            'chartClassesConfig' => $chartClassesConfig,
            'chartFichesConfig' => $chartFichesConfig,
            'chartEnseignantsConfig' => $chartEnseignantsConfig,
        ]);
    }
}
