<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $table = 'questions';

    public const VOLET_ECUE_CAMES = 'ecue_cames';

    public const VOLET_ECUE_ITER = 'ecue_iter';

    public const VOLET_ECUE_TP = 'ecue_tp';

    public const VOLET_ORG = 'org';

    public const VOLET_INFRA = 'infra';

    public const TYPE_LIKERT = 'likert_4_na';

    public const TYPE_OUVERTE = 'texte_ouvert';

    protected $fillable = [
        'code',
        'volet',
        'rubrique_cames',
        'libelle',
        'libelle_synthese_cames',
        'type_reponse',
        'inclure_fiche_synthese_cames',
        'requiert_tp',
        'ordre_affichage',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'inclure_fiche_synthese_cames' => 'boolean',
            'requiert_tp' => 'boolean',
            'ordre_affichage' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function reponsesDetails(): HasMany
    {
        return $this->hasMany(ReponseDetail::class);
    }

    public function scopeActives(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('ordre_affichage');
    }

    public function scopePourFicheCames(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('type_reponse', self::TYPE_LIKERT)
            ->where('inclure_fiche_synthese_cames', true)
            ->orderBy('ordre_affichage');
    }

    public function scopeVoletEcue(Builder $query, bool $hasTp): Builder
    {
        return $query->where('is_active', true)
            ->whereIn('volet', $hasTp
                ? [self::VOLET_ECUE_CAMES, self::VOLET_ECUE_ITER, self::VOLET_ECUE_TP]
                : [self::VOLET_ECUE_CAMES, self::VOLET_ECUE_ITER])
            ->orderBy('ordre_affichage');
    }

    public function scopeVoletSemestriel(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereIn('volet', [self::VOLET_ORG, self::VOLET_INFRA])
            ->orderBy('ordre_affichage');
    }
}
