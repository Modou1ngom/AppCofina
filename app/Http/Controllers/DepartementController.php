<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\Direction;
use App\Models\Profil;
use App\Models\User;
use App\Support\StructureTableau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DepartementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 5);
        $departements = Departement::with('responsable:id,prenom,nom,matricule')->orderBy('nom')->paginate($perPage);

        // Compter le nombre de profils par département
        $departements->each(function ($departement) {
            $departement->profils_count = Profil::where('departement', $departement->nom)->count();
        });

        return Inertia::render('departements/Index', [
            'departements' => $departements,
            'peutGerer' => ($request->user()?->isExecuteurIt() ?? false) && $request->query('vue') === 'administration',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriserAdministration();
        return Inertia::render('departements/Create', [
            'directions' => Direction::query()->where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'profils' => $this->profilsChoix(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriserAdministration();
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:departements,nom',
            'direction_id' => 'required|exists:directions,id',
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_departement_id' => 'required|exists:profiles,id',
        ], [
            'direction_id.required' => 'Choisissez la direction à laquelle ce département est rattaché.',
            'responsable_departement_id.required' => 'Choisissez le responsable du département.',
        ]);

        $direction = $this->directionChoisie($validated['direction_id']);

        Departement::create([
            'nom' => $validated['nom'],
            'direction_id' => $direction->id,
            'direction' => $direction->nom,
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'responsable_departement_id' => $validated['responsable_departement_id'],
        ]);

        return redirect()->route('departements.index')
            ->with('success', 'Département créé avec succès !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Departement $departement)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('departements/Show', [
            'tableau' => app(StructureTableau::class)->pourDepartement(
                $departement,
                $user,
                (int) $request->input('annee', now()->year),
            ),
            'peutModifier' => $user->isExecuteurIt(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Departement $departement)
    {
        $this->autoriserAdministration();
        $departement->load('responsable');

        return Inertia::render('departements/Edit', [
            'departement' => $departement,
            'directions' => Direction::query()->where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'profils' => $this->profilsChoix(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Departement $departement)
    {
        $this->autoriserAdministration();
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:departements,nom,'.$departement->id,
            'direction_id' => 'required|exists:directions,id',
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_departement_id' => 'required|exists:profiles,id',
        ], [
            'direction_id.required' => 'Choisissez la direction à laquelle ce département est rattaché.',
            'responsable_departement_id.required' => 'Choisissez le responsable du département.',
        ]);

        $direction = $this->directionChoisie($validated['direction_id']);

        $departement->update([
            'nom' => $validated['nom'],
            'direction_id' => $direction->id,
            'direction' => $direction->nom,
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'responsable_departement_id' => $validated['responsable_departement_id'],
        ]);

        return redirect()->route('departements.index')
            ->with('success', 'Département mis à jour avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    private function profilsChoix()
    {
        $query = Profil::query()->where('statut', 'actif');
        Auth::user()?->applyProfilVisibilityScope($query);

        return $query->orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
    }

    private function directionChoisie(int $directionId): Direction
    {
        return Direction::query()->findOrFail($directionId);
    }

    public function destroy(Departement $departement)
    {
        $this->autoriserAdministration();
        $departement->delete();

        return redirect()->route('departements.index')
            ->with('success', 'Département supprimé avec succès !');
    }
}
