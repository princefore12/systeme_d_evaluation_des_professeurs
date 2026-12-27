<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReponseDetail extends Model
{
    protected $table = 'reponses_details';

    public $timestamps = false;

    protected $fillable = [
        'soumission_id',
        'question_id',
        'valeur_numerique',
        'valeur_texte',
        'masquer_impression',
    ];

    protected function casts(): array
    {
        return [
            'valeur_numerique' => 'integer',
            'masquer_impression' => 'boolean',
        ];
    }

    public function soumission(): BelongsTo
    {
        return $this->belongsTo(SoumissionAnonyme::class, 'soumission_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function estSansObjet(): bool
    {
        return $this->valeur_numerique === null && $this->valeur_texte === null;
    }
}
