export interface PersonneEntite {
    id: number;
    prenom: string;
    nom: string;
    matricule?: string | null;
    fonction?: string | null;
    photo: boolean;
}

export interface EnfantEntite {
    id: string;
    type: string;
    nom: string;
    href: string | null;
    effectif: number | null;
    responsable?: PersonneEntite | null;
}

export interface MembreEntite extends PersonneEntite {
    categorie?: string | null;
    departement?: string | null;
    site?: string | null;
    date_entree?: string | null;
    statut?: string | null;
}

export interface PointAnnee {
    annee: number;
    valeur: number;
}

export interface TableauEntite {
    entite: {
        type: 'direction' | 'departement';
        type_libelle: string;
        id: number;
        nom: string;
        description?: string | null;
        actif: boolean;
        parent: { nom: string; href: string | null } | null;
        modifier_href: string | null;
        enfants_libelle: string;
        sans_enfant_libelle: string;
    };
    responsable?: PersonneEntite | null;
    peut_ouvrir_profils: boolean;
    annee: number;
    annee_precedente: number;
    annees: number[];
    peut_voir_salaire: boolean;
    kpis: {
        collaborateurs: number;
        collaborateurs_variation: number | null;
        masse_annuelle: number | null;
        masse_variation: number | null;
        masse_couverts: number;
        performance: number | null;
    };
    indicateurs: { libelle: string; valeur: number | null }[];
    enfants: EnfantEntite[];
    membres: MembreEntite[];
    effectif_par_annee: PointAnnee[];
    masse_par_annee: PointAnnee[];
    repartition: { libelle: string; montant: number; part: number }[];
    evaluations: { id: number; profil_id: number; prenom?: string | null; nom?: string | null; annee?: number | null; statut?: string | null; note?: string | null; positionnement?: string | null; position?: string | null; mdv?: string | null; risque?: string | null }[];
    historique: { date: string; titre: string; detail?: string | null; montant?: number | null; profil_id: number; prenom?: string | null; nom?: string | null }[];
}
