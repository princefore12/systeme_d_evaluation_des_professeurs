<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Comptes back-office uniquement (2 rôles RBAC : Directeur ITER & Responsable de Filière ITER).
 * Aucun compte enseignant ni étudiant n'est autorisé.
 */
class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_DIRECTION_ITER = 'direction_iter';

    public const ROLE_EVALUATEUR = 'evaluateur_responsable';

    public const ROLES = [
        self::ROLE_DIRECTION_ITER,
        self::ROLE_EVALUATEUR,
    ];

    protected $fillable = [
        'username',
        'email',
        'password',
        'nom_complet',
        'role',
        'fonction_qualite',
        'filiere_id',
        'enseignant_lie_id',
        'is_actif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_actif' => 'boolean',
        ];
    }

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }

    public function enseignantLie(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'enseignant_lie_id');
    }

    public function designations(): HasMany
    {
        return $this->hasMany(DesignationEvaluateur::class);
    }

    public function fichesControlees(): HasMany
    {
        return $this->hasMany(FicheSequence::class, 'controle_par_user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isDirection(): bool
    {
        return $this->role === self::ROLE_DIRECTION_ITER;
    }

    public function isEvaluateur(): bool
    {
        return $this->role === self::ROLE_EVALUATEUR;
    }

    public function canAccessAffectation(Affectation $affectation): bool
    {
        if ($this->isDirection()) {
            return true;
        }

        if ($this->isEvaluateur()) {
            // RF général ITER (filiere_id = null) : accès complet à TC, I, IMT et EEA (L1 à L3)
            if ($this->filiere_id === null) {
                return true;
            }

            if ($affectation->filiere_id === $this->filiere_id) {
                return true;
            }

            // Cours transversaux (TC / TC_L1) dispensés dans une classe rattachée à sa filière
            return $affectation->classe?->filiere_id === $this->filiere_id;
        }

        return false;
    }

    public function canEvaluateForCames(Affectation $affectation): bool
    {
        if (! $this->hasRole(self::ROLE_DIRECTION_ITER, self::ROLE_EVALUATEUR)) {
            return false;
        }

        // Anti-auto-évaluation stricte (Note CAMES 139.2025)
        if ($this->enseignant_lie_id !== null && $affectation->enseignant_id === $this->enseignant_lie_id) {
            return false;
        }

        return $this->canAccessAffectation($affectation);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_DIRECTION_ITER => 'Directeur ITER',
            self::ROLE_EVALUATEUR => 'Responsable de Filière ITER',
            default => $this->role,
        };
    }
}
