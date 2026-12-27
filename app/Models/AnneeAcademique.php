<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnneeAcademique extends Model
{
    protected $table = 'annees_academiques';

    protected $fillable = [
        'libelle',
        'date_debut',
        'date_fin',
        'is_courante',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'is_courante' => 'boolean',
        ];
    }

    public function scopeCourante(Builder $query): Builder
    {
        return $query->where('is_courante', true);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }
}
