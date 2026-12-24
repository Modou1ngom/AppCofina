<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\Profil;
use App\Models\Service;
use App\Models\User;
use App\Support\StructureTableau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 15);
        $services = Service::query()
            ->with([
                'responsable:id,prenom,nom,matricule',
                'departement:id,nom,direction',
            ])
            ->orderBy('nom')
            ->paginate($perPage);

        return Inertia::render('services/Index', [
            'services' => $services,
            'peutGerer' => ($request->user()?->peutAdministrerStructure() ?? false) && $request->query('vue') === 'administration',
        ]);
    }

    public function create()
    {
        $this->autoriserAdministration();
        return Inertia::render('services/Create', [
            'departements' => $this->departementsChoix(),
            'profils' => $this->profilsChoix(),
        ]);
    }

    public function store(Request $request)
    {
        $this->autoriserAdministration();
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'departement_id' => 'required|exists:departements,id',
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_id' => 'required|exists:profiles,id',
        ], [
            'nom.required' => 'Le nom du service est obligatoire.',
            'departement_id.required' => 'Choisissez le département auquel ce service est rattaché.',
            'responsable_id.required' => 'Choisissez le responsable du service.',
        ]);

        Service::create([
            'nom' => trim($validated['nom']),
            'departement_id' => $validated['departement_id'],
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'responsable_id' => $validated['responsable_id'],
        ]);

        return redirect()->route('services.index')
            ->with('success', 'Service créé.');
    }

    public function show(Request $request, Service $service)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('services/Show', [
            'tableau' => app(StructureTableau::class)->pourService(
                $service,
                $user,
                (int) $request->input('annee', now()->year),
            ),
            'peutModifier' => $user->peutAdministrerStructure(),
        ]);
    }

    public function edit(Service $service)
    {
        $this->autoriserAdministration();
        return Inertia::render('services/Edit', [
            'service' => $service,
            'departements' => $this->departementsChoix(),
            'profils' => $this->profilsChoix(),
        ]);
    }

    public function update(Request $request, Service $service)
    {
        $this->autoriserAdministration();
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'departement_id' => 'required|exists:departements,id',
            'description' => 'nullable|string',
            'actif' => 'required|in:actif,inactif',
            'responsable_id' => 'required|exists:profiles,id',
        ], [
            'nom.required' => 'Le nom du service est obligatoire.',
            'departement_id.required' => 'Choisissez le département auquel ce service est rattaché.',
            'responsable_id.required' => 'Choisissez le responsable du service.',
        ]);

        $service->update([
            'nom' => trim($validated['nom']),
            'departement_id' => $validated['departement_id'],
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] === 'actif',
            'responsable_id' => $validated['responsable_id'],
        ]);

        return redirect()->route('services.index')
            ->with('success', 'Service mis à jour.');
    }

    public function destroy(Service $service)
    {
        $this->autoriserAdministration();
        $service->delete();

        return redirect()->route('services.index')
            ->with('success', 'Service supprimé.');
    }

    private function departementsChoix()
    {
        return Departement::query()
            ->where('actif', true)
            ->orderBy('nom')
            ->get(['id', 'nom', 'direction']);
    }

    private function profilsChoix()
    {
        $query = Profil::query()->where('statut', 'actif');
        Auth::user()?->applyProfilVisibilityScope($query);

        return $query->orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
    }
};
