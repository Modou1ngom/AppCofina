<?php

namespace App\Http\Middleware;

use App\Models\SigStaff;
use App\Support\DemandesEnAttente;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $user = $request->user();
        $profil = null;
        $roles = [];

        $sigStaffFiche = ['exists' => false, 'id' => null];
        $derniereConnexion = null;
        if ($user) {
            $user->load('roles');
            $user->profilCollaborateurAssocie();
            $profil = $user->profil;
            $roles = $user->roles->pluck('slug')->toArray();
            if ($profil) {
                $profil->load('roles');
                $roles = array_values(array_unique(array_merge(
                    $roles,
                    $profil->roles->where('actif', true)->pluck('slug')->toArray(),
                )));
                $sig = SigStaff::query()->where('profile_id', $profil->id)->first();
                $sigStaffFiche = [
                    'exists' => $sig !== null,
                    'id' => $sig?->id,
                ];
            }

            $horodatage = $request->session()->get('derniere_connexion_affichee');
            if (! is_int($horodatage)) {
                $precedente = DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $request->session()->getId())
                    ->max('last_activity');
                $horodatage = $precedente ? (int) $precedente : now()->getTimestamp();
                $request->session()->put('derniere_connexion_affichee', $horodatage);
            }
            $derniereConnexion = Carbon::createFromTimestamp($horodatage)
                ->timezone(config('app.timezone'))
                ->format('d/m/Y \à H:i');
        }

        return [
            ...parent::share($request),
            /** Jeton CSRF à jour pour les requêtes fetch hors Inertia (le meta du layout initial peut être périmé). */
            'csrf_token' => csrf_token(),
            'flash' => [
                'success' => $request->session()->get('success') ?? $request->session()->get('status'),
                'import_erreurs' => $request->session()->get('import_erreurs', []),
                'error' => $request->session()->get('error'),
            ],
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'avatar' => $user->avatar ?? null,
                ] : null,
                'derniereConnexion' => $derniereConnexion,
                'profil' => $profil ? [
                    'id' => $profil->id,
                    'prenom' => $profil->prenom,
                    'nom' => $profil->nom,
                    'matricule' => $profil->matricule,
                    'fonction' => $profil->fonction,
                    'departement' => $profil->departement,
                    'entite' => $profil->entite,
                    'site' => $profil->site,
                    'filiale_id' => $profil->filiale_id,
                    'email' => $profil->email,
                    'photo_identite_nom' => $profil->photo_identite_nom,
                ] : null,
                'roles' => $roles,
                'isAdmin' => $user ? $user->isAdmin() : false,
                'isSuperAdmin' => $user ? $user->isSuperAdmin() : false,
                'isMetier' => $user ? $user->isMetier() : false,
                'isControle' => $user ? $user->isControle() : false,
                'isRh' => $user ? ($user->isRh() || in_array('rh', $roles, true)) : false,
                'isResponsableRh' => $user ? ($user->isResponsableRh() || in_array('responsable_rh', $roles, true) || in_array('responsable-rh', $roles, true)) : false,
                'peutGererRemuneration' => $user ? $user->peutGererRemuneration() : false,
                'peutGererPerformance' => $user ? $user->peutGererPerformance() : false,
                'peutGererMouvements' => $user ? $user->peutGererMouvements() : false,
                'isAudit' => $user ? $user->isAudit() : false,
                'canVoirHistoriqueMissions' => $user ? $user->peutVoirHistoriqueMissions() : false,
                'isFacilities' => $user ? $user->isFacilities() : false,
                'isLogistique' => $user ? $user->isLogistique() : false,
                'isFinance' => $user ? ($user->isFinance() || in_array('finance', $roles, true)) : false,
                'isMd' => $user ? $user->isMd() : false,
                'isDga' => $user ? $user->isDga() : false,
                'isConformite' => $user ? $user->isConformite() : false,
                'sigStaffFiche' => $sigStaffFiche,
                'isExecuteurIt' => $user ? $user->isExecuteurIt() : false,
                'isResponsableDepartement' => $user ? $user->isResponsableDepartement() : false,
                'estDesigneN1Profil' => $user ? $user->estDesigneN1DunProfil() : false,
                'peutVoirRecapLogistique' => $user ? $user->peutVoirRecapLogistique() : false,
                'primaryFilialeId' => $user ? $user->primaryFilialeId() : null,
                'currentFilialeId' => session('current_filiale_id'),
            ],
            'demandesEnAttente' => fn () => $user ? DemandesEnAttente::pour($user) : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
