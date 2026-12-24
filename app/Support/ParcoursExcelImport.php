<?php

namespace App\Support;

use App\Models\Profil;
use App\Models\ProfilParcours;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ParcoursExcelImport
{
    /**
     * @return array{importes: int, mis_a_jour: int, ignores: int, erreurs: list<string>}
     */
    public function importer(string $chemin, User $acteur): array
    {
        $lignes = ProfilExcelImport::readRowsFromPath($chemin);
        if ($lignes === []) {
            return $this->vide('Le fichier est vide.');
        }

        $indexEntete = $this->indexEntete($lignes);
        $colonnes = $this->colonnes($lignes[$indexEntete] ?? []);
        if (! isset($colonnes['matricule'], $colonnes['poste_actuel'])) {
            return $this->vide('Le fichier doit contenir les colonnes Matricule et Poste actuel.');
        }

        $profils = Profil::query()->get(['id', 'matricule', 'filiale_id', 'fonction', 'departement']);
        $parMatricule = [];
        foreach ($profils as $profil) {
            $cle = strtoupper(trim((string) $profil->matricule));
            if ($cle !== '' && ! isset($parMatricule[$cle])) {
                $parMatricule[$cle] = $profil;
            }
        }

        $importes = 0;
        $misAJour = 0;
        $ignores = 0;
        $erreurs = [];

        DB::transaction(function () use (
            $lignes,
            $indexEntete,
            $colonnes,
            $parMatricule,
            $acteur,
            &$importes,
            &$misAJour,
            &$ignores,
            &$erreurs,
        ) {
            foreach (array_slice($lignes, $indexEntete + 1) as $decalage => $ligne) {
                $numero = $indexEntete + $decalage + 2;
                $matricule = strtoupper($this->texte($ligne, $colonnes['matricule']));
                if ($matricule === '' && $this->texte($ligne, $colonnes['poste_actuel']) === '') {
                    continue;
                }

                $profil = $parMatricule[$matricule] ?? null;
                if ($profil === null || ! $acteur->canAccessProfil($profil)) {
                    $ignores++;
                    $erreurs[] = 'Ligne '.$numero.' : collaborateur introuvable ('.($matricule !== '' ? $matricule : 'sans matricule').').';

                    continue;
                }

                $poste = $this->texte($ligne, $colonnes['poste_actuel']);
                if ($poste === '') {
                    $ignores++;
                    $erreurs[] = 'Ligne '.$numero.' : poste actuel manquant pour '.$matricule.'.';

                    continue;
                }

                $etapes = [[
                    'rang' => 0,
                    'poste' => $poste,
                    'departement' => $this->texteOuNull($ligne, $colonnes['departement'] ?? null),
                    'date_debut' => $this->date($this->texte($ligne, $colonnes['date_debut'] ?? null)),
                    'date_fin' => $this->date($this->texte($ligne, $colonnes['date_fin'] ?? null)),
                ]];

                for ($rang = 1; $rang <= 6; $rang++) {
                    $posteAnterieur = $this->texte($ligne, $colonnes['poste_'.$rang] ?? null);
                    if ($posteAnterieur === '') {
                        continue;
                    }
                    $etapes[] = [
                        'rang' => $rang,
                        'poste' => $posteAnterieur,
                        'departement' => null,
                        'date_debut' => $this->date($this->texte($ligne, $colonnes['debut_'.$rang] ?? null)),
                        'date_fin' => $this->date($this->texte($ligne, $colonnes['fin_'.$rang] ?? null)),
                    ];
                }

                $existait = ProfilParcours::query()->where('profil_id', $profil->id)->exists();
                ProfilParcours::query()->where('profil_id', $profil->id)->delete();
                foreach ($etapes as $etape) {
                    ProfilParcours::query()->create($etape + ['profil_id' => $profil->id]);
                }

                $miseAJour = ['fonction' => $poste];
                if ($etapes[0]['departement']) {
                    $miseAJour['departement'] = $etapes[0]['departement'];
                }
                $profil->forceFill($miseAJour)->save();

                if ($existait) {
                    $misAJour++;
                } else {
                    $importes++;
                }
            }
        });

        return [
            'importes' => $importes,
            'mis_a_jour' => $misAJour,
            'ignores' => $ignores,
            'erreurs' => array_slice($erreurs, 0, 50),
        ];
    }

    /**
     * @return array{importes: int, mis_a_jour: int, ignores: int, erreurs: list<string>}
     */
    private function vide(string $message): array
    {
        return ['importes' => 0, 'mis_a_jour' => 0, 'ignores' => 0, 'erreurs' => [$message]];
    }

    /**
     * @param  list<list<mixed>>  $lignes
     */
    private function indexEntete(array $lignes): int
    {
        foreach (array_slice($lignes, 0, 8) as $index => $ligne) {
            $colonnes = $this->colonnes($ligne);
            if (isset($colonnes['matricule'], $colonnes['poste_actuel'])) {
                return $index;
            }
        }

        return 0;
    }

    /**
     * @param  list<mixed>  $entete
     * @return array<string, int>
     */
    private function colonnes(array $entete): array
    {
        $colonnes = [];
        foreach ($entete as $index => $libelle) {
            $cle = ProfilExcelImport::normalizeHeaderKey($libelle);
            $champ = match (true) {
                $cle === 'matricule' => 'matricule',
                $cle === 'poste actuel' => 'poste_actuel',
                $cle === 'departement' => 'departement',
                $cle === 'date debut' => 'date_debut',
                $cle === 'date fin' => 'date_fin',
                preg_match('/^poste anterieur ([1-6])$/', $cle, $m) === 1 => 'poste_'.$m[1],
                preg_match('/^date debut ([1-6])$/', $cle, $m) === 1 => 'debut_'.$m[1],
                preg_match('/^date fin ([1-6])$/', $cle, $m) === 1 => 'fin_'.$m[1],
                default => null,
            };
            if ($champ !== null && ! isset($colonnes[$champ])) {
                $colonnes[$champ] = (int) $index;
            }
        }

        return $colonnes;
    }

    private function date(string $valeur): ?string
    {
        $valeur = trim($valeur);
        if ($valeur === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeur) === 1) {
            return $valeur;
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $valeur, $m) === 1) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        if (is_numeric($valeur)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $valeur)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($valeur)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  list<mixed>  $ligne
     */
    private function texte(array $ligne, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return ProfilExcelImport::cellToString($ligne[$index] ?? null);
    }

    /**
     * @param  list<mixed>  $ligne
     */
    private function texteOuNull(array $ligne, ?int $index): ?string
    {
        $texte = $this->texte($ligne, $index);

        return $texte !== '' ? $texte : null;
    }
}
