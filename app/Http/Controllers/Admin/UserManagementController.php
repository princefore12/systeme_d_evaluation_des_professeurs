<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * Afficher la liste des utilisateurs.
     */
    public function index(): View
    {
        return view('admin.utilisateurs.index', [
            'users' => User::with('filiere')
                ->orderBy('nom_complet')
                ->paginate(25)
                ->withQueryString(),

            'filieres' => \App\Models\Filiere::orderBy('intitule')->get(),

            'roles' => User::ROLES,
        ]);
    }

    /**
     * Créer un utilisateur.
     */
    public function store(
        StoreUserRequest $request,
        AuditLoggerService $audit
    ): RedirectResponse {
        $data = $request->validated();

        if ($data['role'] !== User::ROLE_EVALUATEUR) {
            $data['filiere_id'] = null;
        }

        DB::transaction(function () use ($data, $audit, $request): void {
            $user = User::create($data);

            $audit->log(
                action: 'user.created',
                user: $request->user(),
                cibleType: 'User',
                cibleId: $user->id,
                details: [
                    'role' => $user->role,
                    'username' => $user->username,
                ],
                request: $request,
            );
        });

        return back()->with('success', 'Utilisateur créé avec succès.');
    }

    /**
     * Modifier un utilisateur.
     */
    public function update(
        UpdateUserRequest $request,
        User $user,
        AuditLoggerService $audit
    ): RedirectResponse {
        $data = $request->validated();

        if ($data['role'] !== User::ROLE_EVALUATEUR) {
            $data['filiere_id'] = null;
        }

        $this->ensureAtLeastOneActiveDirector(
            $user,
            ($data['role'] === User::ROLE_DIRECTION_ITER)
                && $user->is_actif
        );

        if (
            $request->user()->id === $user->id
            && $data['role'] !== User::ROLE_DIRECTION_ITER
        ) {
            abort(422, 'Vous ne pouvez pas retirer votre propre rôle de direction.');
        }

        DB::transaction(function () use ($user, $data, $audit, $request): void {
            $user->update($data);

            $audit->log(
                action: 'user.updated',
                user: $request->user(),
                cibleType: 'User',
                cibleId: $user->id,
                details: [
                    'role' => $user->role,
                    'username' => $user->username,
                ],
                request: $request,
            );
        });

        return back()->with('success', 'Utilisateur modifié avec succès.');
    }

    /**
     * Activer ou désactiver un utilisateur.
     */
    public function toggle(
        Request $request,
        User $user,
        AuditLoggerService $audit
    ): RedirectResponse {
        if ($request->user()->id === $user->id && $user->is_actif) {
            abort(422, 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        $newStatus = ! $user->is_actif;

        if (
            $user->role === User::ROLE_DIRECTION_ITER
            && ! $newStatus
        ) {
            $this->ensureAtLeastOneActiveDirector($user, false);
        }

        DB::transaction(function () use ($user, $newStatus, $audit, $request): void {
            $user->update([
                'is_actif' => $newStatus,
            ]);

            $audit->log(
                action: $newStatus ? 'user.activated' : 'user.deactivated',
                user: $request->user(),
                cibleType: 'User',
                cibleId: $user->id,
                details: [
                    'is_actif' => $newStatus,
                ],
                request: $request,
            );
        });

        return back()->with(
            'success',
            $newStatus
                ? 'Utilisateur activé avec succès.'
                : 'Utilisateur désactivé avec succès.'
        );
    }

    /**
     * Réinitialiser le mot de passe d'un utilisateur.
     */
    public function resetPassword(
        Request $request,
        User $user,
        AuditLoggerService $audit
    ): JsonResponse {
        $temporaryPassword = Str::random(32);

        DB::transaction(function () use (
            $user,
            $temporaryPassword,
            $audit,
            $request
        ): void {
            $user->update([
                'password' => $temporaryPassword,
                'remember_token' => Str::random(60),
            ]);

            $audit->log(
                action: 'user.password.reset',
                user: $request->user(),
                cibleType: 'User',
                cibleId: $user->id,
                details: [
                    'message' => 'Mot de passe réinitialisé.',
                ],
                request: $request,
            );
        });

        return response()->json([
            'message' => 'Mot de passe réinitialisé avec succès.',
            'temporary_password' => $temporaryPassword,
        ]);
    }

    /**
     * Empêcher la suppression du dernier directeur actif.
     */
    private function ensureAtLeastOneActiveDirector(
        User $target,
        bool $targetWillRemainActiveDirector
    ): void {
        $otherActiveDirectors = User::query()
            ->where('role', User::ROLE_DIRECTION_ITER)
            ->where('is_actif', true)
            ->where('id', '!=', $target->id)
            ->count();

        $remainingDirectors = $otherActiveDirectors
            + ($targetWillRemainActiveDirector ? 1 : 0);

        if ($remainingDirectors < 1) {
            abort(
                422,
                'Impossible : il doit rester au moins un directeur actif.'
            );
        }
    }
}