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
        $perPage = (int) $request->get('per_page', 15);
        $departements = Departement::with('responsable:id,prenom,nom,matricule')->orderBy('nom')->paginate($perPage);
        $tableau = app(StructureTableau::class);
        $user = $request->user();

        $departements->getCollection()->each(function ($departement) use ($tableau, $user) {
            $departement->profils_count = $user ? $tableau->effectifDepartement($departement, $user) : 0;
        });

        return Inertia::render('departements/Index', [
            'departements' => $departements,
            'peutGerer' => ($request->user()?->peutAdministrerStructure() ?? false) && $request->query('vue') === 'administration',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriserAdministration();
        return Inertia::render('departements/Create', [
            'directions' => $this->directionsChoix(),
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
            'direction_id' => $this->regleDirection(),
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_departement_id' => 'required|exists:profiles,id',
        ], [
            'direction_id.required' => 'Choisissez la direction à laquelle ce département est rattaché.',
            'responsable_departement_id.required' => 'Choisissez le responsable du département.',
        ]);

        Departement::create([
            'nom' => $validated['nom'],
            ...$this->rattachementDirection((int) $validated['direction_id']),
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
            'peutModifier' => $user->peutAdministrerStructure(),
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
            'directions' => $this->directionsChoix(),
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
            'direction_id' => $this->regleDirection(),
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_departement_id' => 'required|exists:profiles,id',
        ], [
            'direction_id.required' => 'Choisissez la direction à laquelle ce département est rattaché.',
            'responsable_departement_id.required' => 'Choisissez le responsable du département.',
        ]);

        $departement->update([
            'nom' => $validated['nom'],
            ...$this->rattachementDirection((int) $validated['direction_id']),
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

    /**
     * @return list<array{id: int, nom: string}>
     */
    private function directionsChoix(): array
    {
        $directions = Direction::query()
            ->where('actif', true)
            ->orderBy('nom')
            ->get(['id', 'nom'])
            ->map(fn (Direction $direction) => ['id' => $direction->id, 'nom' => $direction->nom])
            ->all();

        array_unshift($directions, ['id' => 0, 'nom' => 'GENERALE']);

        return $directions;
    }

    /**
     * @return list<string|\Closure>
     */
    private function regleDirection(): array
    {
        return [
            'required',
            'integer',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ((int) $value === 0) {
                    return;
                }

                if (! Direction::query()->whereKey($value)->where('actif', true)->exists()) {
                    $fail('Choisissez la direction à laquelle ce département est rattaché.');
                }
            },
        ];
    }

    /**
     * @return array{direction_id: int|null, direction: string}
     */
    private function rattachementDirection(int $directionId): array
    {
        if ($directionId === 0) {
            return [
                'direction_id' => null,
                'direction' => 'GENERALE',
            ];
        }

        $direction = Direction::query()->findOrFail($directionId);

        return [
            'direction_id' => $direction->id,
            'direction' => $direction->nom,
        ];
    }

    public function destroy(Departement $departement)
    {
        $this->autoriserAdministration();
        $departement->delete();

        return redirect()->route('departements.index')
            ->with('success', 'Département supprimé avec succès !');
    }
}
