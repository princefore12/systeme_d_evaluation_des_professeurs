<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class DesignationEvaluateur extends Model
{
    protected $table = 'designations_evaluateurs';

    protected $fillable = [
        'user_id',
        'departement_id',
        'annee_academique_id',
        'reference_lettre',
        'date_signature_lettre',
        'autorite_signataire',
        'fichier_lettre_path',
    ];

    protected function casts(): array
    {
        return [
            'date_signature_lettre' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function anneeAcademique(): BelongsTo
    {
        return $this->belongsTo(AnneeAcademique::class);
    }

    public function synthesesCames(): HasMany
    {
        return $this->hasMany(SyntheseCames::class);
    }

    /**
     * Règle impérative Note CAMES 139.2025 : antériorité stricte.
     */
    public function estAnterieureA(Carbon|string $dateFicheSynthese): bool
    {
        $cible = $dateFicheSynthese instanceof Carbon
            ? $dateFicheSynthese->copy()->startOfDay()
            : Carbon::parse($dateFicheSynthese)->startOfDay();

        return $this->date_signature_lettre->copy()->startOfDay()->lt($cible);
    }
}
