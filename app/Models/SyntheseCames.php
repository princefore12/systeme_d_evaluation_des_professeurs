<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyntheseCames extends Model
{
    protected $table = 'syntheses_cames';

    public const STATUT_BROUILLON = 'brouillon';

    public const STATUT_VALIDEE = 'validee';

    public const STATUT_REMISE_ENTRETIEN = 'remise_entretien';

    protected $fillable = [
        'campagne_id',
        'affectation_id',
        'designation_evaluateur_id',
        'evaluateur_pedagogique_nom',
        'effectif_echantillon_retenu',
        'graine_echantillonnage',
        'encadre_forts',
        'encadre_ameliorer',
        'encadre_remarques',
        'code_ethique_cames_accepte',
        'date_fiche_synthese',
        'statut',
        'pdf_path',
        'pdf_sha256',
        'date_remise_entretien',
    ];

    protected function casts(): array
    {
        return [
            'effectif_echantillon_retenu' => 'integer',
            'code_ethique_cames_accepte' => 'boolean',
            'date_fiche_synthese' => 'date',
            'date_remise_entretien' => 'date',
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }

    public function designationEvaluateur(): BelongsTo
    {
        return $this->belongsTo(DesignationEvaluateur::class);
    }

    public function estVerrouillee(): bool
    {
        return in_array($this->statut, [self::STATUT_VALIDEE, self::STATUT_REMISE_ENTRETIEN], true);
    }
}
