<?php

namespace App\Http\Controllers;

use App\Exports\PerformanceModeleExport;
use App\Support\PerformanceExcelImport;
use App\Support\StaffDossierEtapes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PerformanceImportController extends Controller
{
    public function create()
    {
        $this->autoriserDonneesSensibles();

        return Inertia::render('profils/PerformanceImport', [
            'annee' => now()->year,
        ]);
    }

    public function modele(): BinaryFileResponse
    {
        $this->autoriserDonneesSensibles();

        return Excel::download(new PerformanceModeleExport, 'modele_performance.xlsx');
    }

    public function store(Request $request, PerformanceExcelImport $import)
    {
        $this->autoriserDonneesSensibles();

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'annee' => 'required|integer|min:2000|max:2100',
        ], [
            'file.required' => 'Sélectionnez le fichier de performance.',
            'file.mimes' => 'Le fichier doit être un Excel (.xlsx, .xls) ou un CSV.',
        ]);

        set_time_limit(300);

        $resultat = $import->importer(
            $request->file('file')->getRealPath(),
            Auth::user(),
            (int) $request->input('annee'),
        );

        if ($resultat['importes'] === 0 && $resultat['mis_a_jour'] === 0) {
            return back()->withErrors([
                'file' => $resultat['erreurs'][0] ?? 'Aucune ligne n’a pu être importée.',
            ])->with('import_erreurs', $resultat['erreurs']);
        }

        $message = $resultat['importes'].' évaluation'.($resultat['importes'] > 1 ? 's' : '').' importée'.($resultat['importes'] > 1 ? 's' : '');
        if ($resultat['mis_a_jour'] > 0) {
            $message .= ', '.$resultat['mis_a_jour'].' mise'.($resultat['mis_a_jour'] > 1 ? 's' : '').' à jour';
        }
        if ($resultat['ignores'] > 0) {
            $message .= ', '.$resultat['ignores'].' ligne'.($resultat['ignores'] > 1 ? 's' : '').' ignorée'.($resultat['ignores'] > 1 ? 's' : '');
        }
        $message .= '.';

        return back()->with('success', $message)->with('import_erreurs', $resultat['erreurs']);
    }

    private function autoriserDonneesSensibles(): void
    {
        if (! StaffDossierEtapes::peutVoirPerformance(Auth::user())) {
            abort(403, 'La gestion de la performance est réservée au responsable RH, aux administrateurs ou à un délégataire.');
        }
    }
}
