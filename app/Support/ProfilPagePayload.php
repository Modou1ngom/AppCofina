<?php

namespace App\Support;

use App\Models\Profil;

class ProfilPagePayload
{
    /**
     * Colonnes utiles à la liste des collaborateurs.
     *
     * @var list<string>
     */
    public const LISTE = [
        'id',
        'matricule',
        'prenom',
        'nom',
        'fonction',
        'departement',
        'email',
        'site',
        'type_contrat',
        'statut',
        'pointage_statut',
    ];

    /**
     * Champs affichés ou utilisés par la fiche collaborateur.
     *
     * @var list<string>
     */
    public const FICHE = [
        'id',
        'matricule',
        'matricule_sirh',
        'prenom',
        'nom',
        'fonction',
        'departement',
        'email',
        'telephone',
        'site',
        'type_contrat',
        'statut',
        'pointage_statut',
        'date_entree',
        'date_sortie',
        'motif_depart',
        'entite',
        'diplome',
        'categorie',
        'type_office',
        'duree_contrat',
        'date_debut_contrat',
        'date_fin_contrat',
        'date_embauche',
        'dossier_a_jour',
        'anciennete',
        'grade',
        'h',
        'direction',
        'code_poste',
        'famille_metier',
        'niveau',
        'equipe',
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
        'document_contrat_nom',
        'photo_identite_nom',
        'cv_nom',
        'cv_document_id',
        'filiale_id',
        'n_plus_1_id',
        'n_plus_2_id',
        'responsable_fonctionnel_id',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function liste(Profil $profil): array
    {
        return $profil->only(self::LISTE);
    }

    /**
     * @return array<string, mixed>
     */
    public static function fiche(Profil $profil): array
    {
        return $profil->only(self::FICHE);
    }
}
