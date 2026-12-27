<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departement extends Model
{
    protected $table = 'departements';

    protected $fillable = [
        'code',
        'intitule',
        'directeur_nom',
        'directeur_titre',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function filieres(): HasMany
    {
        return $this->hasMany(Filiere::class);
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }

    public function designationsEvaluateurs(): HasMany
    {
        return $this->hasMany(DesignationEvaluateur::class);
    }
}
