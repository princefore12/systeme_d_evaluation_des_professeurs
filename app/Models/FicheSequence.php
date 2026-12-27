<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contrôle administratif des fiches de séquence déposées (cadrage M. CAMARA, zéro login enseignant).
 */
class FicheSequence extends Model
{
    protected $table = 'fiches_sequences';

    public const DEPOT_NON_DEPOSEE = 'non_deposee';

    public const DEPOT_RETARD = 'deposee_retard';

    public const DEPOT_A_TEMPS = 'deposee_a_temps';

    public const QUALITE_INCOMPLET = 'incomplet';

    public const QUALITE_PARTIEL = 'partiel';

    public const QUALITE_COMPLET = 'complet';

    public const COUVERTURE_NON = 'non';

    public const COUVERTURE_PARTIELLE = 'partielle';

    public const COUVERTURE_COMPLETE = 'complete';

    protected $fillable = [
        'affectation_id',
        'statut_depot',
        'date_depot',
        'qualite_remplissage',
        'vh_prevu_total',
        'vh_realise_total',
        'couverture_notions',
        'scan_fiche_path',
        'observations_direction',
        'controle_par_user_id',
        'date_controle',
    ];

    protected function casts(): array
    {
        return [
            'date_depot' => 'date',
            'date_controle' => 'date',
            'vh_prevu_total' => 'integer',
            'vh_realise_total' => 'integer',
        ];
    }

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }

    public function controlePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'controle_par_user_id');
    }

    public function tauxExecutionHoraire(): ?float
    {
        if ($this->vh_prevu_total <= 0) {
            return null;
        }

        return round(($this->vh_realise_total / $this->vh_prevu_total) * 100, 1);
    }

    public function statutLabel(): string
    {
        return match ($this->statut_depot) {
            self::DEPOT_A_TEMPS => 'Déposée à temps',
            self::DEPOT_RETARD => 'Déposée en retard',
            default => 'Non déposée',
        };
    }
}
