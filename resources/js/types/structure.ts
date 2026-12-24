export interface PersonneStructure {
    id: number;
    prenom: string;
    nom: string;
    matricule?: string | null;
    fonction?: string | null;
    photo: boolean;
}

export interface MembreStructure extends PersonneStructure {
    categorie?: string | null;
    departement?: string | null;
    site?: string | null;
    date_entree?: string | null;
    statut?: string | null;
}

export interface PointStructure {
    annee: number;
    valeur: number;
}

export interface EnfantStructure {
    id: number;
    type: string;
    nom: string;
    href: string;
    effectif: number | null;
    responsable?: PersonneStructure | null;
}

export interface NoeudHierarchie extends PersonneStructure {
    equipe: number;
    n_plus_1_externe: string | null;
    enfants: NoeudHierarchie[];
}

export interface HierarchieStructure {
    racine: NoeudHierarchie | null;
    membres_rattaches: number;
    orphelins: NoeudHierarchie[];
    peut_definir: boolean;
    choix: { id: number; prenom: string; nom: string; matricule: string }[];
}

export interface TableauStructureDonnees {
    structure: {
        type: 'direction' | 'departement' | 'service' | 'agence';
        libelle_type: string;
        id: number;
        nom: string;
        description?: string | null;
        actif: boolean;
        url_modifier: string;
        libelle_enfants: string;
        parent?: { nom: string; href: string } | null;
    };
    responsable?: PersonneStructure | null;
    annee: number;
    annee_precedente: number;
    annees: number[];
    peut_voir_salaire: boolean;
    peut_voir_performance: boolean;
    kpis: {
        collaborateurs: number;
        collaborateurs_variation: number | null;
        masse_annuelle: number | null;
        masse_variation: number | null;
        masse_couverts: number;
        performance: number | null;
    };
    effectif_mensuel: { libelle: string; valeur: number; cdi: number; cdd: number; stage: number }[];
    indicateurs_cles: { cle: string; libelle: string; valeur: number; part: number; femmes: number; hommes: number; couleur: string }[];
    agenda: {
        cle: string;
        libelle: string;
        ton: string;
        date: string;
        jours: number;
        profil_id: number;
        nom: string;
        fonction: string | null;
    }[];
    composition: {
        total: number;
        contrats: { libelle: string; valeur: number; couleur: string }[];
        genres: { libelle: string; valeur: number }[];
        anciennete_moyenne: number | null;
    };
    enfants: EnfantStructure[];
    hierarchie: HierarchieStructure;
    membres: MembreStructure[];
    effectif_par_annee: PointStructure[];
    masse_par_annee: PointStructure[];
    repartition: { libelle: string; montant: number; part: number }[];
    evaluations: { id: number; profil_id: number; prenom?: string | null; nom?: string | null; annee?: number | null; statut?: string | null; note?: string | null; positionnement?: string | null; position?: string | null; mdv?: string | null; risque?: string | null }[];
    habilitations: {
        id: number;
        href: string;
        beneficiaire: string;
        beneficiaire_id: number;
        fonction: string | null;
        demandeur: string;
        type: string | null;
        applications: string[];
        statut: string;
        ton: string;
        date: string | null;
    }[];
}
