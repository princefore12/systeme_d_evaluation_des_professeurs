<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Entité métier pure — aucun login ni accès en ligne (décisions Q18, Q19 : JAMAIS, Q20 : NON).
 */
class Enseignant extends Model
{
    protected $table = 'enseignants';

    public const STATUT_PERMANENT = 'permanent';

    public const STATUT_VACATAIRE = 'vacataire';

    public const STATUT_ASSOCIE = 'associe';

    protected $fillable = [
        'matricule_interne',
        'civilite',
        'nom',
        'prenoms',
        'nom_affiche_edt',
        'statut',
        'grade_cames',
        'cts_cames',
        'fonction_actuelle',
    ];

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function isPermanentCames(): bool
    {
        return $this->statut === self::STATUT_PERMANENT;
    }

    public function nomComplet(): string
    {
        $parts = array_filter([$this->civilite, $this->nom, $this->prenoms]);

        return trim(implode(' ', $parts)) ?: $this->nom_affiche_edt;
    }
}
