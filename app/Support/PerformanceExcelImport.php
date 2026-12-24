<?php

namespace App\Support;

use App\Models\Profil;
use App\Models\ProfilEvaluation;
use App\Models\User;
use Illuminate\Support\Collection;

class PerformanceExcelImport
{
    /** @var array<string, list<string>> */
    public const COLONNES = [
        'prenom' => ['prenom', 'prénom', 'firstname', 'first name'],
        'nom' => ['nom', 'name', 'lastname', 'last name'],
        'email' => ['email', 'e-mail', 'e mail', 'courriel', 'mail'],
        'statut' => ['statut evaluation', 'statut évaluation', 'statut de l evaluation', 'statut de l\'évaluation'],
        'note' => ['note finale', 'note', 'score'],
        'positionnement' => ['positionnement', 'position'],
        'annee' => ['annee', 'année', 'year'],
    ];

    /**
     * @return array{importes: int, mis_a_jour: int, ignores: int, erreurs: list<string>}
     */
    public function importer(string $chemin, User $user, int $anneeDefaut): array
    {
        $lignes = ProfilExcelImport::readRowsFromPath($chemin);
        if ($lignes === []) {
            return ['importes' => 0, 'mis_a_jour' => 0, 'ignores' => 0, 'erreurs' => ['Le fichier est vide.']];
        }

        $indexEntete = ProfilExcelImport::detectHeaderRowIndex($lignes);
        $entete = $lignes[$indexEntete] ?? [];
        $colonnes = $this->colonnes($entete);

        if (! isset($colonnes['email']) && ! (isset($colonnes['nom'], $colonnes['prenom']))) {
            return [
                'importes' => 0,
                'mis_a_jour' => 0,
                'ignores' => 0,
                'erreurs' => ['Le fichier doit contenir une colonne Email, ou les colonnes Prénom et Nom.'],
            ];
        }

        if (! isset($colonnes['statut']) && ! isset($colonnes['note']) && ! isset($colonnes['positionnement'])) {
            return [
                'importes' => 0,
                'mis_a_jour' => 0,
                'ignores' => 0,
                'erreurs' => ['Le fichier doit contenir au moins une colonne parmi Statut évaluation, Note finale et Positionnement.'],
            ];
        }

        $profilsQuery = Profil::query();
        $user->applyFilialeScopeToQuery($profilsQuery);
        $profils = $profilsQuery->get(['id', 'prenom', 'nom', 'email', 'email_personnel']);
        $parEmail = $this->indexerEmails($profils);
        $importes = 0;
        $misAJour = 0;
        $ignores = 0;
        $erreurs = [];

        foreach (array_slice($lignes, $indexEntete + 1) as $decalage => $ligne) {
            $numero = $indexEntete + $decalage + 2;
            $prenom = $this->texte($ligne, $colonnes['prenom'] ?? null);
            $nom = $this->texte($ligne, $colonnes['nom'] ?? null);
            $email = ProfilExcelImport::normalizeEmail($this->texte($ligne, $colonnes['email'] ?? null));
            $statut = $this->texte($ligne, $colonnes['statut'] ?? null);
            $note = $this->texte($ligne, $colonnes['note'] ?? null);
            $positionnement = $this->texte($ligne, $colonnes['positionnement'] ?? null);
            $anneeLue = $this->texte($ligne, $colonnes['annee'] ?? null);

            if ($prenom === '' && $nom === '' && $email === null && $statut === '' && $note === '' && $positionnement === '') {
                continue;
            }

            $profil = $this->trouverProfil($profils, $parEmail, $email, $prenom, $nom);
            if ($profil === null) {
                $ignores++;
                $identite = trim($prenom.' '.$nom);
                $erreurs[] = 'Ligne '.$numero.' : collaborateur introuvable'.($email ? ' ('.$email.')' : ($identite !== '' ? ' ('.$identite.')' : '')).'.';

                continue;
            }

            $annee = $this->annee($anneeLue, $anneeDefaut);
            $existant = ProfilEvaluation::query()
                ->where('profil_id', $profil->id)
                ->where('annee', $annee)
                ->first();

            $valeurs = [
                'statut_evaluation' => $statut !== '' ? $statut : null,
                'note_finale' => $note !== '' ? $note : null,
                'positionnement' => $positionnement !== '' ? $positionnement : null,
                'position_9box_actuelle' => $positionnement !== '' ? $positionnement : null,
                'created_by' => $user->id,
            ];

            if ($existant) {
                $existant->fill($valeurs)->save();
                $misAJour++;
            } else {
                ProfilEvaluation::query()->create(['profil_id' => $profil->id, 'annee' => $annee] + $valeurs);
                $importes++;
            }
        }

        return [
            'importes' => $importes,
            'mis_a_jour' => $misAJour,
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
    private function indexerEmails(Collection $profils): array
    {
        $index = [];
        foreach ($profils as $profil) {
            foreach ([$profil->email, $profil->email_personnel] as $email) {
                $normalise = ProfilExcelImport::normalizeEmail($email);
                if ($normalise !== null && ! isset($index[$normalise])) {
                    $index[$normalise] = $profil->id;
                }
            }
        }

        return $index;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @param  array<string, int>  $parEmail
     */
    private function trouverProfil(Collection $profils, array $parEmail, ?string $email, string $prenom, string $nom): ?Profil
    {
        if ($email !== null && isset($parEmail[$email])) {
            return $profils->firstWhere('id', $parEmail[$email]);
        }

        if ($prenom === '' || $nom === '') {
            return null;
        }

        $trouves = $profils->filter(fn (Profil $profil) => $this->cle($profil->prenom) === $this->cle($prenom) && $this->cle($profil->nom) === $this->cle($nom));

        return $trouves->count() === 1 ? $trouves->first() : null;
    }

    private function texte(array $ligne, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return ProfilExcelImport::cellToString($ligne[$index] ?? null);
    }

    private function annee(string $valeur, int $defaut): int
    {
        if (preg_match('/\b(19|20)\d{2}\b/', $valeur, $correspondance) === 1) {
            return (int) $correspondance[0];
        }

        return $defaut;
    }

    private function cle(?string $valeur): string
    {
        return mb_strtolower(trim((string) $valeur));
    }
}
