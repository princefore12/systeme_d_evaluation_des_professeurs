<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ecue extends Model
{
    protected $table = 'ecues';

    protected $fillable = [
        'ue_id',
        'code',
        'intitule',
        'vh_cm',
        'vh_td',
        'vh_tp',
        'credits_cect',
        'has_tp',
        'source_donnee',
    ];

    protected function casts(): array
    {
        return [
            'vh_cm' => 'integer',
            'vh_td' => 'integer',
            'vh_tp' => 'integer',
            'credits_cect' => 'integer',
            'has_tp' => 'boolean',
        ];
    }

    public function ue(): BelongsTo
    {
        return $this->belongsTo(Ue::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function requiertBlocTp(): bool
    {
        return $this->has_tp;
    }

    public function volumeHoraireTotal(): int
    {
        return $this->vh_cm + $this->vh_td + $this->vh_tp;
    }
}
