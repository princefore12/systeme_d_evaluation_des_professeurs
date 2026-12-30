<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Affectation extends Model
{
    protected $table = 'affectations';

    protected $fillable = [
        'annee_academique_id',
        'classe_id',
        'filiere_id',
        'ecue_id',
        'enseignant_id',
        'salle_id',
        'semestre',
        'creneau_edt',
        'contexte_notes',
    ];

    public function anneeAcademique(): BelongsTo
    {
        return $this->belongsTo(AnneeAcademique::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function ecue(): BelongsTo
    {
        return $this->belongsTo(Ecue::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function campagnes(): BelongsToMany
    {
        return $this->belongsToMany(Campagne::class, 'campagne_affectations');
    }

    public function ficheSequence(): HasOne
    {
        return $this->hasOne(FicheSequence::class);
    }

    public function seancesSequences(): HasMany
    {
        return $this->hasMany(SeanceSequence::class)
            ->orderBy('date_seance')
            ->orderBy('heure_debut')
            ->orderBy('id');
    }

    public function synthesesCames(): HasMany
    {
        return $this->hasMany(SyntheseCames::class);
    }

    public function estComplete(): bool
    {
        return $this->enseignant_id !== null;
    }
}
