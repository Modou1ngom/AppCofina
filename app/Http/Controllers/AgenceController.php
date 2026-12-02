<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Departement;
use App\Models\Filiale;
use App\Models\Profil;
use App\Models\User;
use App\Support\StructureTableau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AgenceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = (int) $request->get('per_page', 5);

        $query = Agence::query();

        if ($user) {
            $user->applyFilialeScopeToQuery($query);
        } else {
            $query->whereRaw('0 = 1');
        }

        $agences = $query->with([
            'departement:id,nom,direction',
            'chefAgence:id,prenom,nom',
        ])->orderBy('nom')->paginate($perPage);

        // Compter le nombre de profils par agence
        $agences->each(function ($agence) {
            $agence->profils_count = Profil::where('site', $agence->nom)->count();
        });

        return Inertia::render('agences/Index', [
            'agences' => $agences,
            'peutGerer' => ($user?->isExecuteurIt() ?? false) && $request->query('vue') === 'administration',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriserAdministration();
        $user = Auth::user();
        $profilsQuery = Profil::query()->where('statut', 'actif');
        $user?->applyProfilVisibilityScope($profilsQuery);
        $profils = $profilsQuery->orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
        $filiales = $user
            ? $user->visibleFilialesQuery()->get(['id', 'nom'])
            : collect();
        $departements = Departement::query()->where('actif', true)->orderBy('nom')->get(['id', 'nom', 'direction']);

        return Inertia::render('agences/Create', [
            'profils' => $profils,
            'filiales' => $filiales,
            'departements' => $departements,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriserAdministration();
        $user = Auth::user();
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:agences,nom',
            'code_agent' => 'required|string|max:50|unique:agences,code_agent',
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'chef_agence_id' => 'required|exists:profiles,id',
            'filiale_id' => 'nullable|exists:filiales,id',
            'departement_id' => 'required|exists:departements,id',
        ], [
            'departement_id.required' => 'Indiquez le département auquel ce service ou cette agence est rattaché.',
            'chef_agence_id.required' => 'Choisissez le responsable de l’agence.',
        ]);

        if ($user && ! $user->isSuperAdmin()) {
            $filialeId = isset($validated['filiale_id']) ? (int) $validated['filiale_id'] : $user->primaryFilialeId();
            if (! $filialeId || ! $user->canAccessFiliale($filialeId)) {
                abort(403, 'Accès non autorisé à cette filiale.');
            }
            $validated['filiale_id'] = $filialeId;
        }

        Agence::create([
            'nom' => $validated['nom'],
            'code_agent' => $validated['code_agent'],
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'chef_agence_id' => $validated['chef_agence_id'] ?? null,
            'filiale_id' => $validated['filiale_id'] ?? null,
            'departement_id' => $validated['departement_id'] ?? null,
        ]);

        return redirect()->route('agences.index')
            ->with('success', 'Agence créée avec succès !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Agence $agence)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if (! $user->isSuperAdmin() && ! $user->canAccessFiliale($agence->filiale_id ? (int) $agence->filiale_id : null)) {
            abort(403, 'Accès non autorisé à cette agence.');
        }

        return Inertia::render('agences/Show', [
            'tableau' => app(StructureTableau::class)->pourAgence(
                $agence,
                $user,
                (int) $request->input('annee', now()->year),
            ),
            'peutModifier' => $user->isExecuteurIt(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Agence $agence)
    {
        $this->autoriserAdministration();
        $user = Auth::user();
        if ($user && ! $user->isSuperAdmin() && ! $user->canAccessFiliale($agence->filiale_id ? (int) $agence->filiale_id : null)) {
            abort(403, 'Accès non autorisé à cette agence.');
        }

        $profilsQuery = Profil::query()->where('statut', 'actif');
        $user?->applyProfilVisibilityScope($profilsQuery);
        $profils = $profilsQuery->orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
        $filiales = $user
            ? $user->visibleFilialesQuery()->get(['id', 'nom'])
            : collect();
        $departements = Departement::query()->where('actif', true)->orderBy('nom')->get(['id', 'nom', 'direction']);

        return Inertia::render('agences/Edit', [
            'agence' => $agence,
            'profils' => $profils,
            'filiales' => $filiales,
            'departements' => $departements,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Agence $agence)
    {
        $this->autoriserAdministration();
        $user = Auth::user();
        if ($user && ! $user->isSuperAdmin() && ! $user->canAccessFiliale($agence->filiale_id ? (int) $agence->filiale_id : null)) {
            abort(403, 'Accès non autorisé à cette agence.');
        }

        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:agences,nom,'.$agence->id,
            'code_agent' => 'required|string|max:50|unique:agences,code_agent,'.$agence->id,
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'chef_agence_id' => 'required|exists:profiles,id',
            'filiale_id' => 'nullable|exists:filiales,id',
            'departement_id' => 'required|exists:departements,id',
        ], [
            'departement_id.required' => 'Indiquez le département auquel ce service ou cette agence est rattaché.',
            'chef_agence_id.required' => 'Choisissez le responsable de l’agence.',
        ]);

        if ($user && ! $user->isSuperAdmin()) {
            $filialeId = isset($validated['filiale_id']) ? (int) $validated['filiale_id'] : $user->primaryFilialeId();
            if (! $filialeId || ! $user->canAccessFiliale($filialeId)) {
                abort(403, 'Accès non autorisé à cette filiale.');
            }
            $validated['filiale_id'] = $filialeId;
        }

        $agence->update([
            'nom' => $validated['nom'],
            'code_agent' => $validated['code_agent'],
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'chef_agence_id' => $validated['chef_agence_id'] ?? null,
            'filiale_id' => $validated['filiale_id'] ?? null,
            'departement_id' => $validated['departement_id'] ?? null,
        ]);

        return redirect()->route('agences.index')
            ->with('success', 'Agence mise à jour avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Agence $agence)
    {
        $this->autoriserAdministration();
        $agence->delete();

        return redirect()->route('agences.index')
            ->with('success', 'Agence supprimée avec succès !');
    }

}
