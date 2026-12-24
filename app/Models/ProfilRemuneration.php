<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilRemuneration extends Model
{
    public const MOTIF_EMBAUCHE = 'embauche';

    public const MOTIF_AUGMENTATION = 'augmentation';

    public const MOTIF_PROMOTION = 'promotion';

    public const MOTIF_REVISION = 'revision';

    protected $fillable = [
        'profil_id',
        'date_effet',
        'date_decision',
        'ancien_brut',
        'nouveau_brut',
        'ancien_net',
        'nouveau_net',
        'motif',
        'commentaire',
        'piece_nom',
        'piece_chemin',
        'created_by',
        'mois_concerne',
        'date_integration',
        'departement',
        'unite',
        'emploi_occupe',
        'qualification',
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

    protected function casts(): array
    {
        return [
            'date_effet' => 'date',
            'date_decision' => 'date',
            'ancien_brut' => 'decimal:2',
            'nouveau_brut' => 'decimal:2',
            'ancien_net' => 'decimal:2',
            'nouveau_net' => 'decimal:2',
            'mois_concerne' => 'date',
            'date_integration' => 'date',
            'salaire_base' => 'decimal:2',
            'sursalaire' => 'decimal:2',
            'indemnite_anciennete' => 'decimal:2',
            'logement' => 'decimal:2',
            'affectation' => 'decimal:2',
            'interim' => 'decimal:2',
            'prime_exceptionnelle' => 'decimal:2',
            'commission' => 'decimal:2',
            'caisse' => 'decimal:2',
            'transport_imposable' => 'decimal:2',
            'treizieme_mois' => 'decimal:2',
            'gratification' => 'decimal:2',
            'conges' => 'decimal:2',
        ];
    }

    public static function motifLabels(): array
    {
        return [
            self::MOTIF_EMBAUCHE => 'Embauche',
            self::MOTIF_AUGMENTATION => 'Augmentation annuelle',
            self::MOTIF_PROMOTION => 'Promotion',
            self::MOTIF_REVISION => 'Révision salariale',
        ];
    }

    public function motifLabel(): string
    {
        return self::motifLabels()[$this->motif] ?? $this->motif;
    }

    /**
     * Rubriques de paie non nulles, dans l'ordre du fichier salaire.
     *
     * @return list<array{libelle: string, montant: mixed}>
     */
    public function composantesAffichees(): array
    {
        $libelles = [
            'salaire_base' => 'Salaire de base',
            'sursalaire' => 'Sursalaire',
            'indemnite_anciennete' => 'Ancienneté',
            'logement' => 'Logement',
            'affectation' => 'Affectation',
            'interim' => 'Intérim',
            'prime_exceptionnelle' => 'Prime exceptionnelle',
            'commission' => 'Commission',
            'caisse' => 'Caisse',
            'transport_imposable' => 'Transport imposable',
            'treizieme_mois' => '13e mois',
            'gratification' => 'Gratification',
            'conges' => 'Congés',
        ];

        $lignes = [];
        foreach ($libelles as $champ => $libelle) {
            $montant = $this->{$champ};
            if ($montant === null || (float) $montant == 0.0) {
                continue;
            }
            $lignes[] = ['libelle' => $libelle, 'montant' => $montant];
        }

        return $lignes;
    }

    public function profil(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'profil_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
