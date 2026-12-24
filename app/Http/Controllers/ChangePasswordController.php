<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ChangePasswordController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Affiche la page de changement de mot de passe obligatoire.
     */
    public function show(): Response
    {
        return Inertia::render('auth/ChangePassword');
    }

    /**
     * Met à jour le mot de passe de l'utilisateur.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = Auth::user();

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        Auth::logoutOtherDevices($validated['password']);

        $this->audit->log('auth.password_changed_forced', $user, null, null, 'Changement de mot de passe obligatoire');

        return redirect()->route('dashboard')
            ->with('status', 'Votre mot de passe a été modifié avec succès.');
    }
}
