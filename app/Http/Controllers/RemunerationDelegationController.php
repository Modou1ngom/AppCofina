<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class RemunerationDelegationController extends Controller
{
    public function index()
    {
        $this->autoriserDelegation();

        $roleRemuneration = $this->roleParSlug('rh_remuneration');
        $rolePerformance = $this->roleParSlug('rh_performance');

        $idsRemuneration = $roleRemuneration
            ? $roleRemuneration->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all()
            : [];
        $idsPerformance = $rolePerformance
            ? $rolePerformance->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all()
            : [];

        $acteur = Auth::user();
        $candidatsQuery = User::query()
            ->with(['roles:id,slug,nom', 'profil:id,prenom,nom'])
            ->where('is_active', true)
            ->whereHas('roles', function ($query) {
                $query->whereIn('slug', [
                    'rh',
                    'responsable_rh',
                    'responsable-rh',
                    'rh_remuneration',
                    'rh_performance',
                ]);
            });
        $acteur?->applyUserVisibilityScope($candidatsQuery);

        $candidats = $candidatsQuery
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(function (User $user) use ($idsRemuneration, $idsPerformance) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'delegue_remuneration' => in_array($user->id, $idsRemuneration, true),
                    'delegue_performance' => in_array($user->id, $idsPerformance, true),
                    'est_responsable_rh' => $user->isResponsableRh(),
                    'roles' => $user->roles->pluck('nom')->values()->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('profils/DelegationRemuneration', [
            'candidats' => $candidats,
            'role_remuneration' => $this->presenterRole($roleRemuneration),
            'role_performance' => $this->presenterRole($rolePerformance),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->autoriserDelegation();

        $acteur = Auth::user();
        if ($acteur === null || ! $acteur->canAccessUser($user)) {
            abort(403, 'Vous n\'avez pas accès à ce compte.');
        }

        if ($user->isResponsableRh()) {
            return back()->withErrors([
                'user' => 'Le responsable RH a déjà accès à ces périmètres.',
            ]);
        }

        $validated = $request->validate([
            'perimetre' => 'required|in:remuneration,performance',
            'delegue' => 'required|boolean',
        ]);

        $slug = $validated['perimetre'] === 'performance' ? 'rh_performance' : 'rh_remuneration';
        $role = $this->roleParSlug($slug);
        if ($role === null) {
            abort(500, 'Le rôle de délégation est introuvable. Lancez le seed des rôles.');
        }

        if ($validated['delegue']) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        } else {
            $user->roles()->detach($role->id);
        }

        $libelle = $validated['perimetre'] === 'performance' ? 'la performance' : 'la rémunération';
        $message = $validated['delegue']
            ? $user->name.' peut désormais gérer '.$libelle.'.'
            : 'Délégation '.$libelle.' retirée pour '.$user->name.'.';

        return back()->with('success', $message);
    }

    private function autoriserDelegation(): void
    {
        $user = Auth::user();
        if ($user === null || ! $user->isResponsableRh()) {
            abort(403, 'La délégation est réservée exclusivement au responsable RH.');
        }
    }

    private function roleParSlug(string $slug): ?Role
    {
        return Role::query()->where('slug', $slug)->where('actif', true)->first();
    }

    /**
     * @return array{id: int, nom: string, slug: string, description: string|null}|null
     */
    private function presenterRole(?Role $role): ?array
    {
        if ($role === null) {
            return null;
        }

        return [
            'id' => $role->id,
            'nom' => $role->nom,
            'slug' => $role->slug,
            'description' => $role->description,
        ];
    }
}
