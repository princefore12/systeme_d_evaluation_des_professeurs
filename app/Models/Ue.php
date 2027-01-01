<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ue extends Model
{
    /**
     * @var list<string>
     */
    public const SPECIALITE_CODES = ['I', 'IMT', 'EEA'];

    protected $table = 'ues';

    protected $fillable = [
        'filiere_id',
        'filieres_cibles',
        'code',
        'intitule',
        'niveau',
        'semestre',
        'credits_cect',
    ];

    protected function casts(): array
    {
        return [
            'filieres_cibles' => 'array',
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

    /**
     * Retourne la liste normalisée et unique des codes de filières rattachés à cette UE.
     * En L1 : toujours ['TC_L1']. En L3 : TC et TC_L1 sont systématiquement exclus.
     *
     * @return list<string>
     */
    public function filiereCodes(): array
    {
        if ($this->niveau === 'L1') {
            return ['TC_L1'];
        }

        $raw = is_array($this->filieres_cibles) && $this->filieres_cibles !== []
            ? $this->filieres_cibles
            : array_filter([$this->filiere?->code]);

        $normalized = [];
        foreach ($raw as $code) {
            $upper = strtoupper(trim((string) $code));
            if ($upper === '' || in_array($upper, $normalized, true)) {
                continue;
            }
            $normalized[] = $upper;
        }

        if ($this->niveau === 'L3') {
            $filtered = array_values(array_filter(
                $normalized,
                fn (string $code): bool => ! in_array($code, ['TC', 'TC_L1'], true),
            ));

            if ($filtered !== []) {
                return $filtered;
            }

            $fallback = strtoupper((string) ($this->filiere?->code ?? ''));

            return in_array($fallback, self::SPECIALITE_CODES, true) ? [$fallback] : [];
        }

        return $normalized;
    }

    public function isTroncCommunL1(): bool
    {
        return $this->niveau === 'L1';
    }

    public function isTroncCommunL2(): bool
    {
        return $this->niveau === 'L2' && in_array('TC', $this->filiereCodes(), true);
    }

    public function acceptsClasse(Classe $classe): bool
    {
        if ($this->niveau !== $classe->niveau) {
            return false;
        }

        $classe->loadMissing('filiere');
        $classeCode = strtoupper((string) ($classe->filiere?->code ?? ''));

        if ($this->niveau === 'L1') {
            return $classeCode === 'TC_L1';
        }

        if ($this->niveau === 'L2') {
            return $this->isTroncCommunL2()
                || ($classeCode !== '' && in_array($classeCode, $this->filiereCodes(), true));
        }

        if ($this->niveau === 'L3') {
            return $classeCode !== ''
                && in_array($classeCode, self::SPECIALITE_CODES, true)
                && in_array($classeCode, $this->filiereCodes(), true);
        }

        return false;
    }
}
