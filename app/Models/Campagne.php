<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Campagne extends Model
{
    protected $table = 'campagnes';

    public const STATUT_BROUILLON = 'brouillon';

    public const STATUT_OUVERTE = 'ouverte';

    public const STATUT_CLOTUREE = 'cloturee';

    public const CIBLE_TOUS = 'tous';

    public const CIBLE_PERMANENTS = 'permanents_uniquement';

    protected $fillable = [
        'annee_academique_id',
        'departement_id',
        'titre',
        'semestre',
        'cible_enseignants',
        'inclure_volet_semestriel',
        'statut',
        'date_ouverture',
        'date_cloture',
        'seuil_k_anonymat',
        'seuil_alerte_participation_pct',
        'plafond_echantillon_cames',
    ];

    protected function casts(): array
    {
        return [
            'inclure_volet_semestriel' => 'boolean',
            'date_ouverture' => 'datetime',
            'date_cloture' => 'datetime',
            'seuil_k_anonymat' => 'integer',
            'seuil_alerte_participation_pct' => 'integer',
            'plafond_echantillon_cames' => 'integer',
        ];
    }

    public function anneeAcademique(): BelongsTo
    {
        return $this->belongsTo(AnneeAcademique::class);
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classe::class, 'campagne_classes')
            ->withPivot('effectif_attendu');
    }

    public function affectations(): BelongsToMany
    {
        return $this->belongsToMany(Affectation::class, 'campagne_affectations');
    }

    public function jetons(): HasMany
    {
        return $this->hasMany(JetonEvaluation::class);
    }

    public function emargements(): HasMany
    {
        return $this->hasMany(EmargementJeton::class);
    }

    public function soumissions(): HasMany
    {
        return $this->hasMany(SoumissionAnonyme::class);
    }

    public function synthesesCames(): HasMany
    {
        return $this->hasMany(SyntheseCames::class);
    }

    public function plansActionsPdca(): HasMany
    {
        return $this->hasMany(PlanActionPdca::class);
    }

    public function estExpiree(): bool
    {
        return $this->date_cloture !== null && now()->greaterThan($this->date_cloture);
    }

    public function estOuverte(): bool
    {
        return $this->statut === self::STATUT_OUVERTE && ! $this->estExpiree();
    }

    public function cloturerSiExpiree(): bool
    {
        if ($this->statut !== self::STATUT_OUVERTE || ! $this->estExpiree()) {
            return false;
        }

        $closed = DB::transaction(function (): bool {
            /** @var self|null $locked */
            $locked = self::where('id', $this->id)->lockForUpdate()->first();
            if ($locked === null || $locked->statut !== self::STATUT_OUVERTE || ! $locked->estExpiree()) {
                return false;
            }

            $locked->update([
                'statut' => self::STATUT_CLOTUREE,
            ]);

            JetonEvaluation::where('campagne_id', $locked->id)
                ->where('is_epuise', false)
                ->update([
                    'is_epuise' => true,
                    'epuise_date' => now()->toDateString(),
                ]);

            return true;
        });

        if ($closed) {
            $this->statut = self::STATUT_CLOTUREE;
        }

        return $closed;
    }

    public static function cloturerCampagnesExpirees(): int
    {
        $expirees = self::where('statut', self::STATUT_OUVERTE)
            ->whereNotNull('date_cloture')
            ->where('date_cloture', '<', now())
            ->get();

        $count = 0;
        foreach ($expirees as $campagne) {
            if ($campagne->cloturerSiExpiree()) {
                $count++;
            }
        }

        return $count;
    }

    public function estEligibleCames(): bool
    {
        return $this->cible_enseignants === self::CIBLE_PERMANENTS;
    }

    public function effectifAttenduPourClasse(int $classeId): int
    {
        $classe = $this->relationLoaded('classes')
            ? $this->classes->firstWhere('id', $classeId)
            : $this->classes()->where('classes.id', $classeId)->first();

        return (int) ($classe?->pivot?->effectif_attendu ?? 0);
    }

    public static function margeRemplacementJetons(int $effectifAttendu): int
    {
        if ($effectifAttendu <= 0) {
            return 0;
        }

        return min(15, max(3, (int) ceil($effectifAttendu * 0.20)));
    }

    public static function plafondEmissionJetons(int $effectifAttendu): int
    {
        if ($effectifAttendu <= 0) {
            return 0;
        }

        return $effectifAttendu + self::margeRemplacementJetons($effectifAttendu);
    }
}
