<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fiche de séquence individuelle remplie et signée à chaque séance de cours UTT-LOKO.
 * Saisie administrative par le RF ou le Directeur (aucun compte enseignant en ligne).
 */
class SeanceSequence extends Model
{
    protected $table = 'seances_sequences';

    protected $fillable = [
        'affectation_id',
        'date_seance',
        'heure_debut',
        'heure_fin',
        'plage_horaire',
        'duree_minutes',
        'intervenant_nom_complet',
        'est_signee',
        'contenu',
        'evenement_perturbateur',
        'scan_seance_path',
        'saisi_par_user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_seance' => 'date',
            'duree_minutes' => 'integer',
            'est_signee' => 'boolean',
        ];
    }

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par_user_id');
    }

    public function dureeFormatee(): string
    {
        return FicheSequence::formatMinutes($this->duree_minutes);
    }

    public function hasEvenementPerturbateur(): bool
    {
        return trim((string) ($this->evenement_perturbateur ?? '')) !== '';
    }
}
