<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profil.edit', [
            'user' => Auth::user(),
        ]);
    }

    public function updatePassword(
        Request $request,
        AuditLoggerService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Le mot de passe actuel est incorrect.',
            ]);
        }

        $user->password = $validated['password'];
        $user->save();

        Auth::logoutOtherDevices($validated['password']);

        $audit->log(
            action: 'profile.password.updated',
            user: $user,
            cibleType: 'User',
            cibleId: $user->id,
            details: ['message' => 'Mot de passe modifié'],
            request: $request,
        );

        return back()->with('success', 'Mot de passe modifié avec succès.');
    }
}
