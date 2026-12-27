<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pass de campagne jetable (1 par étudiant, zéro nom, zéro matricule, zéro FK vers l'urne).
 */
class JetonEvaluation extends Model
{
    protected $table = 'jetons_evaluation';

    public $timestamps = false;

    protected $fillable = [
        'token_hash',
        'campagne_id',
        'classe_id',
        'lot_reference',
        'is_epuise',
        'epuise_date',
        'created_date',
    ];

    protected function casts(): array
    {
        return [
            'is_epuise' => 'boolean',
            'epuise_date' => 'date',
            'created_date' => 'date',
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function emargements(): HasMany
    {
        return $this->hasMany(EmargementJeton::class, 'jeton_id');
    }

    public static function hashCode(string $rawCode): string
    {
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $rawCode));

        return hash('sha256', $normalized);
    }
}
