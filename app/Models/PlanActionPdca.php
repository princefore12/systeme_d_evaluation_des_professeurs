<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Preuve officielle DGQE C.1.4.6.5 — suivi interne Direction ITER / CIAQ.
 */
class PlanActionPdca extends Model
{
    protected $table = 'plans_actions_pdca';

    public const STATUT_PLANIFIE = 'planifie';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_REALISE = 'realise';

    public const AXES = [
        'pedagogie' => 'Pédagogie & contenu',
        'tp' => 'Travaux pratiques (TP)',
        'organisation' => 'Organisation des cours',
        'infrastructure' => 'Infrastructures & salles',
        'supports' => 'Supports & outils numériques',
    ];

    protected $fillable = [
        'campagne_id',
        'filiere_id',
        'affectation_id',
        'salle_id',
        'axe_concerne',
        'constat',
        'action_decidee',
        'responsable_user_id',
        'echeance',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'echeance' => 'date',
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_user_id');
    }
}
