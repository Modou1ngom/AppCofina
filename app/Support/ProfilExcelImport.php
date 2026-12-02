<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProfilExcelImport
{
    /** @var array<string, list<string>> */
    public const COLUMN_ALIASES = [
        'nom' => ['nom', 'name', 'lastname', 'last_name'],
        'prenom' => ['prenom', 'prénom', 'firstname', 'first_name'],
        'matricule_sirh' => ['matricule sirh', 'matricule_sirh', 'sirh', 'id sirh'],
        'matricule' => ['matricule', 'matricul', 'mat', 'employee_id', 'id employe', 'id employé'],
        'email' => [
            'email',
            'e-mail',
            'e mail',
            'adresse email',
            'adresse e-mail',
            'adresses mail',
            'adresse mail',
            'adresse electronique',
            'adresse électronique',
            'courriel',
            'email professionnel',
            'email professionnelle',
            'email pro',
            'mail professionnel',
            'mail pro',
            'e_mail',
            'adresse e mail',
            'messagerie',
            'messagerie electronique',
            'compte mail',
            'upn',
            'user principal name',
        ],
        'email_personnel' => [
            'email personnel',
            'e-mail personnel',
            'mail personnel',
            'adresse email personnelle',
            'adresse e-mail personnelle',
        ],
        'login' => [
            'login',
            'login ad',
            'login windows',
            'identifiant reseau',
            'identifiant réseau',
            'compte ad',
            'compte windows',
            'user login',
            'nom utilisateur',
            'samaccountname',
            'account name',
        ],
        'telephone' => [
            'telephone',
            'téléphone',
            'tel',
            'phone',
            'mobile',
            'gsm',
            'numero de telephone',
            'numéro de téléphone',
            'n telephone',
            'n° téléphone',
        ],
        'fonction' => ['fonction', 'function', 'poste', 'job', 'position', 'intitule poste', 'intitulé poste'],
        'departement' => ['departement', 'département', 'department', 'dept'],
        'direction' => ['direction', 'direction rattachement', 'direction de rattachement'],
        'site' => ['site', 'agence', 'agency', 'location'],
        'filiale' => ['filiale', 'filiale nom', 'nom filiale', 'subsidiary'],
        'numero_compte' => ['numero de compte', 'numéro de compte', 'numero_compte', 'num_compte', 'n° compte', 'n compte'],
        'code_agence' => ['code agence', 'code_agence', 'agence code', 'branch_code'],
        'telephone_professionnel' => [
            'telephone professionnel',
            'téléphone professionnel',
            'tel professionnel',
            'tel pro',
            'phone professionnel',
            'n telephone professionnel',
        ],
        'adresse' => ['adresse', 'address', 'adresse postale', 'adresse complete', 'adresse complète'],
        'lieu_naissance' => ['lieu de naissance', 'lieu naissance', 'lieu_naissance', 'birth place', 'place of birth'],
        'pays' => ['pays', 'country', 'pays residence', 'pays de residence'],
        'ville' => ['ville', 'city', 'commune'],
        'mode_travail' => ['mode de travail', 'mode travail', 'mode_travail', 'teletravail', 'télétravail', 'work mode'],
        'date_derniere_affectation' => [
            'date derniere affectation',
            'date dernière affectation',
            'date de derniere affectation',
            'date de dernière affectation',
            'derniere affectation',
            'dernière affectation',
        ],
        'code_poste' => ['code poste', 'code_poste', 'code du poste', 'job code'],
        'famille_metier' => ['famille metier', 'famille métier', 'famille_metier', 'metier', 'métier'],
        'niveau' => ['niveau'],
        'equipe' => ['equipe', 'équipe', 'team'],
        'niveau_hierarchique' => [
            'niveau hierarchique',
            'niveau hiérarchique',
            'niveau_hierarchique',
            'echelon',
            'échelon',
        ],
        'nombre_supervises' => [
            'nombre supervises',
            'nombre supervisés',
            'nombre_supervises',
            'nb supervises',
            'nb supervisés',
            'effectifs supervises',
        ],
        'statut_professionnel' => [
            'statut professionnel',
            'statut_professionnel',
            'statut pro',
        ],
        'date_debut_essai' => [
            'date debut essai',
            'date début essai',
            'date de debut essai',
            'date de début essai',
            'debut essai',
            'début essai',
        ],
        'date_fin_essai' => [
            'date fin essai',
            'date de fin essai',
            'fin essai',
            'fin de periode d essai',
            'fin de période d\'essai',
        ],
        'validation_essai' => ['validation essai', 'validation_essai', 'essai valide', 'essai validé'],
        'adhesion_assurance' => [
            'adhesion assurance',
            'adhésion assurance',
            'adhesion_assurance',
            'assure',
            'assuré',
        ],
        'assureur' => ['assureur', 'compagnie assurance', 'assurance'],
        'taux_couverture' => ['taux de couverture', 'taux couverture', 'taux_couverture', 'couverture'],
        'responsable_fonctionnel' => [
            'responsable fonctionnel',
            'responsable_fonctionnel',
            'n fonctionnel',
            'manager fonctionnel',
        ],
        'responsable_fonctionnel_matricule' => [
            'responsable fonctionnel (matricule)',
            'responsable fonctionnel matricule',
            'matricule responsable fonctionnel',
        ],
        'n_plus_1_matricule' => [
            'n+1 (matricule)',
            'n+1 matricule',
            'matricule n+1',
            'matricule n + 1',
        ],
        'n_plus_2' => [
            'n+2',
            'n_plus_2',
            'n plus 2',
            'n+2 (nom prenom)',
            'n+2 (nom prénom)',
        ],
        'n_plus_2_matricule' => [
            'n+2 (matricule)',
            'n+2 matricule',
            'matricule n+2',
        ],
        'type_contrat' => [
            'type_contrat',
            'type contrat',
            'type de contrat',
            'type du contrat',
            'contract_type',
            'contract type',
            'contrat',
            'nature contrat',
            'nature du contrat',
            'nature de contrat',
            'categorie contrat',
            'catégorie contrat',
            'categorie de contrat',
            'cdi/cdd',
            'cdi cdd',
        ],
        'statut' => ['statut', 'status', 'etat', 'état', 'statut actif', 'statut collaborateur'],
        'statut_rh' => ['statut rh', 'statut_rh', 'classification statut', 'statut rh'],
        'entite' => ['entite', 'entité', 'entity'],
        'nationalite' => ['nationalite', 'nationalité', 'nationality'],
        'genre' => ['genre', 'sexe', 'gender'],
        'date_naissance' => ['date de naissance', 'date naissance', 'date_naissance', 'ddn', 'birth date', 'date of birth'],
        'diplome' => ['diplome', 'diplôme', 'diploma'],
        'age' => ['age', 'âge'],
        'situation_matrimoniale' => ['situation matrimoniale', 'situation familiale', 'etat civil', 'état civil'],
        'nombre_enfants' => [
            'nbre d enfant',
            'nbre d\'enfant',
            'nbre d enfants',
            'nombre d enfants',
            'nombre d\'enfants',
            'nombre enfants',
            'nb enfants',
            'nbre enfant',
        ],
        'numero_cni' => ['n cni', 'n° cni', 'numero cni', 'numéro cni', 'cni', 'no cni', 'piece identite', 'pièce identité'],
        'categorie' => ['categorie', 'catégorie', 'category'],
        'duree_contrat' => ['duree', 'durée', 'duree contrat', 'durée contrat', 'duree du contrat', 'durée du contrat'],
        'date_debut_contrat' => ['date de debut contrat', 'date debut contrat', 'date de début contrat', 'debut contrat', 'début contrat'],
        'date_fin_contrat' => ['date de fin contrat', 'date fin contrat', 'fin contrat', 'fin de contrat'],
        'date_embauche' => ['date embauche', 'date d embauche', 'date d\'embauche', 'date d\'embauche', 'hire date'],
        'date_entree' => [
            'date entree dans l etablissement',
            'date d entree dans l etablissement',
            'date d\'entree dans l\'etablissement',
            'date d\'entrée dans l\'établissement',
            'date entree',
            'date d entree',
            'date d\'entree',
            'date d\'entrée',
            'date entrée',
            'date_entree',
            'date arrivee',
            'date arrivée',
            'entry date',
        ],
        'dossier_a_jour' => ['dossier a jour', 'dossier à jour', 'dossier a jour'],
        'anciennete' => ['anciennete', 'ancienneté'],
        'motif_depart' => ['motifs', 'motif', 'motif de depart', 'motif de départ', 'motifs de depart'],
        'grade' => ['grade'],
        'poste_rec' => ['poste rec', 'poste_rec'],
        'niveau_rec' => ['niveau rec', 'niveau_rec'],
        'domaine_rec' => ['domaine rec', 'domaine_rec'],
        'h' => ['h'],
        'numero_carte_assurance' => [
            'n carte assurance',
            'n° carte assurance',
            'numero carte assurance',
            'numéro carte assurance',
            'carte assurance',
            'n assurance',
        ],
        'date_sortie' => [
            'date sortie',
            'date de sortie',
            'date_sortie',
            'date depart',
            'date départ',
            'date de depart',
            'date de départ',
            'leave date',
            'exit date',
        ],
        'type_office' => [
            'type_office',
            'type office',
            'back front office',
            'back/front office',
            'office',
            'back office',
            'front office',
            'back/front',
            'front/ back',
            'front / back',
            'front/back',
            'front back',
        ],
        'n_plus_1' => [
            'n+1',
            'n_plus_1',
            'n plus 1',
            'superieur',
            'supérieur',
            'superieur hierarchique',
            'supérieur hierarchique',
            'superieur_hierarchique',
            'manager',
            'responsable',
            'n+1 (nom prenom)',
            'n+1 (nom prénom)',
        ],
    ];

    /**
     * @param  list<mixed>  $headerRow
     * @return array<string, int>
     */
    public static function mapColumns(array $headerRow): array
    {
        $headerIndexes = [];
        foreach ($headerRow as $index => $col) {
            $key = self::normalizeHeaderKey($col);
            if ($key !== '') {
                $headerIndexes[$key][] = (int) $index;
            }
        }

        $headerMap = [];
        foreach ($headerIndexes as $key => $indexes) {
            $headerMap[$key] = $indexes[0];
        }

        $mapped = [];
        foreach (self::COLUMN_ALIASES as $dbColumn => $aliases) {
            foreach ($aliases as $alias) {
                $key = self::normalizeHeaderKey($alias);
                if (isset($headerMap[$key])) {
                    $mapped[$dbColumn] = $headerMap[$key];
                    break;
                }
            }
        }

        // Le tableau RH répète l'en-tête « Matricule » : la 1re colonne est le matricule, la 2e le matricule SIRH.
        $matriculeIndexes = $headerIndexes[self::normalizeHeaderKey('matricule')] ?? [];
        if (count($matriculeIndexes) >= 2 && ! isset($mapped['matricule_sirh'])) {
            $mapped['matricule'] = $matriculeIndexes[0];
            $mapped['matricule_sirh'] = $matriculeIndexes[1];
        } elseif ($matriculeIndexes !== []) {
            $mapped['matricule'] = $matriculeIndexes[0];
        }

        // Correspondance partielle (ex. "Type de contrat (RH)")
        $partialRules = [
            'email' => ['email', 'e-mail', 'e mail', 'courriel', 'adresse mail', 'messagerie', 'electronique', 'upn', 'principal name'],
            'login' => ['login', 'identifiant', 'compte ad', 'samaccount', 'utilisateur'],
            'type_contrat' => ['type contrat', 'type de contrat', 'nature contrat', 'categorie contrat', 'contract type', 'cdi/cdd'],
            'telephone' => ['telephone', 'téléphone', 'tel', 'mobile'],
        ];

        foreach ($partialRules as $dbColumn => $needles) {
            if (isset($mapped[$dbColumn])) {
                continue;
            }
            foreach ($headerMap as $headerKey => $index) {
                if ($dbColumn === 'email' && str_contains($headerKey, 'personnel')) {
                    continue;
                }
                if ($dbColumn === 'telephone' && str_contains($headerKey, 'professionnel')) {
                    continue;
                }
                foreach ($needles as $needle) {
                    if (str_contains($headerKey, self::normalizeHeaderKey($needle))) {
                        $mapped[$dbColumn] = $index;
                        break 2;
                    }
                }
            }
        }

        return $mapped;
    }

    /**
     * Détecte la colonne qui contient le plus d'adresses e-mail (analyse des lignes données).
     *
     * @param  list<list<string>>  $sampleRows
     * @param  list<int>  $excludeIndexes
     */
    public static function inferEmailColumnIndex(array $sampleRows, array $excludeIndexes = []): ?int
    {
        $maxIndex = 0;
        foreach ($sampleRows as $row) {
            $maxIndex = max($maxIndex, count($row) - 1);
        }

        $bestIndex = null;
        $bestScore = 0;

        for ($index = 0; $index <= $maxIndex; $index++) {
            if (in_array($index, $excludeIndexes, true)) {
                continue;
            }

            $score = self::scoreColumnAsEmail($sampleRows, $index);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIndex = $index;
            }
        }

        return $bestScore >= 1 ? $bestIndex : null;
    }

    /**
     * @param  list<list<string>>  $sampleRows
     */
    public static function scoreColumnAsEmail(array $sampleRows, ?int $columnIndex): int
    {
        if ($columnIndex === null) {
            return 0;
        }

        $score = 0;
        foreach ($sampleRows as $row) {
            if (self::normalizeEmail($row[$columnIndex] ?? null) !== null) {
                $score++;
            }
        }

        return $score;
    }

    /**
     * @param  array<string, int>  $mapped
     * @param  list<mixed>  $headerRow
     * @param  list<list<string>>  $dataRows
     * @return array<string, int>
     */
    public static function refineEmailColumnMapping(array $mapped, array $headerRow, array $dataRows): array
    {
        $sample = array_slice($dataRows, 0, 40);
        $exclude = array_values(array_filter([
            $mapped['nom'] ?? null,
            $mapped['prenom'] ?? null,
            $mapped['matricule'] ?? null,
            $mapped['telephone'] ?? null,
        ], static fn ($i) => $i !== null));

        $inferred = self::inferEmailColumnIndex($sample, $exclude);
        if ($inferred === null) {
            return $mapped;
        }

        $currentScore = self::scoreColumnAsEmail($sample, $mapped['email'] ?? null);
        $inferredScore = self::scoreColumnAsEmail($sample, $inferred);

        if ($inferredScore > $currentScore) {
            $mapped['email'] = $inferred;
        }

        return $mapped;
    }

    /**
     * Lit la première feuille (valeurs calculées, hyperlinks mailto, texte enrichi).
     *
     * @return list<list<string>>
     */
    public static function readRowsFromPath(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        return self::readRowsFromWorksheet($sheet);
    }

    /**
     * Le classeur RH marque parfois des colonnes très loin (ex. CUA) sans données utiles.
     * On ne lit que les colonnes de l'en-tête, pour éviter un dépassement mémoire ou un timeout (HTTP 500).
     */
    private const MAX_IMPORT_COLUMNS = 80;

    /**
     * @return list<list<string>>
     */
    public static function readRowsFromWorksheet(Worksheet $sheet): array
    {
        $highestRow = (int) $sheet->getHighestDataRow();
        if ($highestRow < 1) {
            return [];
        }

        $maxColumn = self::detectImportColumnCount($sheet, $highestRow);
        $endColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($maxColumn);
        $rows = [];

        foreach ($sheet->getRowIterator(1, $highestRow) as $row) {
            $rowData = array_fill(0, $maxColumn, '');
            $hasValue = false;
            $cellIterator = $row->getCellIterator('A', $endColumn);
            $cellIterator->setIterateOnlyExistingCells(true);

            foreach ($cellIterator as $cell) {
                $columnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($cell->getColumn());
                if ($columnIndex < 1 || $columnIndex > $maxColumn) {
                    continue;
                }

                $value = self::extractCellValue($cell);
                $rowData[$columnIndex - 1] = $value;
                if ($value !== '') {
                    $hasValue = true;
                }
            }

            if (! $hasValue) {
                continue;
            }

            while ($rowData !== [] && end($rowData) === '') {
                array_pop($rowData);
            }

            $rows[] = $rowData;
        }

        return $rows;
    }

    private static function detectImportColumnCount(Worksheet $sheet, int $highestRow): int
    {
        $maxColumn = 1;
        $scanUntil = min(8, $highestRow);

        foreach ($sheet->getRowIterator(1, $scanUntil) as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(true);

            foreach ($cellIterator as $cell) {
                $columnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($cell->getColumn());
                if ($columnIndex > self::MAX_IMPORT_COLUMNS || $columnIndex <= $maxColumn) {
                    continue;
                }

                if (self::extractCellValue($cell) !== '') {
                    $maxColumn = $columnIndex;
                }
            }
        }

        return $maxColumn;
    }

    /**
     * Détecte la ligne d'en-têtes (les 8 premières lignes).
     *
     * @param  list<list<string>>  $rows
     */
    public static function detectHeaderRowIndex(array $rows): int
    {
        foreach (array_slice($rows, 0, 8) as $index => $row) {
            $mapped = self::mapColumns($row);
            if (isset($mapped['nom'], $mapped['prenom'])) {
                return $index;
            }
        }

        return 0;
    }

    public static function extractCellValue(Cell $cell): string
    {
        if (\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
            $excelDate = $cell->getCalculatedValue();
            if (is_numeric($excelDate)) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $excelDate)->format('Y-m-d');
                } catch (\Throwable) {
                    // Valeur non convertible : on retombe sur le texte de la cellule.
                }
            }
        }

        $value = $cell->getCalculatedValue();

        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        $str = self::cellToString($value);
        if ($str !== '') {
            return $str;
        }

        $hyperlink = $cell->getHyperlink();
        if ($hyperlink !== null) {
            $url = trim((string) $hyperlink->getUrl());
            if ($url !== '') {
                if (str_starts_with(strtolower($url), 'mailto:')) {
                    return trim(substr($url, 7));
                }

                if (filter_var($url, FILTER_VALIDATE_EMAIL)) {
                    return $url;
                }
            }
        }

        $formatted = $cell->getFormattedValue();
        if ($formatted instanceof RichText) {
            $formatted = $formatted->getPlainText();
        }

        return self::cellToString($formatted);
    }

    /**
     * @param  list<mixed>  $row
     * @param  list<int>  $excludeIndexes
     */
    public static function findEmailInRow(array $row, ?int $preferredIndex = null, array $excludeIndexes = []): ?string
    {
        if ($preferredIndex !== null && ! in_array($preferredIndex, $excludeIndexes, true)) {
            $email = self::normalizeEmail($row[$preferredIndex] ?? null);
            if ($email !== null) {
                return $email;
            }
        }

        foreach ($row as $index => $cell) {
            if (in_array((int) $index, $excludeIndexes, true)) {
                continue;
            }
            $email = self::normalizeEmail($cell);
            if ($email !== null) {
                return $email;
            }
        }

        return null;
    }

    /**
     * Résout l'e-mail d'une ligne : cellule avec @, login AD, puis prénom.nom@domaine.
     *
     * @param  list<mixed>  $row
     * @param  array<string, int>  $mappedColumns
     * @param  list<int>  $excludeIndexes
     */
    /**
     * @return array{0: ?string, 1: 'excel'|'login'|'generated'|null}
     */
    public static function resolveEmailWithSource(
        array $row,
        array $mappedColumns,
        string $prenom,
        string $nom,
        ?string $matricule = null,
        array $excludeIndexes = []
    ): array {
        $email = self::findEmailInRow($row, $mappedColumns['email'] ?? null, $excludeIndexes);
        if ($email !== null) {
            return [$email, 'excel'];
        }

        $email = self::findEmailInRow($row, null, $excludeIndexes);
        if ($email !== null) {
            return [$email, 'excel'];
        }

        if (isset($mappedColumns['login'])) {
            $email = self::emailFromLogin($row[$mappedColumns['login']] ?? null);
            if ($email !== null) {
                return [$email, 'login'];
            }
        }

        if (config('cofina.import.generate_email_from_name', false)) {
            return [self::generateEmailFromName($prenom, $nom), 'generated'];
        }

        return [null, null];
    }

    public static function resolveEmail(
        array $row,
        array $mappedColumns,
        string $prenom,
        string $nom,
        ?string $matricule = null,
        array $excludeIndexes = []
    ): ?string {
        return self::resolveEmailWithSource($row, $mappedColumns, $prenom, $nom, $matricule, $excludeIndexes)[0];
    }

    public static function emailFromLogin(mixed $value): ?string
    {
        $raw = self::cellToString($value);
        if ($raw === '') {
            return null;
        }

        $asEmail = self::normalizeEmail($raw);
        if ($asEmail !== null) {
            return $asEmail;
        }

        $domain = ltrim((string) config('cofina.email_domain', ''), '@');
        if ($domain === '') {
            return null;
        }

        if (str_contains($raw, '\\')) {
            $user = trim((string) preg_replace('/^.*\\\\/', '', $raw));

            return $user !== '' ? strtolower($user).'@'.$domain : null;
        }

        if (! str_contains($raw, '@') && ! str_contains($raw, ' ')) {
            return strtolower($raw).'@'.$domain;
        }

        return null;
    }

    public static function generateEmailFromName(string $prenom, string $nom, ?string $matricule = null): ?string
    {
        $domain = ltrim((string) config('cofina.email_domain', ''), '@');
        if ($domain === '') {
            return null;
        }

        $local = self::slugEmailPart($prenom).'.'.self::slugEmailPart($nom);
        if ($local === '.' || $local === '') {
            return null;
        }

        return strtolower($local.'@'.$domain);
    }

    public static function slugEmailPart(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        if ($value === '') {
            return '';
        }

        $value = strtr($value, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ý' => 'y', 'ÿ' => 'y', 'ç' => 'c', 'ñ' => 'n',
        ]);

        return (string) preg_replace('/[^a-z0-9]+/', '', $value);
    }

    /**
     * @param  list<list<string>>  $rows
     * @return array{header_index: int, mapped: array<string, int>, headers: list<string>}
     */
    public static function analyzeFile(string $path): array
    {
        $rows = self::readRowsFromPath($path);
        $headerIndex = self::detectHeaderRowIndex($rows);
        $header = $rows[$headerIndex] ?? [];

        return [
            'header_index' => $headerIndex,
            'mapped' => self::mapColumns($header),
            'headers' => array_map(static fn ($h) => self::cellToString($h), $header),
        ];
    }

    public static function normalizeHeaderKey(mixed $header): string
    {
        $value = strtolower(trim(self::cellToString($header)));
        if ($value === '') {
            return '';
        }

        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = str_replace(["\u{00A0}", "\xC2\xA0"], ' ', $value);
        $value = preg_replace('/[_\-]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? $value;

        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($ascii !== false) {
            $value = strtolower(trim($ascii));
        }

        return $value;
    }

    public static function cellToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            return trim($value);
        }

        if (is_int($value) || is_float($value)) {
            if (is_float($value) && abs($value) >= 1_000_000) {
                return sprintf('%.0f', $value);
            }

            return trim((string) $value);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_object($value) && method_exists($value, '__toString')) {
            return trim((string) $value);
        }

        if (is_array($value)) {
            return trim(implode(' ', array_map(
                static fn ($part) => self::cellToString($part),
                $value
            )));
        }

        return trim((string) $value);
    }

    public static function normalizeEmail(mixed $value): ?string
    {
        $raw = self::cellToString($value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/<([^>\s]+@[^>\s]+)>/', $raw, $matches)) {
            $raw = $matches[1];
        }

        if (preg_match('/[\w.+\-]+@[\w.\-]+\.[a-zA-Z]{2,}/', $raw, $matches)) {
            $candidate = strtolower($matches[0]);
            if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                return $candidate;
            }
        }

        $compact = strtolower(str_replace([' ', "\u{00A0}", "\xC2\xA0"], '', $raw));

        if (filter_var($compact, FILTER_VALIDATE_EMAIL)) {
            return $compact;
        }

        foreach (preg_split('/[;,|]/', $raw) ?: [] as $part) {
            $part = trim($part);
            if ($part !== '' && filter_var($part, FILTER_VALIDATE_EMAIL)) {
                return strtolower($part);
            }
        }

        return null;
    }

    /**
     * @return 'CDI'|'CDD'|'Stagiaire'|'Autre'|null
     */
    public static function normalizeTypeContrat(mixed $value): ?string
    {
        $raw = self::cellToString($value);
        if ($raw === '') {
            return null;
        }

        $allowed = ['CDI', 'CDD', 'Stagiaire', 'Autre'];
        foreach ($allowed as $type) {
            if (strcasecmp($raw, $type) === 0) {
                return $type;
            }
        }

        // Normalise "C.D.D.", "C D I", espaces / ponctuation pour détecter CDI/CDD
        $compact = strtoupper(preg_replace('/[\s.\-_\/\\\\]+/u', '', self::normalizeHeaderKey($raw)) ?? '');
        if ($compact === 'CDD') {
            return 'CDD';
        }
        if ($compact === 'CDI') {
            return 'CDI';
        }

        $upper = strtoupper(self::normalizeHeaderKey($raw));

        if (preg_match('/\bCDD\b/u', $upper) || str_contains($compact, 'CDD')) {
            return 'CDD';
        }

        // "durée déterminée" / "determinee" sans "indeterminee"
        if (
            (str_contains($upper, 'DETERMINE') || str_contains($upper, 'DETERMINEE'))
            && ! str_contains($upper, 'INDETERMINE')
            && ! str_contains($upper, 'INDETERMINEE')
        ) {
            return 'CDD';
        }

        if (
            preg_match('/\bSTAGIAIRE\b/u', $upper)
            || preg_match('/\bSTAGE\b/u', $upper)
            || str_contains($upper, 'INTERN')
            || $compact === 'STAGE'
            || $compact === 'STAGIAIRE'
        ) {
            return 'Stagiaire';
        }

        if (
            preg_match('/\bCDI\b/u', $upper)
            || str_contains($compact, 'CDI')
            || str_contains($upper, 'INDETERMINE')
            || str_contains($upper, 'INDETERMINEE')
            || str_contains($upper, 'TITULAIRE')
            || str_contains($upper, 'PERMANENT')
        ) {
            return 'CDI';
        }

        if (
            str_contains($upper, 'AUTRE')
            || str_contains($upper, 'OTHER')
            || str_contains($upper, 'VACATAIRE')
            || str_contains($upper, 'PRESTATAIRE')
            || str_contains($upper, 'TEMPORAIRE')
            || str_contains($upper, 'INTERIM')
        ) {
            return 'Autre';
        }

        return null;
    }
}
