<?php

namespace App\Support;

use App\Models\Profil;
use App\Models\ProfilMouvement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MouvementExcelImport
{
    /** @var array<string, list<string>> */
    public const COLONNES = [
        'matricule' => ['matricule', 'mat', 'code', 'id employee', 'id employe'],
        'prenom' => ['prenom', 'prénom', 'firstname', 'first name'],
        'nom' => ['nom', 'name', 'lastname', 'last name'],
        'type' => ['type', 'mouvement', 'type mouvement', 'nature'],
        'date_effet' => ['date', 'date effet', 'date du mouvement', 'date mouvement', 'effectif au'],
        'fonction_avant' => ['fonction avant', 'poste avant', 'ancienne fonction', 'ancien poste'],
        'fonction_apres' => ['fonction apres', 'fonction après', 'poste apres', 'poste après', 'nouvelle fonction', 'nouveau poste', 'fonction'],
        'departement_avant' => ['departement avant', 'département avant', 'ancienne direction', 'ancien departement'],
        'departement_apres' => ['departement apres', 'département après', 'departement', 'département', 'nouvelle direction', 'nouveau departement'],
        'site_avant' => ['site avant', 'agence avant', 'ancien site'],
        'site_apres' => ['site apres', 'site après', 'site', 'agence', 'nouveau site'],
        'motif' => ['motif', 'raison', 'commentaire'],
    ];

    /**
     * @return array{importes: int, ignores: int, erreurs: list<string>}
     */
    public function importer(string $chemin, User $acteur): array
    {
        $lignes = ProfilExcelImport::readRowsFromPath($chemin);
        if ($lignes === []) {
            return ['importes' => 0, 'ignores' => 0, 'erreurs' => ['Le fichier est vide.']];
        }

        $indexEntete = ProfilExcelImport::detectHeaderRowIndex($lignes);
        $entete = $lignes[$indexEntete] ?? [];
        $colonnes = $this->colonnes($entete);

        if (! isset($colonnes['matricule']) && ! (isset($colonnes['nom'], $colonnes['prenom']))) {
            return [
                'importes' => 0,
                'ignores' => 0,
                'erreurs' => ['Le fichier doit contenir une colonne Matricule, ou les colonnes Prénom et Nom.'],
            ];
        }

        if (! isset($colonnes['type'])) {
            return [
                'importes' => 0,
                'ignores' => 0,
                'erreurs' => ['Le fichier doit contenir une colonne Type (ou Mouvement).'],
            ];
        }

        if (! isset($colonnes['date_effet'])) {
            return [
                'importes' => 0,
                'ignores' => 0,
                'erreurs' => ['Le fichier doit contenir une colonne Date.'],
            ];
        }

        $profils = Profil::query()->get(['id', 'prenom', 'nom', 'matricule']);
        $parMatricule = $this->indexerMatricules($profils);
        $importes = 0;
        $ignores = 0;
        $erreurs = [];

        DB::transaction(function () use (
            $lignes,
            $indexEntete,
            $colonnes,
            $profils,
            $parMatricule,
            $acteur,
            &$importes,
            &$ignores,
            &$erreurs,
        ) {
            foreach (array_slice($lignes, $indexEntete + 1) as $decalage => $ligne) {
                $numero = $indexEntete + $decalage + 2;
                $matricule = $this->texte($ligne, $colonnes['matricule'] ?? null);
                $prenom = $this->texte($ligne, $colonnes['prenom'] ?? null);
                $nom = $this->texte($ligne, $colonnes['nom'] ?? null);
                $typeBrut = $this->texte($ligne, $colonnes['type'] ?? null);
                $dateBrute = $this->texte($ligne, $colonnes['date_effet'] ?? null);
                $motif = $this->nullable($this->texte($ligne, $colonnes['motif'] ?? null));

                $fonctionAvant = $this->nullable($this->texte($ligne, $colonnes['fonction_avant'] ?? null));
                $fonctionApres = $this->nullable($this->texte($ligne, $colonnes['fonction_apres'] ?? null));
                $departementAvant = $this->nullable($this->texte($ligne, $colonnes['departement_avant'] ?? null));
                $departementApres = $this->nullable($this->texte($ligne, $colonnes['departement_apres'] ?? null));
                $siteAvant = $this->nullable($this->texte($ligne, $colonnes['site_avant'] ?? null));
                $siteApres = $this->nullable($this->texte($ligne, $colonnes['site_apres'] ?? null));

                if ($matricule === '' && $prenom === '' && $nom === '' && $typeBrut === '' && $dateBrute === '') {
                    continue;
                }

                $type = $this->normaliserType($typeBrut);
                if ($type === null) {
                    $ignores++;
                    $erreurs[] = "Ligne {$numero} : type de mouvement invalide (« {$typeBrut} »). Attendu : Arrivée, Départ ou Changement de poste.";

                    continue;
                }

                $dateEffet = $this->parserDate($dateBrute);
                if ($dateEffet === null) {
                    $ignores++;
                    $erreurs[] = "Ligne {$numero} : date invalide (« {$dateBrute} »).";

                    continue;
                }

                $profil = $this->trouverProfil($profils, $parMatricule, $matricule, $prenom, $nom);
                if ($profil === null) {
                    $ignores++;
                    $identite = $matricule !== '' ? $matricule : trim($prenom.' '.$nom);
                    $erreurs[] = "Ligne {$numero} : collaborateur introuvable".($identite !== '' ? " ({$identite})" : '').'.';

                    continue;
                }

                $deja = ProfilMouvement::query()
                    ->where('profil_id', $profil->id)
                    ->where('type', $type)
                    ->whereDate('date_effet', $dateEffet)
                    ->where(fn ($q) => $fonctionAvant === null ? $q->whereNull('fonction_avant') : $q->where('fonction_avant', $fonctionAvant))
                    ->where(fn ($q) => $fonctionApres === null ? $q->whereNull('fonction_apres') : $q->where('fonction_apres', $fonctionApres))
                    ->where(fn ($q) => $departementAvant === null ? $q->whereNull('departement_avant') : $q->where('departement_avant', $departementAvant))
                    ->where(fn ($q) => $departementApres === null ? $q->whereNull('departement_apres') : $q->where('departement_apres', $departementApres))
                    ->where(fn ($q) => $siteAvant === null ? $q->whereNull('site_avant') : $q->where('site_avant', $siteAvant))
                    ->where(fn ($q) => $siteApres === null ? $q->whereNull('site_apres') : $q->where('site_apres', $siteApres))
                    ->exists();

                if ($deja) {
                    $ignores++;
                    $erreurs[] = "Ligne {$numero} : mouvement déjà présent pour {$profil->matricule}.";

                    continue;
                }

                ProfilMouvement::query()->create([
                    'profil_id' => $profil->id,
                    'type' => $type,
                    'date_effet' => $dateEffet,
                    'fonction_avant' => $fonctionAvant,
                    'fonction_apres' => $fonctionApres,
                    'departement_avant' => $departementAvant,
                    'departement_apres' => $departementApres,
                    'site_avant' => $siteAvant,
                    'site_apres' => $siteApres,
                    'motif' => $motif,
                    'created_by' => $acteur->id,
                ]);

                $importes++;
            }
        });

        return [
            'importes' => $importes,
            'ignores' => $ignores,
            'erreurs' => $erreurs,
        ];
    }

    /**
     * @param  list<mixed>  $entete
     * @return array<string, int>
     */
    private function colonnes(array $entete): array
    {
        $indexes = [];
        foreach ($entete as $index => $colonne) {
            $cle = ProfilExcelImport::normalizeHeaderKey($colonne);
            if ($cle !== '' && ! isset($indexes[$cle])) {
                $indexes[$cle] = (int) $index;
            }
        }

        $colonnes = [];
        foreach (self::COLONNES as $champ => $alias) {
            foreach ($alias as $nom) {
                $cle = ProfilExcelImport::normalizeHeaderKey($nom);
                if (isset($indexes[$cle])) {
                    $colonnes[$champ] = $indexes[$cle];
                    break;
                }
            }
        }

        return $colonnes;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @return array<string, int>
     */
    private function indexerMatricules(Collection $profils): array
    {
        $index = [];
        foreach ($profils as $profil) {
            $cle = $this->cle($profil->matricule);
            if ($cle !== '' && ! isset($index[$cle])) {
                $index[$cle] = $profil->id;
            }
        }

        return $index;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @param  array<string, int>  $parMatricule
     */
    private function trouverProfil(Collection $profils, array $parMatricule, string $matricule, string $prenom, string $nom): ?Profil
    {
        $cleMatricule = $this->cle($matricule);
        if ($cleMatricule !== '' && isset($parMatricule[$cleMatricule])) {
            return $profils->firstWhere('id', $parMatricule[$cleMatricule]);
        }

        if ($prenom === '' || $nom === '') {
            return null;
        }

        $trouves = $profils->filter(
            fn (Profil $profil) => $this->cle($profil->prenom) === $this->cle($prenom)
                && $this->cle($profil->nom) === $this->cle($nom),
        );

        return $trouves->count() === 1 ? $trouves->first() : null;
    }

    private function normaliserType(string $valeur): ?string
    {
        $cle = ProfilExcelImport::normalizeHeaderKey($valeur);

        return match (true) {
            in_array($cle, ['arrivee', 'arrive', 'arrival', 'entree', 'enrolement'], true) => ProfilMouvement::TYPE_ARRIVEE,
            in_array($cle, ['depart', 'sortie', 'departure', 'fin de contrat'], true) => ProfilMouvement::TYPE_DEPART,
            in_array($cle, [
                'changement de poste',
                'changement poste',
                'mobilite',
                'mutation',
                'mutation interne',
                'promotion',
            ], true) => ProfilMouvement::TYPE_CHANGEMENT_POSTE,
            default => null,
        };
    }

    private function parserDate(string $valeur): ?string
    {
        $valeur = trim($valeur);
        if ($valeur === '') {
            return null;
        }

        if (is_numeric($valeur)) {
            $serial = (float) $valeur;
            if ($serial >= 10000 && $serial <= 80000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serial)->format('Y-m-d');
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $valeur, $m) === 1) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        try {
            return Carbon::parse($valeur)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function texte(array $ligne, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return ProfilExcelImport::cellToString($ligne[$index] ?? null);
    }

    private function nullable(string $valeur): ?string
    {
        $trim = trim($valeur);

        return $trim === '' ? null : $trim;
    }

    private function cle(?string $valeur): string
    {
        return mb_strtolower(trim((string) $valeur));
    }
}
