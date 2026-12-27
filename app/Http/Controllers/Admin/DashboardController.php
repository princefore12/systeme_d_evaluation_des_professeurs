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
        $user = $request->user();

        $counts = [
            'enseignants' => Enseignant::count(),
            'enseignants_permanents' => Enseignant::where('statut', Enseignant::STATUT_PERMANENT)->count(),
            'ues' => Ue::count(),
            'ecues' => Ecue::count(),
            'ecues_tp' => Ecue::where('has_tp', true)->count(),
            'affectations' => Affectation::count(),
            'affectations_vacantes' => Affectation::whereNull('enseignant_id')->count(),
            'classes' => Classe::count(),
            'salles' => Salle::count(),
            'campagnes_ouvertes' => Campagne::where('statut', Campagne::STATUT_OUVERTE)->count(),
            'fiches_deposees' => FicheSequence::where('statut_depot', '!=', FicheSequence::DEPOT_NON_DEPOSEE)->count(),
            'syntheses_cames' => SyntheseCames::count(),
            'pdca_ouverts' => PlanActionPdca::where('statut', '!=', PlanActionPdca::STATUT_REALISE)->count(),
            'soumissions_total' => SoumissionAnonyme::count(),
        ];

        $campagnesRecentes = Campagne::with(['anneeAcademique', 'classes'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Chart.js data : répartition des 108 affectations par classe (hors résultats pour admin_scolarite)
        $repartitionClasses = Classe::withCount('affectations')
            ->orderBy('code')
            ->get();

        $chartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $repartitionClasses->pluck('code')->all(),
                'datasets' => [[
                    'label' => 'Affectations (ECUE) par classe',
                    'data' => $repartitionClasses->pluck('affectations_count')->all(),
                    'backgroundColor' => '#7F1D1D',
                    'borderRadius' => 4,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            ],
        ];

        return view('admin.dashboard', [
            'user' => $user,
            'counts' => $counts,
            'campagnesRecentes' => $campagnesRecentes,
            'chartConfig' => $chartConfig,
        ]);
    }
}
