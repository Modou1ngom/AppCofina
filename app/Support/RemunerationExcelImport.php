<?php

namespace App\Support;

use App\Models\Profil;
use App\Models\ProfilRemuneration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RemunerationExcelImport
{
    /** @var array<string, list<string>> */
    public const COLONNES = [
        'matricule' => ['matricule', 'matricul', 'mat'],
        'prenom' => ['prenom', 'prénom', 'firstname', 'first name'],
        'nom' => ['nom', 'name', 'lastname', 'last name'],
        'email' => ['email', 'e-mail', 'e mail', 'courriel', 'mail'],
        'date_effet' => ['date effet', 'date d effet', 'date d\'effet', 'date effet salaire'],
        'mois_concerne' => ['mois concerne', 'mois concerné', 'mois'],
        'date_integration' => ['date integration', 'date integre', 'date intégré', 'date d integration'],
        'date_embauche' => ['date d embauche', 'date d\'embauche', 'date embauche'],
        'departement' => ['departement', 'département'],
        'brut' => ['salaire brut', 'brut', 'nouveau brut', 'salaire mensuel', 'remuneration', 'rémunération', 'salaire'],
        'net' => ['salaire net', 'net', 'nouveau net', 'net a payer', 'net à payer'],
        'salaire_base' => ['salaire de base', 'salaire base'],
        'sursalaire' => ['sursalaire'],
        'indemnite_anciennete' => ['anciennete', 'ancienneté', 'indemnite d anciennete', 'indemnité d\'ancienneté', 'indemnite anciennete', 'prime anciennete'],
        'logement' => ['logement', 'indemnite logement', 'indemnité de logement'],
        'affectation' => ['affectation', 'indemnite affectation'],
        'interim' => ['interim', 'intérim', 'indemnite interim'],
        'prime_exceptionnelle' => ['pm exceptionnelle', 'p m exceptionnelle', 'prime exceptionnelle', 'prime excep'],
        'commission' => ['commission'],
        'caisse' => ['caisse', 'prime de caisse'],
        'transport_imposable' => ['transport imp.', 'transport imp', 'transport imposable', 'transport'],
        'treizieme_mois' => ['13 mois', '13e mois', '13eme mois', 'treizieme mois'],
        'gratification' => ['gratif', 'gratification'],
        'conges' => ['conges', 'congés', 'indemnite conges'],
        'motif' => ['motif'],
        'unite' => ['unite', 'unité'],
        'emploi_occupe' => ['emploi occupe', 'emploi occupé'],
        'qualification' => ['qualification'],
    ];

    /** @var list<string> */
    private const COMPOSANTES = [
        'salaire_base',
        'sursalaire',
        'indemnite_anciennete',
        'logement',
        'affectation',
        'interim',
        'prime_exceptionnelle',
        'commission',
        'caisse',
        'transport_imposable',
        'treizieme_mois',
        'gratification',
        'conges',
    ];

    /**
     * @return array{importes: int, mis_a_jour: int, ignores: int, erreurs: list<string>}
     */
    public function importer(string $chemin, User $user, ?string $nomFichier = null): array
    {
        $classeur = \PhpOffice\PhpSpreadsheet\IOFactory::load($chemin);
        $anneeFichier = $this->anneeDansTexte((string) $nomFichier);
        $profilsQuery = Profil::query();
        $user->applyFilialeScopeToQuery($profilsQuery);
        $profils = $profilsQuery->get(['id', 'prenom', 'nom', 'email', 'email_personnel', 'matricule']);
        $parMatricule = $this->indexerMatricules($profils);
        $parEmail = $this->indexerEmails($profils);
        $importes = 0;
        $misAJour = 0;
        $ignores = 0;
        $erreurs = [];
        $feuilles = 0;

        foreach ($classeur->getAllSheets() as $feuille) {
            $lignes = ProfilExcelImport::readRowsFromWorksheet($feuille);
            if ($lignes === []) {
                continue;
            }

            $indexEntete = $this->indexEntete($lignes);
            $colonnes = $this->colonnes($lignes[$indexEntete] ?? []);
            if (! $this->enteteReconnu($colonnes)) {
                continue;
            }

            $feuilles++;
            $moisFeuille = $this->moisDepuisTitre($feuille->getTitle(), $anneeFichier);
            $plusieurs = $classeur->getSheetCount() > 1;

            foreach (array_slice($lignes, $indexEntete + 1) as $decalage => $ligne) {
                $numero = $indexEntete + $decalage + 2;
                $prefixe = $plusieurs ? 'Onglet '.$feuille->getTitle().', ligne '.$numero : 'Ligne '.$numero;
            if ($this->ligneVide($ligne)) {
                continue;
            }

            $profil = $this->trouverProfil($profils, $parMatricule, $parEmail, $ligne, $colonnes);
            if ($profil === null) {
                $ignores++;
                $erreurs[] = $prefixe.' : collaborateur introuvable ('.$this->identite($ligne, $colonnes).').';

                continue;
            }

            $montants = $this->montants($ligne, $colonnes);
            $brut = $montants['brut'];
            if ($brut === null || $brut <= 0) {
                $ignores++;
                $erreurs[] = $prefixe.' : salaire manquant pour '.$profil->prenom.' '.$profil->nom.'.';

                continue;
            }

            $dateEffet = $this->date($this->texte($ligne, $colonnes['date_effet'] ?? null))
                ?? $this->date($this->texte($ligne, $colonnes['mois_concerne'] ?? null))
                ?? $moisFeuille;
            if ($dateEffet === null) {
                $ignores++;
                $erreurs[] = $prefixe.' : mois de paie manquant pour '.$profil->prenom.' '.$profil->nom.'. Nommez l’onglet avec le mois, par exemple NOVEMBRE.';

                continue;
            }

            $precedente = ProfilRemuneration::query()
                ->where('profil_id', $profil->id)
                ->whereDate('date_effet', '<', $dateEffet)
                ->orderByDesc('date_effet')
                ->orderByDesc('id')
                ->first();

            $valeurs = [
                'date_effet' => $dateEffet,
                'nouveau_brut' => $brut,
                'nouveau_net' => $montants['net'] ?? 0,
                'motif' => $this->motif($this->texte($ligne, $colonnes['motif'] ?? null), $precedente !== null),
                'mois_concerne' => $this->date($this->texte($ligne, $colonnes['mois_concerne'] ?? null)) ?? $moisFeuille,
                'date_integration' => $this->date($this->texte($ligne, $colonnes['date_integration'] ?? null))
                    ?? $this->date($this->texte($ligne, $colonnes['date_embauche'] ?? null)),
                'departement' => $this->texteOuNull($ligne, $colonnes, 'departement'),
                'unite' => $this->texteOuNull($ligne, $colonnes, 'unite'),
                'emploi_occupe' => $this->texteOuNull($ligne, $colonnes, 'emploi_occupe'),
                'qualification' => $this->texteOuNull($ligne, $colonnes, 'qualification'),
                'created_by' => $user->id,
            ];
            foreach (self::COMPOSANTES as $composante) {
                $valeurs[$composante] = $montants['composantes'][$composante] ?? null;
            }

            $existant = ProfilRemuneration::query()
                ->where('profil_id', $profil->id)
                ->whereDate('date_effet', $dateEffet)
                ->first();

            if ($existant) {
                $existant->fill($valeurs)->save();
                $misAJour++;
            } else {
                ProfilRemuneration::query()->create($valeurs + [
                    'profil_id' => $profil->id,
                    'ancien_brut' => $precedente?->nouveau_brut,
                    'ancien_net' => $precedente?->nouveau_net,
                ]);
                $importes++;
            }
            }
        }

        if ($feuilles === 0) {
            return $this->vide('Le fichier doit contenir un matricule et au moins une rubrique de salaire (salaire de base, sursalaire, ancienneté…).');
        }

        return [
            'importes' => $importes,
            'mis_a_jour' => $misAJour,
            'ignores' => $ignores,
            'erreurs' => array_slice($erreurs, 0, 50),
        ];
    }

    /**
     * @param  array<string, int>  $colonnes
     */
    private function enteteReconnu(array $colonnes): bool
    {
        $identifie = isset($colonnes['matricule']) || isset($colonnes['email']) || isset($colonnes['nom'], $colonnes['prenom']);

        return $identifie && (isset($colonnes['brut']) || isset($colonnes['net']) || $this->aUneComposante($colonnes));
    }

    private function anneeDansTexte(string $texte): ?int
    {
        if (preg_match('/\b(20\d{2})\b/', $texte, $correspondance) === 1) {
            return (int) $correspondance[1];
        }

        return null;
    }

    private function moisDepuisTitre(string $titre, ?int $anneeFichier): ?string
    {
        $cle = ProfilExcelImport::normalizeHeaderKey($titre);
        $mois = [
            'janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6,
            'juillet' => 7, 'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12,
            'janv' => 1, 'fev' => 2, 'avr' => 4, 'juil' => 7, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
        ];
        uksort($mois, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $noms = implode('|', array_keys($mois));
        if (preg_match('/\b('.$noms.')\b(?:\s+(20\d{2}))?/', $cle, $correspondance) !== 1) {
            return null;
        }

        $numero = $mois[$correspondance[1]];
        $annee = isset($correspondance[2]) ? (int) $correspondance[2] : $anneeFichier;
        if ($annee === null) {
            $aujourdhui = now();
            $annee = (int) $aujourdhui->year;
            if ($numero > (int) $aujourdhui->month) {
                $annee--;
            }
        }

        return sprintf('%04d-%02d-01', $annee, $numero);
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
            $identifie = isset($colonnes['matricule']) || isset($colonnes['email']) || isset($colonnes['nom'], $colonnes['prenom']);
            if ($identifie && (isset($colonnes['brut']) || isset($colonnes['net']) || $this->aUneComposante($colonnes))) {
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
     * @param  array<string, int>  $colonnes
     */
    private function aUneComposante(array $colonnes): bool
    {
        foreach (self::COMPOSANTES as $composante) {
            if (isset($colonnes[$composante])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @return array{exacts: array<string, int>, alias: array<string, int>}
     */
    private function indexerMatricules(Collection $profils): array
    {
        $exacts = [];
        $alias = [];
        $ambigus = [];

        foreach ($profils as $profil) {
            $exact = strtoupper(trim((string) $profil->matricule));
            if ($exact !== '' && ! isset($exacts[$exact])) {
                $exacts[$exact] = (int) $profil->id;
            }

            foreach ($this->aliasMatricule((string) $profil->matricule) as $cle) {
                if (isset($ambigus[$cle])) {
                    continue;
                }
                $proprietaire = $alias[$cle] ?? null;
                if ($proprietaire !== null && $proprietaire !== (int) $profil->id) {
                    unset($alias[$cle]);
                    $ambigus[$cle] = true;

                    continue;
                }
                $alias[$cle] = (int) $profil->id;
            }
        }

        return ['exacts' => $exacts, 'alias' => $alias];
    }

    /**
     * @return list<string>
     */
    private function aliasMatricule(string $valeur): array
    {
        $brut = strtoupper(trim($valeur));
        if ($brut === '') {
            return [];
        }

        $alias = [$brut];
        $chiffres = preg_replace('/\D/', '', $brut) ?? '';
        if ($chiffres === '') {
            return $alias;
        }

        $nombre = ltrim($chiffres, '0');
        $nombre = $nombre === '' ? '0' : $nombre;
        $alias[] = $nombre;
        $alias[] = 'M'.$nombre;
        $alias[] = 'M'.str_pad($nombre, 4, '0', STR_PAD_LEFT);

        return array_values(array_unique($alias));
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
                    $index[$normalise] = (int) $profil->id;
                }
            }
        }

        return $index;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @param  array{exacts: array<string, int>, alias: array<string, int>}  $parMatricule
     * @param  array<string, int>  $parEmail
     * @param  list<mixed>  $ligne
     * @param  array<string, int>  $colonnes
     */
    private function trouverProfil(Collection $profils, array $parMatricule, array $parEmail, array $ligne, array $colonnes): ?Profil
    {
        $matricule = strtoupper($this->texte($ligne, $colonnes['matricule'] ?? null));
        if ($matricule !== '') {
            $id = $parMatricule['exacts'][$matricule] ?? null;
            if ($id === null) {
                foreach ($this->aliasMatricule($matricule) as $alias) {
                    if (isset($parMatricule['alias'][$alias])) {
                        $id = $parMatricule['alias'][$alias];
                        break;
                    }
                }
            }
            if ($id !== null) {
                return $profils->firstWhere('id', $id);
            }
        }

        $email = ProfilExcelImport::normalizeEmail($this->texte($ligne, $colonnes['email'] ?? null));
        if ($email !== null && isset($parEmail[$email])) {
            return $profils->firstWhere('id', $parEmail[$email]);
        }

        $prenom = $this->texte($ligne, $colonnes['prenom'] ?? null);
        $nom = $this->texte($ligne, $colonnes['nom'] ?? null);
        if ($prenom === '' || $nom === '') {
            return null;
        }

        $trouves = $profils->filter(
            fn (Profil $profil) => $this->cle($profil->prenom) === $this->cle($prenom) && $this->cle($profil->nom) === $this->cle($nom)
        );

        return $trouves->count() === 1 ? $trouves->first() : null;
    }

    /**
     * @param  list<mixed>  $ligne
     * @param  array<string, int>  $colonnes
     * @return array{brut: ?float, net: ?float, composantes: array<string, float>}
     */
    private function montants(array $ligne, array $colonnes): array
    {
        $composantes = [];
        foreach (self::COMPOSANTES as $composante) {
            $montant = $this->montant($this->texte($ligne, $colonnes[$composante] ?? null));
            if ($montant !== null) {
                $composantes[$composante] = $montant;
            }
        }

        $brut = $this->montant($this->texte($ligne, $colonnes['brut'] ?? null));
        if ($brut === null && $composantes !== []) {
            $brut = round(array_sum($composantes), 2);
        }

        return [
            'brut' => $brut,
            'net' => $this->montant($this->texte($ligne, $colonnes['net'] ?? null)),
            'composantes' => $composantes,
        ];
    }

    private function montant(string $valeur): ?float
    {
        $valeur = str_replace(["\u{00A0}", ' '], '', trim($valeur));
        if ($valeur === '') {
            return null;
        }

        if (preg_match('/,\d{1,2}$/', $valeur) === 1) {
            $valeur = str_replace('.', '', $valeur);
            $valeur = str_replace(',', '.', $valeur);
        } else {
            $valeur = str_replace(',', '', $valeur);
        }

        if (! is_numeric($valeur)) {
            return null;
        }

        return round((float) $valeur, 2);
    }

    private function date(string $valeur): ?string
    {
        $valeur = trim($valeur);
        if ($valeur === '') {
            return null;
        }

        if (is_numeric($valeur)) {
            $serie = (float) $valeur;
            if ($serie >= 10000 && $serie <= 80000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($serie)->format('Y-m-d');
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeur, $correspondance) === 1) {
            return $correspondance[0];
        }

        if (preg_match('/^(\d{4})-(\d{1,2})$/', $valeur, $correspondance) === 1) {
            return sprintf('%04d-%02d-01', (int) $correspondance[1], (int) $correspondance[2]);
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $valeur, $correspondance) === 1) {
            return sprintf('%04d-%02d-%02d', (int) $correspondance[3], (int) $correspondance[2], (int) $correspondance[1]);
        }

        if (preg_match('/^(\d{1,2})[\/\-.](\d{4})$/', $valeur, $correspondance) === 1) {
            return sprintf('%04d-%02d-01', (int) $correspondance[2], (int) $correspondance[1]);
        }

        $normalise = ProfilExcelImport::normalizeHeaderKey($valeur);
        if (preg_match('/^(janvier|fevrier|mars|avril|mai|juin|juillet|aout|septembre|octobre|novembre|decembre)\s+(\d{4})$/', $normalise, $correspondance) === 1) {
            $mois = [
                'janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6,
                'juillet' => 7, 'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12,
            ];

            return sprintf('%04d-%02d-01', (int) $correspondance[2], $mois[$correspondance[1]]);
        }

        try {
            return Carbon::parse($valeur)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function motif(string $valeur, bool $aDejaUnSalaire): string
    {
        $cle = ProfilExcelImport::normalizeHeaderKey($valeur);

        return match (true) {
            str_contains($cle, 'embauche'), str_contains($cle, 'recrut') => ProfilRemuneration::MOTIF_EMBAUCHE,
            str_contains($cle, 'promo') => ProfilRemuneration::MOTIF_PROMOTION,
            str_contains($cle, 'augment') => ProfilRemuneration::MOTIF_AUGMENTATION,
            str_contains($cle, 'revis') => ProfilRemuneration::MOTIF_REVISION,
            default => $aDejaUnSalaire ? ProfilRemuneration::MOTIF_REVISION : ProfilRemuneration::MOTIF_EMBAUCHE,
        };
    }

    /**
     * @param  list<mixed>  $ligne
     */
    private function ligneVide(array $ligne): bool
    {
        foreach ($ligne as $cellule) {
            if (ProfilExcelImport::cellToString($cellule) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<mixed>  $ligne
     * @param  array<string, int>  $colonnes
     */
    private function identite(array $ligne, array $colonnes): string
    {
        $matricule = $this->texte($ligne, $colonnes['matricule'] ?? null);
        if ($matricule !== '') {
            return $matricule;
        }

        $nom = trim($this->texte($ligne, $colonnes['prenom'] ?? null).' '.$this->texte($ligne, $colonnes['nom'] ?? null));

        return $nom !== '' ? $nom : 'ligne vide';
    }

    /**
     * @param  list<mixed>  $ligne
     * @param  array<string, int>  $colonnes
     */
    private function texteOuNull(array $ligne, array $colonnes, string $champ): ?string
    {
        $texte = $this->texte($ligne, $colonnes[$champ] ?? null);

        return $texte !== '' ? $texte : null;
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

    private function cle(?string $valeur): string
    {
        return mb_strtolower(trim((string) $valeur));
    }
}
