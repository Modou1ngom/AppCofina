<?php

namespace App\Models;

use App\Casts\OptionallyEncrypted;
use App\Support\HierarchieN1Sync;
use App\Support\ProfilOrganisationSync;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profil extends Model
{
    use HasFactory;

    public const POINTAGE_EN_ATTENTE = 'en_attente';

    public const POINTAGE_PRIS_EN_CHARGE = 'pris_en_charge';

    protected $table = 'profiles';

    /**
     * @var list<string>
     */
    protected $hidden = [
        'piece_identite_chemin',
        'document_contrat_chemin',
        'photo_identite_chemin',
        'cv_chemin',
    ];

    protected $fillable = [
        'matricule',
        'matricule_sirh',
        'prenom',
        'nom',
        'entite',
        'nationalite',
        'fonction',
        'categorie',
        'departement',
        'email',
        'numero_carte_assurance',
        'telephone',
        'site',
        'genre',
        'date_naissance',
        'diplome',
        'age',
        'situation_matrimoniale',
        'nombre_enfants',
        'numero_cni',
        'numero_compte',
        'code_agence',
        'type_contrat',
        'duree_contrat',
        'date_debut_contrat',
        'date_fin_contrat',
        'date_embauche',
        'statut',
        'pointage_statut',
        'pointage_demande_at',
        'pointage_demande_par',
        'pointage_confirme_at',
        'pointage_confirme_par',
        'pointage_commentaire',
        'statut_rh',
        'type_office',
        'n_plus_1_id',
        'n_plus_2_id',
        'filiale_id',
        'date_entree',
        'dossier_a_jour',
        'anciennete',
        'date_sortie',
        'motif_depart',
        'grade',
        'h',
        'lieu_naissance',
        'email_personnel',
        'telephone_professionnel',
        'adresse',
        'ayants_droit',
        'adhesion_assurance',
        'assureur',
        'taux_couverture',
        'beneficiaires_assurance',
        'direction',
        'code_poste',
        'famille_metier',
        'niveau',
        'equipe',
        'responsable_fonctionnel_id',
        'niveau_hierarchique',
        'nombre_supervises',
        'statut_professionnel',
        'date_debut_essai',
        'date_fin_essai',
        'validation_essai',
        'pays',
        'ville',
        'mode_travail',
        'date_derniere_affectation',
        'piece_identite_nom',
        'piece_identite_chemin',
        'document_contrat_nom',
        'document_contrat_chemin',
        'photo_identite_nom',
        'photo_identite_chemin',
        'cv_nom',
        'cv_chemin',
        'cv_document_id',
        'signature',
        'signature_enregistree_at',
        'poste_rec',
        'niveau_rec',
        'domaine_rec',
    ];

    protected $casts = [
        'date_naissance' => 'date',
        'date_debut_contrat' => 'date',
        'date_fin_contrat' => 'date',
        'date_embauche' => 'date',
        'date_entree' => 'date',
        'date_sortie' => 'date',
        'date_debut_essai' => 'date',
        'date_fin_essai' => 'date',
        'date_derniere_affectation' => 'date',
        'cv_document_id' => 'integer',
        'dossier_a_jour' => 'boolean',
        'adhesion_assurance' => 'boolean',
        'ayants_droit' => 'array',
        'beneficiaires_assurance' => 'array',
        'numero_cni' => OptionallyEncrypted::class,
        'numero_compte' => OptionallyEncrypted::class,
        'telephone' => OptionallyEncrypted::class,
        'telephone_professionnel' => OptionallyEncrypted::class,
        'email_personnel' => OptionallyEncrypted::class,
        'adresse' => OptionallyEncrypted::class,
        'lieu_naissance' => OptionallyEncrypted::class,
        'numero_carte_assurance' => OptionallyEncrypted::class,
        'nombre_supervises' => 'integer',
        'age' => 'integer',
        'nombre_enfants' => 'integer',
        'pointage_demande_at' => 'datetime',
        'pointage_confirme_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Profil $profil): void {
            if (! $profil->exists && blank($profil->date_entree)) {
                $profil->date_entree = now()->toDateString();
            }

            $profil->syncDerivedRhFields();
            ProfilOrganisationSync::appliquer($profil);
        });

        static::created(function (Profil $profil): void {
            HierarchieN1Sync::synchroniserDepuisProfil($profil);

            if ($profil->date_entree || ! $profil->created_at) {
                return;
            }

            $profil->forceFill([
                'date_entree' => $profil->created_at->toDateString(),
            ])->saveQuietly();
        });

        static::updated(function (Profil $profil): void {
            if ($profil->wasChanged(['n_plus_1_id', 'email'])) {
                HierarchieN1Sync::synchroniserDepuisProfil($profil);
            }
        });
    }

    // Relations
    public function nPlus1()
    {
        return $this->belongsTo(Profil::class, 'n_plus_1_id');
    }

    public function responsableFonctionnel()
    {
        return $this->belongsTo(Profil::class, 'responsable_fonctionnel_id');
    }

    public function nPlus2()
    {
        return $this->belongsTo(Profil::class, 'n_plus_2_id');
    }

    public function subordonnes()
    {
        return $this->hasMany(Profil::class, 'n_plus_1_id');
    }

    // Alias pour compatibilité ascendante
    public function superieurHierarchique()
    {
        return $this->nPlus1();
    }

    public function habilitationsEnTantQueDemandeur()
    {
        return $this->hasMany(Habilitation::class, 'requester_profile_id');
    }

    public function habilitationsEnTantQueBeneficiaire()
    {
        return $this->hasMany(Habilitation::class, 'beneficiary_profile_id');
    }

    public function mouvements()
    {
        return $this->hasMany(ProfilMouvement::class, 'profil_id')->orderByDesc('date_effet')->orderByDesc('id');
    }

    public function parcours()
    {
        return $this->hasMany(ProfilParcours::class, 'profil_id')->orderBy('rang');
    }

    public function remunerations()
    {
        return $this->hasMany(ProfilRemuneration::class, 'profil_id')->orderBy('date_effet')->orderBy('id');
    }

    public function evaluations()
    {
        return $this->hasMany(ProfilEvaluation::class, 'profil_id')->orderByDesc('annee')->orderByDesc('id');
    }

    public function documentsAnnexes()
    {
        return $this->hasMany(ProfilDocument::class, 'profil_id')->orderByDesc('id');
    }

    public function formations()
    {
        return $this->hasMany(ProfilFormation::class, 'profil_id')->orderByDesc('id');
    }

    // Méthodes alias pour compatibilité ascendante
    public function habilitationsAsRequester()
    {
        return $this->habilitationsEnTantQueDemandeur();
    }

    public function habilitationsAsBeneficiary()
    {
        return $this->habilitationsEnTantQueBeneficiaire();
    }

    /**
     * Relation avec les rôles (many-to-many)
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'profile_role', 'profile_id', 'role_id');
    }

    /**
     * Relation avec la filiale
     */
    public function filiale()
    {
        return $this->belongsTo(Filiale::class, 'filiale_id');
    }

    public function directionRattachee()
    {
        return $this->belongsTo(Direction::class, 'direction_id');
    }

    public function departementRattache()
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    public function serviceRattache()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function agenceRattachee()
    {
        return $this->belongsTo(Agence::class, 'agence_id');
    }

    public function pointageDemandePar()
    {
        return $this->belongsTo(User::class, 'pointage_demande_par');
    }

    public function pointageConfirmePar()
    {
        return $this->belongsTo(User::class, 'pointage_confirme_par');
    }

    public function pointageStatutLabel(): ?string
    {
        return match ($this->pointage_statut) {
            self::POINTAGE_EN_ATTENTE => 'En attente de pointage',
            self::POINTAGE_PRIS_EN_CHARGE => 'Pointage pris en charge',
            default => null,
        };
    }

    public function getFullNameAttribute()
    {
        return "{$this->prenom} {$this->nom}";
    }

    /**
     * Âge depuis la date de naissance, ancienneté depuis l'embauche ou l'entrée.
     */
    public function syncDerivedRhFields(): void
    {
        if ($this->date_naissance) {
            $this->age = $this->date_naissance->age;
        }

        $start = $this->date_embauche ?? $this->date_entree;
        if ($start) {
            $this->anciennete = self::formatAnciennete($start);
        }
    }

    public static function formatAnciennete(\DateTimeInterface $start): string
    {
        $diff = \Carbon\Carbon::parse($start)->diff(now());
        $parts = [];

        if ($diff->y > 0) {
            $parts[] = $diff->y.' an'.($diff->y > 1 ? 's' : '');
        }
        if ($diff->m > 0) {
            $parts[] = $diff->m.' mois';
        }
        if ($parts === [] && $diff->d > 0) {
            $parts[] = $diff->d.' jour'.($diff->d > 1 ? 's' : '');
        }

        return $parts === [] ? '0 jour' : implode(' ', $parts);
    }

    /**
     * Normalise "informatique" en "IT" pour le département
     */
    public function getDepartementAttribute($value)
    {
        if (! $value) {
            return $value;
        }

        // Normaliser "informatique" en "IT" (insensible à la casse)
        $normalized = preg_replace('/informatique/i', 'IT', $value);

        return $normalized;
    }

    /**
     * Normalise "informatique" en "IT" pour la fonction
     */
    public function getFonctionAttribute($value)
    {
        if (! $value) {
            return $value;
        }

        // Normaliser "informatique" en "IT" (insensible à la casse)
        $normalized = preg_replace('/informatique/i', 'IT', $value);

        return $normalized;
    }

    /**
     * Génère un matricule unique automatiquement
     * Format: M suivi d'un numéro incrémenté (ex: M1, M2, M3, etc.)
     */
    public static function generateMatricule(): string
    {
        $prefix = 'M0';

        // Récupérer tous les matricules qui commencent par "M"
        $matricules = self::where('matricule', 'like', "{$prefix}%")
            ->pluck('matricule')
            ->toArray();

        $maxNumber = 0;

        foreach ($matricules as $matricule) {
            // Extraire le numéro après "M"
            // Gère les formats: M1, M-2025-0001, etc.
            $numberPart = substr($matricule, 1); // Enlève le "M"

            // Si le format est M-YYYY-XXXX, extraire le dernier nombre
            if (preg_match('/-(\d+)$/', $numberPart, $matches)) {
                $number = (int) $matches[1];
            } elseif (preg_match('/^(\d+)/', $numberPart, $matches)) {
                // Format simple M1, M2, etc.
                $number = (int) $matches[1];
            } else {
                // Essayer de convertir directement en extrayant tous les chiffres
                $number = (int) preg_replace('/[^0-9]/', '', $numberPart);
            }

            if ($number > $maxNumber) {
                $maxNumber = $number;
            }
        }

        $nextNumber = $maxNumber + 1;

        return "{$prefix}{$nextNumber}";
    }

    public static function normaliserModeTravail(mixed $valeur): ?string
    {
        $texte = self::cleNormalisee($valeur);
        if ($texte === '') {
            return null;
        }

        return match (true) {
            str_contains($texte, 'hybrid') => 'hybride',
            str_contains($texte, 'tele') => 'teletravail',
            str_contains($texte, 'present') => 'presentiel',
            default => is_string($valeur) ? trim($valeur) : null,
        };
    }

    public static function normaliserStatutProfessionnel(mixed $valeur): ?string
    {
        $texte = self::cleNormalisee($valeur);
        if ($texte === '') {
            return null;
        }

        return match ($texte) {
            'actif', 'titulaire', 'active' => 'actif',
            'suspendu', 'suspendue' => 'suspendu',
            'sorti', 'sortie', 'inactif' => 'sorti',
            default => is_string($valeur) ? trim($valeur) : null,
        };
    }

    private static function cleNormalisee(mixed $valeur): string
    {
        $texte = mb_strtolower(trim((string) $valeur));
        $texte = strtr($texte, [
            'é' => 'e',
            'è' => 'e',
            'ê' => 'e',
            'à' => 'a',
        ]);

        return preg_replace('/[^a-z0-9]+/', '', $texte) ?? '';
    }
}
