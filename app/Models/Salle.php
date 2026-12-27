<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $table = 'salles';

    protected $fillable = [
        'code',
        'intitule',
        'batiment_ou_zone',
        'capacite',
    ];

    protected function casts(): array
    {
        return [
            'capacite' => 'integer',
        ];
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function plansActionsPdca(): HasMany
    {
        return $this->hasMany(PlanActionPdca::class);
    }
}
