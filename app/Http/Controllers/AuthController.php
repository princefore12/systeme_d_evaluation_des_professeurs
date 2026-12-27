<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Veuillez saisir votre identifiant.',
            'password.required' => 'Veuillez saisir votre mot de passe.',
        ]);

        $attempt = [
            'username' => trim($credentials['username']),
            'password' => $credentials['password'],
            'is_actif' => true,
        ];

        if (! Auth::attempt($attempt, $request->boolean('remember'))) {
            $this->auditLogger->log(
                action: 'login_echec',
                user: null,
                cibleType: 'User',
                cibleId: null,
                details: ['username' => trim($credentials['username'])],
                request: $request,
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Identifiants invalides ou compte désactivé.']);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        $this->auditLogger->log(
            action: 'login_succes',
            user: $user,
            cibleType: 'User',
            cibleId: $user?->id,
            details: ['role' => $user?->role],
            request: $request,
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user !== null) {
            $this->auditLogger->log(
                action: 'logout',
                user: $user,
                cibleType: 'User',
                cibleId: $user->id,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
