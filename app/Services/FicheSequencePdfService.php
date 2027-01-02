<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Affectation;
use App\Models\FicheSequence;
use App\Models\SeanceSequence;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * Génère la Fiche de Séquence officielle UTT-LOKO au format PDF (A4 portrait),
 * soit vierge pré-remplie (Filière, Classe, Intervenant, Discipline) pour signature en salle,
 * soit remplie à partir d'une séance archivée.
 */
class FicheSequencePdfService
{
    /**
     * @return array{binary: string, filename: string}
     */
    public function renderPdf(Affectation $affectation, ?SeanceSequence $seance = null): array
    {
        $affectation->loadMissing([
            'classe.filiere',
            'filiere',
            'ecue.ue',
            'enseignant',
            'ficheSequence',
        ]);

        $vhPrevu = $affectation->ficheSequence?->vh_prevu_total ?: $affectation->ecue->volumeHoraireTotal();
        $totalMinutes = (int) SeanceSequence::where('affectation_id', $affectation->id)->sum('duree_minutes');
        $resteMinutes = max(0, ($vhPrevu * 60) - $totalMinutes);

        $binary = Pdf::loadView('pdf.fiche-sequence-utt-loko', [
            'affectation' => $affectation,
            'seance' => $seance,
            'vhPrevu' => $vhPrevu,
            'cumulFormate' => FicheSequence::formatMinutes($totalMinutes),
            'resteFormate' => FicheSequence::formatMinutes($resteMinutes),
        ])->setPaper('a4', 'portrait')->output();

        $code = Str::slug($affectation->ecue->code.'-'.$affectation->classe->code);
        $filename = $seance !== null
            ? sprintf('fiche-sequence-%s-%s.pdf', $code, $seance->date_seance->format('Ymd'))
            : sprintf('fiche-sequence-modele-%s.pdf', $code);

        return [
            'binary' => $binary,
            'filename' => $filename,
        ];
    }
}
