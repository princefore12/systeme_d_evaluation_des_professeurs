<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasRandomBigIntPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Urne strictement anonyme (ARTCI — Loi n° 2013-450) :
 * PK aléatoire non séquentielle, ZÉRO jeton_id, ZÉRO etudiant_id, ZÉRO IP, ZÉRO User-Agent, ZÉRO horodatage fin.
 */
class SoumissionAnonyme extends Model
{
    use HasRandomBigIntPrimaryKey;

    protected $table = 'soumissions_anonymes';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'uuid',
        'campagne_id',
        'type_volet',
        'affectation_id',
        'classe_id',
        'filiere_id',
        'submitted_date',
        'suspect_uniforme',
    ];

    protected function casts(): array
    {
        return [
            'submitted_date' => 'date',
            'suspect_uniforme' => 'boolean',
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

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReponseDetail::class, 'soumission_id');
    }
}
