<?php

namespace App\Http\Controllers;

use App\Exports\RemunerationModeleExport;
use App\Support\RemunerationExcelImport;
use App\Support\StaffDossierEtapes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RemunerationImportController extends Controller
{
    public function create()
    {
        $this->autoriser();

        return Inertia::render('profils/RemunerationImport');
    }

    public function modele(): BinaryFileResponse
    {
        $this->autoriser();

        return Excel::download(new RemunerationModeleExport, 'exemplaire_salaires.xlsx');
    }

    public function store(Request $request, RemunerationExcelImport $import)
    {
        $this->autoriser();

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'file.required' => 'Sélectionnez le fichier des salaires.',
            'file.mimes' => 'Le fichier doit être un Excel (.xlsx, .xls) ou un CSV.',
        ]);

        set_time_limit(300);

        $resultat = $import->importer(
            $request->file('file')->getRealPath(),
            Auth::user(),
            $request->file('file')->getClientOriginalName(),
        );

        if ($resultat['importes'] === 0 && $resultat['mis_a_jour'] === 0) {
            return back()->withErrors([
                'file' => $resultat['erreurs'][0] ?? 'Aucune ligne n’a pu être importée.',
            ])->with('import_erreurs', $resultat['erreurs']);
        }

        $parties = [];
        if ($resultat['importes'] > 0) {
            $parties[] = $resultat['importes'].' salaire'.($resultat['importes'] > 1 ? 's' : '').' importé'.($resultat['importes'] > 1 ? 's' : '');
        }
        if ($resultat['mis_a_jour'] > 0) {
            $parties[] = $resultat['mis_a_jour'].' mis à jour';
        }
        if ($resultat['ignores'] > 0) {
            $parties[] = $resultat['ignores'].' ligne'.($resultat['ignores'] > 1 ? 's' : '').' ignorée'.($resultat['ignores'] > 1 ? 's' : '');
        }
        $message = implode(', ', $parties).'.';

        return back()->with('success', $message)->with('import_erreurs', $resultat['erreurs']);
    }

    private function autoriser(): void
    {
        if (! StaffDossierEtapes::peutVoirRemuneration(Auth::user())) {
            abort(403, 'L’import des salaires est réservé au responsable RH ou à un délégataire rémunération.');
        }
    }
}
