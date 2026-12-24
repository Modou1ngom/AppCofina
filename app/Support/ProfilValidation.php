<?php

namespace App\Support;

class ProfilValidation
{
    /**
     * @return array<string, mixed>
     */
    public static function rhFieldRules(): array
    {
        return [
            'matricule_sirh' => 'nullable|string|max:64',
            'entite' => 'nullable|string|max:255',
            'nationalite' => 'nullable|string|max:100',
            'genre' => 'nullable|string|max:20',
            'date_naissance' => 'nullable|date',
            'diplome' => 'nullable|string|max:255',
            'age' => 'nullable|integer|min:0|max:120',
            'situation_matrimoniale' => 'nullable|string|max:100',
            'nombre_enfants' => 'nullable|integer|min:0|max:30',
            'numero_cni' => 'nullable|string|max:64',
            'categorie' => 'nullable|string|max:100',
            'duree_contrat' => 'nullable|string|max:100',
            'date_debut_contrat' => 'nullable|date',
            'date_fin_contrat' => 'nullable|date',
            'date_embauche' => 'nullable|date',
            'dossier_a_jour' => 'nullable|boolean',
            'anciennete' => 'nullable|string|max:100',
            'grade' => 'nullable|string|max:100',
            'h' => 'nullable|string|max:50',
            'numero_carte_assurance' => 'nullable|string|max:64',
            'lieu_naissance' => 'nullable|string|max:255',
            'email_personnel' => 'nullable|email|max:255',
            'telephone_professionnel' => ['nullable', 'string', 'max:64', 'regex:/^[0-9+\\s\\/.()-]{6,64}$/'],
            'adresse' => 'nullable|string|max:1000',
            'ayants_droit' => 'nullable|array|max:15',
            'ayants_droit.*.nom' => 'nullable|string|max:255',
            'ayants_droit.*.lien' => 'nullable|string|max:100',
            'ayants_droit.*.date_naissance' => 'nullable|date',
            'adhesion_assurance' => 'nullable|boolean',
            'assureur' => 'nullable|string|max:255',
            'taux_couverture' => 'nullable|string|max:20',
            'beneficiaires_assurance' => 'nullable|array|max:15',
            'beneficiaires_assurance.*.nom' => 'nullable|string|max:255',
            'beneficiaires_assurance.*.lien' => 'nullable|string|max:100',
            'direction' => 'nullable|string|max:255',
            'code_poste' => 'nullable|string|max:64',
            'famille_metier' => 'nullable|string|max:255',
            'niveau' => 'nullable|string|max:100',
            'equipe' => 'nullable|string|max:255',
            'responsable_fonctionnel_id' => 'nullable|exists:profiles,id',
            'niveau_hierarchique' => 'nullable|string|max:100',
            'nombre_supervises' => 'nullable|integer|min:0|max:500',
            'statut_professionnel' => 'nullable|in:actif,suspendu,sorti',
            'date_debut_essai' => 'nullable|date',
            'date_fin_essai' => 'nullable|date',
            'validation_essai' => 'nullable|in:en_cours,valide,non_valide',
            'pays' => 'nullable|string|max:100',
            'ville' => 'nullable|string|max:100',
            'mode_travail' => 'nullable|in:presentiel,hybride,teletravail',
            'date_derniere_affectation' => 'nullable|date',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function remunerationRules(): array
    {
        return [
            'remuneration_date_effet' => 'nullable|date|required_with:remuneration_nouveau_brut,remuneration_nouveau_net',
            'remuneration_date_decision' => 'nullable|date',
            'remuneration_nouveau_brut' => 'nullable|numeric|min:0|required_with:remuneration_nouveau_net',
            'remuneration_nouveau_net' => 'nullable|numeric|min:0|required_with:remuneration_nouveau_brut',
            'remuneration_motif' => 'nullable|in:embauche,augmentation,promotion,revision',
            'remuneration_commentaire' => 'nullable|string|max:2000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function piecesDossierRules(): array
    {
        return [
            'piece_identite' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'document_contrat' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'photo_identite' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'autre_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'autre_libelle' => 'nullable|string|max:120',
            'cv' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function piecesDossierMessages(): array
    {
        return [
            'piece_identite.mimes' => 'La pièce d’identité doit être un PDF ou une image JPG ou PNG.',
            'piece_identite.max' => 'La pièce d’identité ne doit pas dépasser 5 Mo.',
            'piece_identite.uploaded' => 'La pièce d’identité n’a pas pu être envoyée. Le fichier doit faire moins de 5 Mo.',
            'document_contrat.mimes' => 'Le contrat doit être un PDF ou une image JPG ou PNG.',
            'document_contrat.max' => 'Le contrat ne doit pas dépasser 5 Mo.',
            'document_contrat.uploaded' => 'Le contrat n’a pas pu être envoyé. Le fichier doit faire moins de 5 Mo.',
            'photo_identite.image' => 'La photo d’identité doit être une image JPG ou PNG.',
            'photo_identite.mimes' => 'La photo d’identité doit être une image JPG ou PNG.',
            'photo_identite.max' => 'La photo d’identité ne doit pas dépasser 5 Mo.',
            'photo_identite.uploaded' => 'La photo d’identité n’a pas pu être envoyée. Le fichier doit faire moins de 5 Mo.',
            'autre_document.mimes' => 'Le document doit être un PDF ou une image JPG ou PNG.',
            'autre_document.max' => 'Le document ne doit pas dépasser 5 Mo.',
            'autre_document.uploaded' => 'Le document n’a pas pu être envoyé. Le fichier doit faire moins de 5 Mo.',
            'autre_libelle.max' => 'L’intitulé ne doit pas dépasser 120 caractères.',
            'cv.mimes' => 'Le CV doit être un PDF ou une image JPG ou PNG.',
            'cv.max' => 'Le CV ne doit pas dépasser 5 Mo.',
            'cv.uploaded' => 'Le CV n’a pas pu être envoyé. Le fichier doit faire moins de 5 Mo.',
        ];
    }
}
