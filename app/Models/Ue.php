<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ue extends Model
{
    protected $table = 'ues';

    protected $fillable = [
        'filiere_id',
        'code',
        'intitule',
        'niveau',
        'semestre',
        'credits_cect',
    ];

    protected function casts(): array
    {
        return [
            'credits_cect' => 'integer',
        ];
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function ecues(): HasMany
    {
        return $this->hasMany(Ecue::class);
    }
}
