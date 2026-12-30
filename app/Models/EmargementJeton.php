<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasRandomBigIntPrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace anti-double-vote uniquement (DATE tronquée sans heure, PK aléatoire non séquentielle, AUCUNE FK vers soumissions_anonymes).
 */
class EmargementJeton extends Model
{
    use HasRandomBigIntPrimaryKey;

    protected $table = 'emargements_jeton';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    public const VOLET_ECUE = 'ecue';

    public const VOLET_SEMESTRIEL = 'semestriel';

    protected $fillable = [
        'id',
        'jeton_id',
        'campagne_id',
        'type_volet',
        'affectation_id',
        'emarge_date',
    ];

    protected function casts(): array
    {
        return [
            'emarge_date' => 'date',
        ];
    }

    public function jeton(): BelongsTo
    {
        return $this->belongsTo(JetonEvaluation::class, 'jeton_id');
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }
}
