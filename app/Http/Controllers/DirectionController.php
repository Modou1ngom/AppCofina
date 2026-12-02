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

class DirectionController extends Controller
{
    public function index(Request $request)
    {
        $peutGerer = ($request->user()?->isExecuteurIt() ?? false) && $request->query('vue') === 'administration';
        $perPage = (int) $request->get('per_page', 5);
        $directions = Direction::query()
            ->with('responsable:id,prenom,nom,matricule')
            ->withCount('departements')
            ->orderBy('nom')
            ->paginate($perPage);

        return Inertia::render('directions/Index', [
            'directions' => $directions,
            'peutGerer' => $peutGerer,
            'directionGenerale' => $peutGerer ? null : $this->directionGenerale(),
        ]);
    }

    /**
     * @return array{
     *     nom: string,
     *     responsable: string,
     *     responsable_id: int|null,
     *     directions_count: int,
     *     departements_count: int,
     *     rattaches_count: int,
     *     rattaches: list<array{id: int, nom: string, fonction: string|null, href: string}>,
     *     directions: list<array{id: int, nom: string, href: string, responsable: string, departements: int}>,
     *     departements: list<array{id: int, nom: string, href: string, responsable: string}>
     * }
     */
    private function directionGenerale(): array
    {
        $dg = $this->profilDirecteurGeneral();
        $directions = Direction::query()
            ->with('responsable:id,prenom,nom,matricule')
            ->withCount('departements')
            ->orderBy('nom')
            ->get();

        $departementsDirects = Departement::query()
            ->with('responsable:id,prenom,nom')
            ->whereNull('direction_id')
            ->orderBy('nom')
            ->get(['id', 'nom', 'responsable_departement_id']);

        $rattaches = collect();
        if ($dg !== null) {
            $rattaches = Profil::query()
                ->where('statut', 'actif')
                ->where('n_plus_1_id', $dg->id)
                ->where(function ($q) {
                    $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
                })
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get(['id', 'prenom', 'nom', 'fonction']);
        }

        $nomResponsable = $dg
            ? trim($dg->prenom.' '.$dg->nom)
            : 'Non renseigné';

        return [
            'nom' => 'Direction Générale',
            'responsable' => $nomResponsable,
            'responsable_id' => $dg?->id,
            'directions_count' => $directions->count(),
            'departements_count' => $departementsDirects->count(),
            'rattaches_count' => $rattaches->count(),
            'rattaches' => $rattaches->map(fn (Profil $profil) => [
                'id' => $profil->id,
                'nom' => trim($profil->prenom.' '.$profil->nom),
                'fonction' => $profil->fonction,
                'href' => '/profils/'.$profil->id,
            ])->values()->all(),
            'directions' => $directions->map(fn (Direction $direction) => [
                'id' => $direction->id,
                'nom' => $direction->nom,
                'href' => '/directions/'.$direction->id,
                'responsable' => $direction->responsable
                    ? trim($direction->responsable->prenom.' '.$direction->responsable->nom)
                    : 'Non renseigné',
                'departements' => (int) $direction->departements_count,
            ])->values()->all(),
            'departements' => $departementsDirects->map(fn (Departement $departement) => [
                'id' => $departement->id,
                'nom' => $departement->nom,
                'href' => '/departements/'.$departement->id,
                'responsable' => $departement->responsable
                    ? trim($departement->responsable->prenom.' '.$departement->responsable->nom)
                    : 'Non renseigné',
            ])->values()->all(),
        ];
    }

    private function profilDirecteurGeneral(): ?Profil
    {
        return Profil::query()
            ->where('statut', 'actif')
            ->where(function ($q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            })
            ->whereRaw("lower(trim(coalesce(fonction, ''))) = ?", ['directeur général'])
            ->orderBy('id')
            ->first(['id', 'prenom', 'nom', 'fonction']);
    }

    public function create()
    {
        $this->autoriserAdministration();
        return Inertia::render('directions/Create', [
            'profils' => $this->profilsChoix(),
        ]);
    }

    public function store(Request $request)
    {
        $this->autoriserAdministration();
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:directions,nom',
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_id' => 'required|exists:profiles,id',
        ], [
            'nom.required' => 'Le nom de la direction est obligatoire.',
            'nom.unique' => 'Cette direction existe déjà.',
            'responsable_id.required' => 'Choisissez le responsable de la direction.',
        ]);

        Direction::create([
            'nom' => trim($validated['nom']),
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'responsable_id' => $validated['responsable_id'],
        ]);

        return redirect()->route('directions.index')
            ->with('success', 'Direction créée avec succès.');
    }

    public function show(Request $request, Direction $direction)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('directions/Show', [
            'tableau' => app(StructureTableau::class)->pourDirection(
                $direction,
                $user,
                (int) $request->input('annee', now()->year),
            ),
            'peutModifier' => $user->isExecuteurIt(),
        ]);
    }

    public function edit(Direction $direction)
    {
        $this->autoriserAdministration();
        return Inertia::render('directions/Edit', [
            'direction' => $direction->load('responsable:id,prenom,nom,matricule'),
            'profils' => $this->profilsChoix(),
        ]);
    }

    public function update(Request $request, Direction $direction)
    {
        $this->autoriserAdministration();
        $validated = $request->validate([
            'nom' => 'required|string|max:255|unique:directions,nom,'.$direction->id,
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_id' => 'required|exists:profiles,id',
        ], [
            'nom.required' => 'Le nom de la direction est obligatoire.',
            'nom.unique' => 'Cette direction existe déjà.',
            'responsable_id.required' => 'Choisissez le responsable de la direction.',
        ]);

        $direction->update([
            'nom' => trim($validated['nom']),
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'responsable_id' => $validated['responsable_id'],
        ]);

        $direction->departements()->update(['direction' => $direction->nom]);

        return redirect()->route('directions.index')
            ->with('success', 'Direction mise à jour.');
    }

    /**
     * @return \Illuminate\Support\Collection<int, Profil>
     */
    private function profilsChoix()
    {
        $query = Profil::query()->where('statut', 'actif');
        Auth::user()?->applyProfilVisibilityScope($query);

        return $query->orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
    }

    public function destroy(Direction $direction)
    {
        $this->autoriserAdministration();
        $direction->departements()->update([
            'direction_id' => null,
            'direction' => null,
        ]);
        $direction->delete();

        return redirect()->route('directions.index')
            ->with('success', 'Direction supprimée.');
    }
};
