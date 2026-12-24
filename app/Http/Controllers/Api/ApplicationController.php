<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreApplicationRequest;
use App\Http\Requests\Api\UpdateApplicationRequest;
use App\Models\Application;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Liste toutes les applications (actives par défaut)
     */
    public function index(Request $request)
    {
        $query = Application::query();

        if ($request->has('actif')) {
            $actif = filter_var($request->input('actif'), FILTER_VALIDATE_BOOLEAN);
            $query->where('actif', $actif);
        }

        $applications = $query->ordered()->get();

        return response()->json($applications);
    }

    /**
     * Crée une nouvelle application
     */
    public function store(StoreApplicationRequest $request)
    {
        $validated = $request->validated();

        $application = Application::create([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'actif' => $validated['actif'] ?? true,
            'ordre' => $validated['ordre'] ?? 0,
        ]);

        $this->audit->log('api.application.created', $application, null, $validated, 'Création application via API');

        return response()->json($application, 201);
    }

    /**
     * Affiche une application spécifique
     */
    public function show(Application $application)
    {
        return response()->json($application);
    }

    /**
     * Met à jour une application
     */
    public function update(UpdateApplicationRequest $request, Application $application)
    {
        $old = $application->only(['nom', 'description', 'actif', 'ordre']);
        $validated = $request->validated();
        $application->update($validated);

        $this->audit->log(
            'api.application.updated',
            $application,
            $old,
            $application->only(['nom', 'description', 'actif', 'ordre']),
            'Mise à jour application via API',
        );

        return response()->json($application);
    }

    /**
     * Supprime une application
     */
    public function destroy(Application $application)
    {
        $snapshot = $application->only(['id', 'nom']);
        $application->delete();

        $this->audit->log('api.application.deleted', null, $snapshot, null, 'Suppression application via API');

        return response()->json([
            'message' => 'Application supprimée avec succès',
        ]);
    }
}
