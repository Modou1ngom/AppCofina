<?php

namespace App\Http\Controllers;

use App\Exports\ParcoursExport;
use App\Exports\ParcoursModeleExport;
use App\Models\Profil;
use App\Support\ParcoursExcelImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ParcoursController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(
                $request->user()?->peutGererMouvements(),
                403,
                'Les parcours sont réservés au responsable RH, au gestionnaire RH ou à l’IT.',
            );

            return $next($request);
        });
    }

    public function index(Request $request): Response
    {
        $recherche = trim((string) $request->get('search', ''));

        $profils = $this->requeteParcours($request)
            ->paginate(15)
            ->withQueryString();

        $numero = ($profils->currentPage() - 1) * $profils->perPage();
        $profils->through(function (Profil $profil) use (&$numero) {
            $numero++;
            $ligne = $this->ligne($profil);
            $ligne['numero'] = $numero;

            return $ligne;
        });

        return Inertia::render('profils/Parcours/Index', [
            'parcours' => $profils,
            'filters' => ['search' => $recherche],
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $profils = $this->requeteParcours($request)->get();

        return Excel::download(new ParcoursExport($profils), 'parcours_collaborateurs.xlsx');
    }

    public function createImport(): Response
    {
        return Inertia::render('profils/Parcours/Import');
    }

    public function modele(): BinaryFileResponse
    {
        return Excel::download(new ParcoursModeleExport, 'exemplaire_parcours.xlsx');
    }

    public function storeImport(Request $request, ParcoursExcelImport $import): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'file.required' => 'Sélectionnez le fichier des parcours.',
            'file.mimes' => 'Le fichier doit être un Excel (.xlsx, .xls) ou un CSV.',
        ]);

        set_time_limit(300);

        $resultat = $import->importer($request->file('file')->getRealPath(), Auth::user());

        if ($resultat['importes'] === 0 && $resultat['mis_a_jour'] === 0) {
            return back()->withErrors([
                'file' => $resultat['erreurs'][0] ?? 'Aucune ligne n’a pu être importée.',
            ])->with('import_erreurs', $resultat['erreurs']);
        }

        $parties = [];
        if ($resultat['importes'] > 0) {
            $parties[] = $resultat['importes'].' parcours importé'.($resultat['importes'] > 1 ? 's' : '');
        }
        if ($resultat['mis_a_jour'] > 0) {
            $parties[] = $resultat['mis_a_jour'].' mis à jour';
        }
        if ($resultat['ignores'] > 0) {
            $parties[] = $resultat['ignores'].' ligne'.($resultat['ignores'] > 1 ? 's' : '').' ignorée'.($resultat['ignores'] > 1 ? 's' : '');
        }

        return redirect()
            ->route('profils.parcours.index')
            ->with('success', implode(', ', $parties).'.')
            ->with('import_erreurs', $resultat['erreurs']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Profil>
     */
    private function requeteParcours(Request $request)
    {
        $user = Auth::user();
        $recherche = trim((string) $request->get('search', ''));

        return Profil::query()
            ->whereHas('parcours')
            ->with(['parcours' => fn ($query) => $query->orderBy('rang')])
            ->when($user, fn ($query) => $user->applyProfilVisibilityScope($query))
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where(function ($interne) use ($recherche) {
                    $interne->where('matricule', 'like', '%'.$recherche.'%')
                        ->orWhere('nom', 'like', '%'.$recherche.'%')
                        ->orWhere('prenom', 'like', '%'.$recherche.'%');
                });
            })
            ->orderBy('nom')
            ->orderBy('prenom');
    }

    /**
     * @return array<string, mixed>
     */
    private function ligne(Profil $profil): array
    {
        $parRang = $profil->parcours->keyBy('rang');
        $actuel = $parRang->get(0);
        $ligne = [
            'id' => $profil->id,
            'numero' => null,
            'matricule' => $profil->matricule,
            'prenom' => $profil->prenom,
            'nom' => $profil->nom,
            'poste_actuel' => $actuel?->poste,
            'departement' => $actuel?->departement,
            'date_debut' => $actuel?->date_debut?->format('d/m/Y'),
            'date_fin' => $actuel?->date_fin?->format('d/m/Y'),
        ];

        for ($rang = 1; $rang <= 6; $rang++) {
            $etape = $parRang->get($rang);
            $ligne['poste_'.$rang] = $etape?->poste;
            $ligne['debut_'.$rang] = $etape?->date_debut?->format('d/m/Y');
            $ligne['fin_'.$rang] = $etape?->date_fin?->format('d/m/Y');
        }

        return $ligne;
    }
}
