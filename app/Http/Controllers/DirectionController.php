<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Departement;
use App\Models\Direction;
use App\Models\Profil;
use App\Models\Service;
use App\Models\User;
use App\Support\DirecteurGeneral;
use App\Support\StructureTableau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DirectionController extends Controller
{
    public function index(Request $request)
    {
        $peutGerer = ($request->user()?->peutAdministrerStructure() ?? false) && $request->query('vue') === 'administration';
        $perPage = (int) $request->get('per_page', 15);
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
     *     assistants: list<array{id: int, nom: string, fonction: string|null, href: string}>,
     *     directions: list<array{id: int, nom: string, href: string, responsable: string, departements: int, enfants: list<array{id: int, nom: string, href: string, responsable: string, services: list<array{id: int, nom: string, href: string, responsable: string}>}>, agences: list<array{id: int, nom: string, href: string, responsable: string}>}>,
     *     departements: list<array{id: int, nom: string, href: string, responsable: string, services: list<array{id: int, nom: string, href: string, responsable: string}>}>
     * }
     */
    private function directionGenerale(): array
    {
        $dg = DirecteurGeneral::profil();
        $directions = Direction::query()
            ->with([
                'responsable:id,prenom,nom,matricule',
                'departements' => fn ($query) => $query->orderBy('nom')->with([
                    'responsable:id,prenom,nom',
                    'services' => fn ($services) => $services->where('actif', true)->orderBy('nom')->with('responsable:id,prenom,nom'),
                ]),
            ])
            ->withCount('departements')
            ->orderBy('nom')
            ->get();

        $departementsDirects = Departement::query()
            ->with([
                'responsable:id,prenom,nom',
                'services' => fn ($services) => $services->where('actif', true)->orderBy('nom')->with('responsable:id,prenom,nom'),
            ])
            ->whereNull('direction_id')
            ->orderBy('nom')
            ->get(['id', 'nom', 'responsable_departement_id']);

        $agences = Agence::query()
            ->with('chefAgence:id,prenom,nom')
            ->where('actif', true)
            ->orderBy('nom')
            ->get(['id', 'nom', 'chef_agence_id', 'code_agent', 'departement_id'])
            ->groupBy(fn (Agence $agence) => StructureTableau::cleLieu($agence->nom))
            ->map(fn ($groupe) => $groupe->sortBy(fn (Agence $agence) => sprintf(
                '%d%d%d%05d',
                $agence->chef_agence_id ? 0 : 1,
                filled($agence->code_agent) ? 0 : 1,
                $agence->departement_id ? 0 : 1,
                $agence->id,
            ))->first())
            ->sortBy(fn (Agence $agence) => mb_strtolower($agence->nom))
            ->values();

        $responsablesDirection = $directions->pluck('responsable_id')->filter()->all();
        $rattaches = collect();
        if ($dg !== null) {
            $rattaches = Profil::query()
                ->where('statut', 'actif')
                ->where('n_plus_1_id', $dg->id)
                ->when($responsablesDirection !== [], fn ($query) => $query->whereNotIn('id', $responsablesDirection))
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

        $lignePersonne = fn (Profil $profil) => [
            'id' => $profil->id,
            'nom' => trim($profil->prenom.' '.$profil->nom),
            'fonction' => $profil->fonction,
            'href' => '/profils/'.$profil->id,
        ];
        $ligneService = fn (Service $service) => [
            'id' => $service->id,
            'nom' => $service->nom,
            'href' => '/services/'.$service->id,
            'responsable' => $service->responsable
                ? trim($service->responsable->prenom.' '.$service->responsable->nom)
                : 'Non renseigné',
        ];
        $assistants = $rattaches
            ->filter(fn (Profil $profil) => str_contains(mb_strtolower((string) $profil->fonction), 'office manager'))
            ->values();

        return [
            'nom' => 'Direction Générale',
            'responsable' => $nomResponsable,
            'responsable_id' => $dg?->id,
            'directions_count' => $directions->count(),
            'departements_count' => $departementsDirects->count(),
            'assistants' => $assistants->map($lignePersonne)->all(),
            'directions' => $directions->map(fn (Direction $direction) => [
                'id' => $direction->id,
                'nom' => $direction->nom,
                'href' => '/directions/'.$direction->id,
                'responsable' => $direction->responsable
                    ? trim($direction->responsable->prenom.' '.$direction->responsable->nom)
                    : 'Non renseigné',
                'departements' => (int) $direction->departements_count,
                'enfants' => $direction->departements->map(fn (Departement $departement) => [
                    'id' => $departement->id,
                    'nom' => $departement->nom,
                    'href' => '/departements/'.$departement->id,
                    'responsable' => $departement->responsable
                        ? trim($departement->responsable->prenom.' '.$departement->responsable->nom)
                        : 'Non renseigné',
                    'services' => $departement->services->map($ligneService)->values()->all(),
                ])->values()->all(),
                'agences' => mb_strtoupper($direction->nom) === 'EXPLOITATION'
                    ? $agences->map(fn (Agence $agence) => [
                        'id' => $agence->id,
                        'nom' => $agence->nom,
                        'href' => '/agences/'.$agence->id,
                        'responsable' => $agence->chefAgence
                            ? trim($agence->chefAgence->prenom.' '.$agence->chefAgence->nom)
                            : 'Non renseigné',
                    ])->values()->all()
                    : [],
            ])->values()->all(),
            'departements' => $departementsDirects->map(fn (Departement $departement) => [
                'id' => $departement->id,
                'nom' => $departement->nom,
                'href' => '/departements/'.$departement->id,
                'responsable' => $departement->responsable
                    ? trim($departement->responsable->prenom.' '.$departement->responsable->nom)
                    : 'Non renseigné',
                'services' => $departement->services->map($ligneService)->values()->all(),
            ])->values()->all(),
        ];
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
            'peutModifier' => $user->peutAdministrerStructure(),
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
