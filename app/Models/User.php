<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Comptes back-office uniquement (4 rôles RBAC).
 * Aucun compte enseignant ni étudiant n'est autorisé (Q18, Q19 : JAMAIS, Q20 : NON).
 */
class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN_SCOLARITE = 'admin_scolarite';

    public const ROLE_DIRECTION_ITER = 'direction_iter';

    public const ROLE_EVALUATEUR = 'evaluateur_responsable';

    public const ROLE_CIAQ = 'ciaq';

    public const ROLES = [
        self::ROLE_ADMIN_SCOLARITE,
        self::ROLE_DIRECTION_ITER,
        self::ROLE_EVALUATEUR,
        self::ROLE_CIAQ,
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

    public function isAdminScolarite(): bool
    {
        return $this->role === self::ROLE_ADMIN_SCOLARITE;
    }

    public function isEvaluateur(): bool
    {
        return $this->role === self::ROLE_EVALUATEUR;
    }

    public function isCiaq(): bool
    {
        return $this->role === self::ROLE_CIAQ;
    }

    public function canAccessAffectation(Affectation $affectation): bool
    {
        if ($this->isDirection() || $this->isCiaq()) {
            return true;
        }

        if ($this->isEvaluateur() && $this->filiere_id !== null) {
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
            self::ROLE_ADMIN_SCOLARITE => 'Admin Scolarité',
            self::ROLE_DIRECTION_ITER => 'Direction ITER',
            self::ROLE_EVALUATEUR => 'Évaluateur / Resp. Filière',
            self::ROLE_CIAQ => 'Cellule Qualité CIAQ',
            default => $this->role,
        };
    }
}
