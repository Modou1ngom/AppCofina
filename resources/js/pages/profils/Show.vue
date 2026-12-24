<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { type BreadcrumbItem } from '@/types';
import { Activity, Award, Briefcase, Building2, Calendar, Camera, Check, ChevronDown, ChevronRight, Clock, Coins, FileText, Files, GraduationCap, Hash, History, Home, Mail, MapPin, Network, ScrollText, Star, TrendingUp, Users, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import { useAppDialog } from '@/composables/useAppDialog';


const { confirmer: confirmerDialogue, demander } = useAppDialog();

interface Props {
    profil: {
        id: number;
        matricule: string;
        prenom: string;
        nom: string;
        fonction?: string;
        departement?: string;
        email?: string | null;
        telephone?: string;
        compte_utilisateur?: {
            id: number;
            email: string;
            name: string;
        } | null;
        site?: string;
        type_contrat: string;
        statut: string;
        pointage_statut?: string | null;
        pointage_statut_label?: string | null;
        date_entree?: string | null;
        date_sortie?: string | null;
        motif_depart?: string | null;
        matricule_sirh?: string | null;
        entite?: string | null;
        nationalite?: string | null;
        genre?: string | null;
        date_naissance?: string | null;
        diplome?: string | null;
        formations?: Array<{
            id: number;
            type: 'formation' | 'certificat';
            type_label: string;
            intitule: string;
            organisme: string | null;
            annee: number | null;
            piece_nom?: string | null;
        }>;
        age?: number | null;
        situation_matrimoniale?: string | null;
        nombre_enfants?: number | null;
        numero_cni?: string | null;
        categorie?: string | null;
        type_office?: string | null;
        duree_contrat?: string | null;
        date_debut_contrat?: string | null;
        date_fin_contrat?: string | null;
        date_embauche?: string | null;
        dossier_a_jour?: boolean | null;
        anciennete?: string | null;
        grade?: string | null;
        h?: string | null;
        numero_carte_assurance?: string | null;
        lieu_naissance?: string | null;
        email_personnel?: string | null;
        telephone_professionnel?: string | null;
        adresse?: string | null;
        ayants_droit?: Array<{ nom: string; lien?: string | null; date_naissance?: string | null }> | null;
        adhesion_assurance?: boolean | null;
        assureur?: string | null;
        taux_couverture?: string | null;
        beneficiaires_assurance?: Array<{ nom: string; lien?: string | null }> | null;
        direction?: string | null;
        filiale?: { nom: string } | null;
        code_poste?: string | null;
        famille_metier?: string | null;
        niveau?: string | null;
        equipe?: string | null;
        niveau_hierarchique?: string | null;
        nombre_supervises?: number | null;
        statut_professionnel?: string | null;
        date_debut_essai?: string | null;
        date_fin_essai?: string | null;
        validation_essai?: string | null;
        pays?: string | null;
        ville?: string | null;
        mode_travail?: string | null;
        date_derniere_affectation?: string | null;
        date_debut_essai?: string | null;
        date_fin_essai?: string | null;
        validation_essai?: string | null;
        piece_identite_nom?: string | null;
        piece_identite_depose_le?: string | null;
        document_contrat_nom?: string | null;
        document_contrat_depose_le?: string | null;
        photo_identite?: boolean;
        cv_nom?: string | null;
        cv_depose_le?: string | null;
        cv_document_id?: number | null;
        documents_annexes?: Array<{
            id: number;
            libelle: string;
            type?: string | null;
            type_label?: string | null;
            nom: string;
            statut?: string | null;
            statut_label?: string | null;
            source?: string | null;
            motif_refus?: string | null;
            created_at?: string | null;
            valide_le?: string | null;
        }>;
        responsable_fonctionnel?: { prenom: string; nom: string; matricule: string } | null;
        n_plus_1?: {
            id: number;
            prenom: string;
            nom: string;
            matricule: string;
        };
        n_plus_2?: {
            id: number;
            prenom: string;
            nom: string;
            matricule: string;
        };
        subordonnes?: Array<{
            id: number;
            prenom: string;
            nom: string;
            matricule: string;
        }>;
        parcours?: Array<{
            id: number;
            rang: number;
            poste: string;
            departement: string | null;
            date_debut: string | null;
            date_fin: string | null;
        }>;
        mouvements?: Array<{
            id: number;
            type: string;
            type_label: string;
            date_effet: string | null;
            motif: string | null;
            fonction_avant: string | null;
            fonction_apres: string | null;
            departement_avant: string | null;
            departement_apres: string | null;
            site_avant: string | null;
            site_apres: string | null;
            createur?: string | null;
        }>;
        remunerations?: Array<{
            id: number;
            date_effet: string | null;
            date_decision: string | null;
            ancien_brut: string | number | null;
            nouveau_brut: string | number | null;
            ancien_net: string | number | null;
            nouveau_net: string | number | null;
            motif_label: string;
            commentaire: string | null;
            piece_nom?: string | null;
            date_integration?: string | null;
            departement?: string | null;
            unite?: string | null;
            emploi_occupe?: string | null;
            qualification?: string | null;
            composantes?: Array<{ libelle: string; montant: string | number | null }>;
        }>;
        evaluations?: Array<{
            id: number;
            annee: number | null;
            statut_evaluation?: string | null;
            note_finale?: string | null;
            positionnement?: string | null;
            position_9box_precedente: string | null;
            position_9box_actuelle: string | null;
            parcours_annee: string | null;
            mdv_precedent: string | null;
            mdv_actuel: string | null;
            risque_label: string | null;
            prochain_poste: string | null;
            readiness: string | null;
            forces?: string | null;
            gaps?: string | null;
            adn_cofina?: string | null;
            competences_techniques?: string | null;
            engagement?: string | null;
            commentaire: string | null;
        }>;
    };
    etapes?: Array<{ key: string; label: string }>;
    peutGerer?: boolean;
    peutDeclarerDocuments?: boolean;
    peutValiderDocumentsRh?: boolean;
    peutValiderDocumentsDrh?: boolean;
    typesDocumentsAdministratifs?: Record<string, string>;
}

const props = defineProps<Props>();
const page = usePage();

const peutGerer = computed(() => props.peutGerer !== false);
const peutGererMouvements = computed(() => Boolean((page.props.auth as { peutGererMouvements?: boolean } | undefined)?.peutGererMouvements));
const peutDeclarerDocuments = computed(() => props.peutDeclarerDocuments === true);
const peutValiderDocumentsRh = computed(() => props.peutValiderDocumentsRh === true);
const peutValiderDocumentsDrh = computed(() => props.peutValiderDocumentsDrh === true);
const typesDocumentsAdministratifs = computed(() => props.typesDocumentsAdministratifs ?? {
    cni: 'CNI / pièce d’identité',
    passeport: 'Passeport',
    attestation_domicile: 'Attestation de domicile',
    rib: 'RIB / identité bancaire',
    diplome: 'Diplôme',
    certificat_medical: 'Certificat médical',
    acte_naissance: 'Acte de naissance',
    autre: 'Autre document',
});

const etapes = computed(() =>
    props.etapes && props.etapes.length > 0
        ? props.etapes
        : [{ key: 'vue_ensemble', label: "Vue d'ensemble" }],
);

const onglets = computed(() => {
    const ordre = ['vue_ensemble', 'parcours', 'formation', 'remuneration', 'evaluation'];
    const disponibles = new Map(etapes.value.map((etape) => [etape.key, etape]));

    return ordre.flatMap((key) => {
        if (key === 'formation') {
            return [{ key: 'formation', label: 'Formation' }];
        }
        const etape = disponibles.get(key);
        return etape ? [etape] : [];
    });
});

const icones: Record<string, typeof Home> = {
    vue_ensemble: Home,
    parcours: Briefcase,
    remuneration: Wallet,
    evaluation: Star,
    formation: GraduationCap,
};

const onglet = ref(etapes.value[0]?.key ?? 'vue_ensemble');

const montant = (valeur: string | number | null | undefined) => {
    if (valeur === null || valeur === undefined || valeur === '') {
        return '—';
    }

    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })
        .format(Number(valeur))
        .replace(/[\u202f\u00a0]/g, ' ');
};

const montantNombre = (valeur: string | number | null | undefined) => {
    const nombre = Number(valeur);
    return Number.isFinite(nombre) ? nombre : 0;
};

const formatDate = (valeur: string | null | undefined) => {
    if (!valeur) {
        return '—';
    }
    const iso = String(valeur).slice(0, 10);
    const [annee, mois, jour] = iso.split('-');
    return jour && mois && annee ? `${jour}/${mois}/${annee}` : iso;
};

const moisAnnee = (valeur: string | null | undefined) => {
    if (!valeur) {
        return '';
    }
    const [annee, mois] = String(valeur).slice(0, 10).split('-');
    return mois && annee ? `${mois}/${annee}` : '';
};

const periodeParcours = (debutIso: string | null | undefined, finIso: string | null | undefined, actuel: boolean) => {
    const debut = moisAnnee(debutIso);
    const fin = moisAnnee(finIso);
    if (actuel) {
        return debut ? `Depuis ${debut}` : 'Poste actuel';
    }
    if (debut && fin && debut !== fin) {
        return `${debut} – ${fin}`;
    }
    return debut || formatDate(debutIso);
};

const classeBadgeParcours = (actuel: boolean, type: string) => {
    if (actuel) {
        return 'bg-emerald-50 text-emerald-800';
    }
    if (type === 'changement_poste') {
        return 'bg-blue-50 text-blue-800';
    }
    return 'bg-blue-50 text-blue-800';
};

const libelleMode = (valeur: string | null | undefined) => {
    if (valeur === 'presentiel') {
        return 'Présentiel';
    }
    if (valeur === 'hybride') {
        return 'Hybride';
    }
    if (valeur === 'teletravail') {
        return 'Télétravail';
    }
    return valeur || '';
};

const voitRemuneration = computed(() => etapes.value.some((etape) => etape.key === 'remuneration'));
const voitEvaluation = computed(() => etapes.value.some((etape) => etape.key === 'evaluation'));

const initiales = computed(() =>
    `${props.profil.prenom?.[0] ?? ''}${props.profil.nom?.[0] ?? ''}`.toUpperCase(),
);

const statutVisuel = computed(() => {
    if (props.profil.pointage_statut === 'en_attente') {
        return { label: 'En attente de pointage', classe: 'bg-amber-50 text-amber-900' };
    }
    if (props.profil.statut_professionnel === 'suspendu') {
        return { label: 'Suspendu', classe: 'bg-amber-50 text-amber-900' };
    }
    if (props.profil.statut !== 'actif' || props.profil.statut_professionnel === 'sorti') {
        return { label: 'Sorti', classe: 'bg-slate-100 text-slate-800' };
    }
    return { label: 'En poste', classe: 'bg-emerald-50 text-emerald-800' };
});

const faitsIdentite = computed(() => {
    const profil = props.profil;
    const direction = (profil.direction || '').trim();
    const departement = (profil.departement || '').trim();
    const departementDistinct = departement.toLocaleLowerCase('fr-FR') !== direction.toLocaleLowerCase('fr-FR');
    return [
        { icone: Hash, label: 'Matricule', valeur: profil.matricule },
        { icone: Building2, label: 'Entité', valeur: profil.entite || profil.filiale?.nom || '' },
        { icone: Network, label: 'Direction', valeur: direction },
        ...(departementDistinct ? [{ icone: Building2, label: 'Département', valeur: departement }] : []),
        { icone: MapPin, label: 'Service / Agence', valeur: profil.site || '' },
        { icone: Award, label: 'Grade', valeur: profil.grade || '' },
        { icone: FileText, label: 'Contrat', valeur: profil.type_contrat || '' },
        { icone: Calendar, label: 'Date d’entrée', valeur: formatDate(profil.date_entree) },
        { icone: Clock, label: 'Ancienneté', valeur: profil.anciennete || '' },
    ].filter((fait) => fait.valeur && fait.valeur !== '—');
});

const infosCles = computed(() => [
    { label: 'Poste actuel', valeur: props.profil.fonction || '—', icone: Network, ton: 'bg-[#EFF6FF] text-[#2563EB]' },
    { label: 'Grade', valeur: props.profil.grade || '—', icone: TrendingUp, ton: 'bg-[#ECFDF5] text-[#059669]' },
    { label: 'Ancienneté', valeur: props.profil.anciennete || '—', icone: Calendar, ton: 'bg-[#FFF1F2] text-[#BE123C]' },
    { label: 'Affectation', valeur: affectationCourte.value, icone: MapPin, ton: 'bg-[#FFF7ED] text-[#EA580C]' },
]);

const affectationCourte = computed(() => {
    const lieu = [props.profil.ville, props.profil.pays].filter(Boolean).join(', ');
    return lieu || props.profil.site || libelleMode(props.profil.mode_travail) || '—';
});

const contactHref = computed(() => {
    if (props.profil.email) {
        return `mailto:${props.profil.email}`;
    }
    if (props.profil.telephone) {
        return `tel:${props.profil.telephone}`;
    }
    return null;
});

const lieuLisible = (valeur: string | null | undefined) => {
    const texte = valeur?.trim();
    if (!texte) {
        return '';
    }
    const minuscule = texte.toLocaleLowerCase('fr-FR');
    if (minuscule === 'senegal' || minuscule === 'sénégal') {
        return 'Sénégal';
    }
    return minuscule.charAt(0).toLocaleUpperCase('fr-FR') + minuscule.slice(1);
};

const resumeParcours = computed(() => {
    // Aligner sur la « Date d’entrée » affichée en en-tête (pas date_embauche).
    const entree = formatDate(props.profil.date_entree || props.profil.date_embauche);
    const ville = lieuLisible(props.profil.ville);
    const pays = lieuLisible(props.profil.pays);
    const lieu = ville && pays ? `${ville} (${pays})` : ville || pays || props.profil.entite || props.profil.filiale?.nom;
    const phrases: string[] = [];

    if (entree !== '—') {
        phrases.push(
            `Entrée${lieu ? ` à ${lieu}` : ''} le ${entree}${props.profil.fonction ? `, actuellement ${props.profil.fonction}` : ''}.`,
        );
    } else if (props.profil.fonction) {
        phrases.push(`Poste actuel : ${props.profil.fonction}.`);
    }

    const changement = (props.profil.mouvements ?? []).find((mouvement) =>
        mouvement.type === 'changement_poste'
        && texteComparable(mouvement.fonction_avant) !== texteComparable(mouvement.fonction_apres)
        && Boolean(mouvement.fonction_apres),
    );
    if (changement?.fonction_apres) {
        phrases.push(
            `Dernier changement de poste le ${formatDate(changement.date_effet)} vers ${changement.fonction_apres}.`,
        );
    }

    return phrases.join(' ') || 'Le résumé apparaîtra lorsque l’entrée ou les mouvements seront renseignés.';
});

const texteComparable = (valeur: string | null | undefined) => (valeur ?? '').trim().toLocaleLowerCase('fr-FR');

const miseAJourProfil = (mouvement: { motif: string | null }) => mouvement.motif === 'Mise à jour du profil';

const indexMois = (label: string) => {
    const [mois, annee] = label.split('/').map(Number);
    return annee * 12 + mois;
};

const moisPrecedent = (iso: string) => {
    const [annee, mois] = iso.slice(0, 10).split('-').map(Number);
    const date = new Date(annee, mois - 2, 1);
    return `${String(date.getMonth() + 1).padStart(2, '0')}/${date.getFullYear()}`;
};

const libellePeriode = (debutIso: string, suivantIso: string | null, actuel: boolean) => {
    const debut = moisAnnee(debutIso);
    if (actuel) {
        return debut ? `Depuis ${debut}` : 'Poste actuel';
    }
    if (!suivantIso) {
        return debut || formatDate(debutIso);
    }
    const suivant = moisAnnee(suivantIso);
    let fin = moisAnnee(jourAvant(suivantIso));
    if (fin && suivant && indexMois(fin) >= indexMois(suivant)) {
        fin = moisPrecedent(suivantIso);
    }
    if (!debut) {
        return fin || formatDate(debutIso);
    }
    if (!fin || indexMois(fin) < indexMois(debut)) {
        return debut;
    }
    return debut === fin ? debut : `${debut} – ${fin}`;
};

const jourAvant = (iso: string) => {
    const date = new Date(`${iso.slice(0, 10)}T12:00:00`);
    date.setDate(date.getDate() - 1);
    const mois = String(date.getMonth() + 1).padStart(2, '0');
    const jour = String(date.getDate()).padStart(2, '0');
    return `${date.getFullYear()}-${mois}-${jour}`;
};

const historiqueParcours = computed(() => {
    const profil = props.profil;
    const etapesImportees = profil.parcours ?? [];
    if (etapesImportees.length > 0) {
        return etapesImportees.map((etape, index, liste) => {
            const actuel = etape.rang === 0;
            return {
                id: String(etape.id),
                date: periodeParcours(etape.date_debut, etape.date_fin, actuel),
                titre: etape.poste,
                detail: etape.departement || '',
                badge: actuel ? 'Poste actuel' : 'Poste antérieur',
                classe: classeBadgeParcours(actuel, ''),
                point: index === liste.length - 1 && liste.length > 1,
            };
        });
    }

    const mouvements = profil.mouvements ?? [];
    const carrieres = mouvements.filter((mouvement) => !miseAJourProfil(mouvement));

    if (carrieres.length === 0) {
        return profil.fonction
            ? [{
                id: 'actuel',
                date: periodeParcours(profil.date_entree || profil.date_embauche, null, true),
                titre: profil.fonction,
                detail: [profil.departement, profil.site].filter(Boolean).join(' · '),
                badge: 'Poste actuel',
                classe: classeBadgeParcours(true, ''),
                point: true,
            }]
            : [];
    }

    const chrono = [...carrieres].reverse();
    const groupes: Array<{
        titre: string;
        debut: (typeof chrono)[number];
        dernier: (typeof chrono)[number];
        dateIso: string;
    }> = [];

    chrono.forEach((mouvement) => {
        const titre = (mouvement.fonction_apres || mouvement.type_label || '').trim();
        const precedent = groupes[groupes.length - 1];
        if (precedent && mouvement.type !== 'depart' && texteComparable(precedent.titre) === texteComparable(titre)) {
            precedent.dernier = mouvement;
            return;
        }
        groupes.push({
            titre,
            debut: mouvement,
            dernier: mouvement,
            dateIso: mouvement.date_effet || '',
        });
    });

    const entree = profil.date_entree || profil.date_embauche || '';
    if (groupes[0] && entree) {
        groupes[0].dateIso = entree;
    }
    if (groupes.length > 1 && profil.date_derniere_affectation) {
        const precedent = groupes[groupes.length - 2]?.dateIso || '';
        if (!precedent || profil.date_derniere_affectation >= precedent) {
            groupes[groupes.length - 1].dateIso = profil.date_derniere_affectation;
        }
    }

    return [...groupes].reverse().map((groupe, index, liste) => {
        const actuel = index === 0 && groupe.dernier.type !== 'depart';
        const suivant = liste[index - 1]?.dateIso || null;
        const badge = actuel
            ? 'Poste actuel'
            : (groupe.debut.motif && !miseAJourProfil(groupe.debut) ? groupe.debut.motif : groupe.debut.type_label);
        return {
            id: String(groupe.dernier.id),
            date: libellePeriode(groupe.dateIso, actuel ? null : suivant, actuel),
            titre: groupe.titre,
            detail: [groupe.dernier.departement_apres, groupe.dernier.site_apres].filter(Boolean).join(' · '),
            badge,
            classe: classeBadgeParcours(actuel, groupe.dernier.type),
            point: index === liste.length - 1 && liste.length > 1,
        };
    });
});

const journalActivite = computed(() =>
    (props.profil.mouvements ?? [])
        .filter((mouvement) => miseAJourProfil(mouvement))
        .map((mouvement) => ({
            id: mouvement.id,
            date: formatDate(mouvement.date_effet),
            titre: mouvement.motif || 'Mise à jour du profil',
            detail: texteComparable(mouvement.fonction_avant) !== texteComparable(mouvement.fonction_apres)
                ? [mouvement.fonction_avant, mouvement.fonction_apres].filter(Boolean).join(' → ')
                : '',
        })),
);

const etapesParcours = computed(() => historiqueParcours.value.slice(0, 3));

const lieuAffectation = (departement: string | null | undefined, site: string | null | undefined) =>
    [departement, site].filter(Boolean).join(' · ');

const mobilites = computed(() =>
    (props.profil.mouvements ?? [])
        .filter((mouvement) =>
            mouvement.departement_avant !== mouvement.departement_apres
            || mouvement.site_avant !== mouvement.site_apres,
        )
        .slice(0, 5)
        .map((mouvement) => ({
            id: mouvement.id,
            date: formatDate(mouvement.date_effet),
            avant: lieuAffectation(mouvement.departement_avant, mouvement.site_avant) || '—',
            apres: lieuAffectation(mouvement.departement_apres, mouvement.site_apres) || '—',
        })),
);

const affectationsConnues = computed(() => {
    if (mobilites.value.length > 0) {
        return [];
    }

    const lieu = [props.profil.ville, props.profil.pays].filter(Boolean).join(', ');
    const site = props.profil.site || '';
    const titre = lieu || site;
    if (!titre) {
        return [];
    }

    const lignes: Array<{ id: string; date: string; titre: string; detail: string; label: string; actuel: boolean }> = [];
    const entree = formatDate(props.profil.date_entree);
    const derniere = formatDate(props.profil.date_derniere_affectation);
    const arrivee = (props.profil.mouvements ?? []).find((mouvement) => mouvement.type === 'arrivee');
    const lieuEntree = lieuAffectation(arrivee?.departement_apres, arrivee?.site_apres) || site;

    if (entree !== '—' && entree !== derniere && lieuEntree) {
        lignes.push({
            id: 'entree',
            date: entree,
            titre: lieuEntree,
            detail: '',
            label: 'Entrée',
            actuel: false,
        });
    }

    lignes.unshift({
        id: 'actuelle',
        date: derniere !== '—' ? derniere : entree,
        titre,
        detail: [lieu ? site : '', props.profil.departement, libelleMode(props.profil.mode_travail)].filter(Boolean).join(' · '),
        label: 'Affectation actuelle',
        actuel: true,
    });

    return lignes;
});

const extensionDocument = (nom: string) => nom.split('.').pop()?.toLowerCase() ?? '';

const documentsEtendus = ref(false);

const estUnCv = (nom: string) => /\bcv\b|curriculum\s+vitae|\bc\.v\./i.test(nom);

const classeStatutDocument = (statut: string | null | undefined) => {
    if (statut === 'en_attente') {
        return 'bg-amber-50 text-amber-800';
    }
    if (statut === 'refuse') {
        return 'bg-red-50 text-red-800';
    }
    if (statut === 'valide') {
        return 'bg-emerald-50 text-emerald-800';
    }
    return 'bg-slate-100 text-slate-700';
};

const documents = computed(() => {
    const lignes: Array<{
        id: string;
        annexeId?: number;
        nom: string;
        date: string;
        url?: string;
        badge: string;
        statut?: string | null;
        statutLabel?: string | null;
        motifRefus?: string | null;
        source?: string | null;
        peutRetirer?: boolean;
        peutValider?: boolean;
    }> = [];
    if (props.profil.piece_identite_nom) {
        lignes.push({
            id: 'cni',
            nom: props.profil.piece_identite_nom,
            date: formatDate(props.profil.piece_identite_depose_le),
            url: `/profils/${props.profil.id}/documents/piece-identite`,
            badge: extensionDocument(props.profil.piece_identite_nom) === 'pdf' ? 'PDF' : 'IMG',
            statut: 'valide',
            statutLabel: 'Validé',
        });
    }
    if (props.profil.document_contrat_nom) {
        lignes.push({
            id: 'contrat',
            nom: props.profil.document_contrat_nom,
            date: formatDate(props.profil.document_contrat_depose_le),
            url: `/profils/${props.profil.id}/documents/contrat`,
            badge: extensionDocument(props.profil.document_contrat_nom) === 'pdf' ? 'PDF' : 'IMG',
            statut: 'valide',
            statutLabel: 'Validé',
        });
    }
    if (props.profil.cv_nom) {
        lignes.push({
            id: 'cv',
            nom: props.profil.cv_nom,
            date: formatDate(props.profil.cv_depose_le),
            url: `/profils/${props.profil.id}/documents/cv`,
            badge: extensionDocument(props.profil.cv_nom) === 'pdf' ? 'PDF' : 'IMG',
            statut: 'valide',
            statutLabel: 'Validé',
        });
    }
    (props.profil.documents_annexes ?? []).forEach((document) => {
        const enAttente = document.statut === 'en_attente';
        lignes.push({
            id: `annexe-${document.id}`,
            annexeId: document.id,
            nom: document.type_label
                ? `${document.type_label} — ${document.nom}`
                : document.libelle && document.libelle !== document.nom
                    ? `${document.libelle} — ${document.nom}`
                    : document.nom,
            date: formatDate(document.created_at),
            url: `/profils/${props.profil.id}/documents/annexes/${document.id}`,
            badge: extensionDocument(document.nom) === 'pdf' ? 'PDF' : 'IMG',
            statut: document.statut ?? 'valide',
            statutLabel: document.statut_label ?? 'Validé',
            motifRefus: document.motif_refus,
            source: document.source,
            peutRetirer: peutGerer.value || (peutDeclarerDocuments.value && enAttente && document.source === 'staff'),
            peutValider: enAttente && (
                document.source === 'rh'
                    ? peutValiderDocumentsDrh.value
                    : peutValiderDocumentsRh.value
            ),
        });
    });
    (props.profil.remunerations ?? []).forEach((ligne) => {
        if (ligne.piece_nom) {
            lignes.push({
                id: `remu-${ligne.id}`,
                nom: ligne.piece_nom,
                date: formatDate(ligne.date_effet),
                badge: extensionDocument(ligne.piece_nom) === 'pdf' ? 'PDF' : 'IMG',
                statut: 'valide',
                statutLabel: 'Validé',
            });
        }
    });
    return lignes;
});

const saisieDocumentAdministratif = ref(false);
const documentAdministratifForm = useForm({
    type: 'cni',
    libelle: '',
    fichier: null as File | null,
});

const ouvrirDeclarationDocument = () => {
    documentAdministratifForm.reset();
    documentAdministratifForm.type = 'cni';
    documentAdministratifForm.clearErrors();
    saisieDocumentAdministratif.value = true;
};

const enregistrerDocumentAdministratif = () => {
    documentAdministratifForm.post(`/profils/${props.profil.id}/documents-administratifs`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            saisieDocumentAdministratif.value = false;
            documentAdministratifForm.reset();
        },
    });
};

const validerDocumentAnnexe = (id: number) => {
    router.post(`/profils/${props.profil.id}/documents/annexes/${id}/valider`, {}, { preserveScroll: true });
};

const refuserDocumentAnnexe = async (id: number) => {
    const motif = await demander('Motif du refus (optionnel)') ?? '';
    router.post(`/profils/${props.profil.id}/documents/annexes/${id}/refuser`, { motif_refus: motif }, { preserveScroll: true });
};

const retirerDocumentAdministratif = async (id: number) => {
    if (!await confirmerDialogue('Retirer ce document ?')) {
        return;
    }
    router.delete(`/profils/${props.profil.id}/documents-administratifs/${id}`, { preserveScroll: true });
};

const documentsVisibles = computed(() => (documentsEtendus.value ? documents.value : documents.value.slice(0, 3)));

const cvDocument = computed(() => {
    const pointe = props.profil.cv_document_id
        ? documents.value.find((document) => document.annexeId === props.profil.cv_document_id && document.url)
        : null;
    if (pointe) {
        return pointe;
    }
    const fichier = documents.value.find((document) => document.id === 'cv' && document.url);
    if (fichier) {
        return fichier;
    }
    return documents.value.find((document) => document.url && estUnCv(document.nom)) ?? null;
});

const definirCommeCv = (id: number) => {
    router.post(`/profils/${props.profil.id}/documents/annexes/${id}/cv`, {}, { preserveScroll: true });
};

const tableauMobilites = computed(() => {
    if (mobilites.value.length > 0) {
        return mobilites.value;
    }
    const ordre = [...affectationsConnues.value].reverse();
    return ordre.map((ligne, index) => ({
        id: ligne.id,
        date: ligne.date,
        avant: index === 0 ? '—' : [ordre[index - 1]?.titre, ordre[index - 1]?.detail].filter(Boolean).join(' · ') || '—',
        apres: [ligne.titre, ligne.detail].filter(Boolean).join(' · ') || '—',
    }));
});

const nomPersonne = (personne?: { prenom: string; nom: string; matricule: string } | null) =>
    personne ? `${personne.prenom} ${personne.nom} (${personne.matricule})` : null;

const libelleStatutPro = (valeur: string | null | undefined) => {
    if (valeur === 'actif') {
        return 'Actif';
    }
    if (valeur === 'suspendu') {
        return 'Suspendu';
    }
    if (valeur === 'sorti') {
        return 'Sorti';
    }
    return null;
};

const libelleEssai = (valeur: string | null | undefined) => {
    if (valeur === 'en_cours') {
        return 'En cours';
    }
    if (valeur === 'valide') {
        return 'Validée';
    }
    if (valeur === 'non_valide') {
        return 'Non validée';
    }
    return valeur || null;
};

const parcoursGroupes = computed(() => {
    const profil = props.profil;
    const ligne = (label: string, valeur: string | number | null | undefined) => {
        if (valeur === null || valeur === undefined || valeur === '' || valeur === '—') {
            return null;
        }
        return { label, valeur: String(valeur) };
    };
    const date = (valeur: string | null | undefined) => (valeur ? formatDate(valeur) : null);

    const groupes = [
        {
            titre: 'Poste',
            icone: Briefcase,
            lignes: [
                ligne('Fonction', profil.fonction),
                ligne('Code du poste', profil.code_poste),
                ligne('Famille de métier', profil.famille_metier),
                ligne('Catégorie', profil.categorie),
                ligne('Niveau', profil.niveau),
                ligne('Grade', profil.grade),
                ligne('Code SIRH', profil.h),
                ligne('Front / Back', profil.type_office),
            ].filter((item) => item !== null),
        },
        {
            titre: 'Rattachement',
            icone: Network,
            lignes: [
                ligne('Direction', profil.direction),
                ligne('Département', profil.departement),
                ligne('Service / Agence', profil.site),
                ligne('Entité', profil.entite),
                ligne('Filiale', profil.filiale?.nom),
                ligne('Équipe', profil.equipe),
            ].filter((item) => item !== null),
        },
        {
            titre: 'Hiérarchie',
            icone: Users,
            lignes: [
                ligne('N+1', nomPersonne(profil.n_plus_1)),
                ligne('N+2', nomPersonne(profil.n_plus_2)),
                ligne('Responsable fonctionnel', nomPersonne(profil.responsable_fonctionnel)),
                ligne('Niveau hiérarchique', profil.niveau_hierarchique),
                ligne('Collaborateurs supervisés', profil.nombre_supervises),
            ].filter((item) => item !== null),
        },
        {
            titre: 'Contrat',
            icone: FileText,
            lignes: [
                ligne('Type de contrat', profil.type_contrat),
                ligne('Statut', libelleStatutPro(profil.statut_professionnel) || statutVisuel.value.label),
                ligne('Pointage', profil.pointage_statut_label),
                ligne('Début du contrat', date(profil.date_debut_contrat)),
                ligne('Fin du contrat', date(profil.date_fin_contrat)),
                ligne('Date d’embauche', date(profil.date_embauche)),
                ligne('Entrée', date(profil.date_entree)),
                ligne('Durée', profil.duree_contrat),
                ligne('Début d’essai', date(profil.date_debut_essai)),
                ligne('Fin d’essai', date(profil.date_fin_essai)),
                ligne('Validation de l’essai', libelleEssai(profil.validation_essai)),
                ligne('Ancienneté', profil.anciennete),
                ligne('Dossier à jour', profil.dossier_a_jour === true ? 'Oui' : profil.dossier_a_jour === false ? 'Non' : null),
                ligne('Date de départ', date(profil.date_sortie)),
                ligne('Motif de départ', profil.motif_depart),
            ].filter((item) => item !== null),
        },
        {
            titre: 'Affectation',
            icone: MapPin,
            lignes: [
                ligne('Ville', profil.ville),
                ligne('Pays', profil.pays),
                ligne('Mode de travail', libelleMode(profil.mode_travail)),
                ligne('Dernière affectation', date(profil.date_derniere_affectation)),
            ].filter((item) => item !== null),
        },
    ];

    return groupes.filter((groupe) => groupe.lignes.length > 0);
});

const salaireActuel = computed(() => {
    const lignes = [...(props.profil.remunerations ?? [])].reverse();
    return lignes.find((ligne) => montantNombre(ligne.nouveau_brut) > 0) ?? null;
});

const barresSalaire = computed(() => {
    const lignes = (props.profil.remunerations ?? []).filter((ligne) => montantNombre(ligne.nouveau_brut) > 0);
    const maximum = Math.max(...lignes.map((ligne) => montantNombre(ligne.nouveau_brut)), 1);
    return lignes.slice(-5).map((ligne) => ({
        id: ligne.id,
        annee: String(ligne.date_effet ?? '').slice(0, 4) || '—',
        hauteur: Math.max(12, Math.round((montantNombre(ligne.nouveau_brut) / maximum) * 100)),
        montant: montant(ligne.nouveau_brut),
    }));
});

const evaluationRecente = computed(() => {
    const lignes = props.profil.evaluations ?? [];
    return [...lignes].sort((a, b) => (b.annee ?? 0) - (a.annee ?? 0))[0] ?? null;
});

const confirmerDepart = ref(false);
const envoiPhoto = ref(false);
const photoInput = ref<HTMLInputElement | null>(null);
const saisieFormation = ref(false);
const formationForm = useForm({
    type: 'formation' as 'formation' | 'certificat',
    intitule: '',
    organisme: '',
    annee: '' as string | number,
    piece: null as File | null,
});

const ouvrirSaisieFormation = () => {
    onglet.value = 'formation';
    saisieFormation.value = true;
};

const choisirPieceFormation = (event: Event) => {
    formationForm.piece = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const annulerSaisieFormation = () => {
    formationForm.reset();
    formationForm.clearErrors();
    formationForm.type = 'formation';
    saisieFormation.value = false;
};

const enregistrerFormation = () => {
    formationForm.post(`/profils/${props.profil.id}/formations`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            formationForm.reset();
            formationForm.type = 'formation';
            saisieFormation.value = false;
        },
    });
};

const retirerFormation = (id: number) => {
    router.delete(`/profils/${props.profil.id}/formations/${id}`, {
        preserveScroll: true,
    });
};

const saisieRemuneration = ref(false);
const remunerationForm = useForm({
    date_effet: '',
    date_decision: '',
    nouveau_brut: '' as string | number,
    nouveau_net: '' as string | number,
    motif: 'embauche',
    commentaire: '',
    piece: null as File | null,
});

const ouvrirSaisieRemuneration = () => {
    onglet.value = 'remuneration';
    saisieRemuneration.value = true;
    if (!remunerationForm.date_effet && remunerationForm.nouveau_brut === '' && remunerationForm.nouveau_net === '') {
        remunerationForm.motif = (props.profil.remunerations?.length ?? 0) > 0 ? 'augmentation' : 'embauche';
    }
};

const choisirPieceRemuneration = (event: Event) => {
    remunerationForm.piece = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const annulerSaisieRemuneration = () => {
    remunerationForm.reset();
    remunerationForm.clearErrors();
    saisieRemuneration.value = false;
};

const enregistrerRemuneration = () => {
    remunerationForm.post(`/profils/${props.profil.id}/remunerations`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            remunerationForm.reset();
            saisieRemuneration.value = false;
        },
    });
};

const importerPhoto = (event: Event) => {
    const fichier = (event.target as HTMLInputElement).files?.[0];
    if (!fichier) {
        return;
    }
    const donnees = new FormData();
    donnees.append('photo_identite', fichier);
    envoiPhoto.value = true;
    router.post(`/profils/${props.profil.id}/documents`, donnees, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            envoiPhoto.value = false;
            if (photoInput.value) {
                photoInput.value.value = '';
            }
        },
    });
};

const lienVoirTout = 'inline-flex h-8 shrink-0 items-center gap-0.5 whitespace-nowrap rounded-md text-[13px] font-semibold text-[#9F1239] transition-colors hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#9F1239] focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50';
const carte = 'fiche-carte flex h-full min-w-0 flex-col rounded-[1.35rem] border border-[#ECE7E4] bg-white/95 p-5 shadow-[0_1px_2px_rgba(28,25,23,0.04),0_14px_32px_rgba(28,25,23,0.05)] backdrop-blur-sm transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-[0_8px_28px_rgba(28,25,23,0.08)]';
const carteRangee = `${carte} overflow-hidden`;
const enteteCarte = 'mb-4 flex min-h-8 items-center justify-between gap-3';
const iconeCarte = 'grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#FFF1F2] text-[#9F1239] ring-1 ring-[#FECDD3]/70';
const texteSecondaire = 'text-[13px] leading-5 text-[#78716C]';
const boutonFocus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#9F1239] focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50';
const boutonPrimaire = 'inline-flex h-10 items-center gap-2 rounded-full bg-[#9F1239] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#881337]';
const boutonSecondaire = 'inline-flex h-10 items-center gap-2 rounded-full border border-[#E7E5E4] bg-white px-4 text-sm font-semibold text-[#1C1917] shadow-sm transition hover:bg-[#FAFAF9]';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profils',
        href: '/profils',
    },
    {
        title: `${props.profil.prenom} ${props.profil.nom}`,
        href: '#',
    },
];
</script>

<template>
    <Head :title="`${profil.prenom} ${profil.nom}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="fiche-page flex flex-col gap-5 px-4 pb-8 pt-5 sm:px-6">
            <section class="fiche-hero overflow-hidden rounded-[1.5rem] border border-[#ECE7E4] bg-white shadow-[0_1px_2px_rgba(28,25,23,0.04),0_18px_40px_rgba(28,25,23,0.06)]">
                <div class="relative h-28 overflow-hidden sm:h-36">
                    <div class="absolute inset-0 bg-gradient-to-br from-[#4C0519] via-[#9F1239] to-[#BE123C]" />
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_18%_-10%,rgba(253,164,175,0.35),transparent_42%)]" />
                    <div class="absolute inset-0 opacity-20 mix-blend-soft-light" style="background-image:url(&quot;data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E&quot;)" />
                    <svg class="absolute -right-8 -top-12 h-64 w-64 text-white/10" viewBox="0 0 200 200" fill="none" aria-hidden="true">
                        <circle cx="100" cy="100" r="96" stroke="currentColor" stroke-width="2" />
                        <circle cx="100" cy="100" r="70" stroke="currentColor" stroke-width="12" />
                        <path d="M100 30a70 70 0 0 1 0 140z" fill="currentColor" />
                    </svg>
                    <span
                        v-if="profil.dossier_a_jour === true"
                        class="absolute right-4 top-4 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-emerald-700 shadow-sm backdrop-blur"
                    >Profil à jour <Check class="h-3.5 w-3.5" /></span>
                    <span
                        v-else-if="profil.dossier_a_jour === false"
                        class="absolute right-4 top-4 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-amber-800 shadow-sm backdrop-blur"
                    >Profil à compléter</span>
                </div>

                <div class="px-5 pb-6 sm:px-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                            <div class="relative -mt-14 w-fit shrink-0">
                                <img
                                    v-if="profil.photo_identite"
                                    :src="`/profils/${profil.id}/documents/photo`"
                                    :alt="`Photo de ${profil.prenom} ${profil.nom}`"
                                    class="h-32 w-32 rounded-[1.35rem] bg-slate-100 object-cover shadow-[0_12px_28px_rgba(28,25,23,0.18)] ring-4 ring-white"
                                />
                                <div
                                    v-else
                                    class="flex h-32 w-32 items-center justify-center rounded-[1.35rem] bg-gradient-to-br from-[#FECDD3] to-[#FDA4AF] text-4xl font-semibold tracking-tight text-[#9F1239] shadow-[0_12px_28px_rgba(28,25,23,0.18)] ring-4 ring-white"
                                    :aria-label="`Initiales de ${profil.prenom} ${profil.nom}`"
                                >
                                    {{ initiales }}
                                </div>
                                <button
                                    v-if="peutGerer"
                                    type="button"
                                    class="absolute -bottom-1 -right-1 inline-flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-[#9F1239] text-white shadow-md hover:bg-[#881337]"
                                    :class="boutonFocus"
                                    :disabled="envoiPhoto"
                                    :aria-label="profil.photo_identite ? 'Remplacer la photo' : 'Importer une photo'"
                                    @click="photoInput?.click()"
                                >
                                    <Camera class="h-4 w-4" />
                                </button>
                                <input ref="photoInput" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" class="sr-only" :disabled="envoiPhoto" @change="importerPhoto" />
                            </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-3 sm:pt-3 xl:flex-row xl:items-start xl:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="fiche-title text-2xl tracking-tight text-[#1C1917] sm:text-[1.75rem]">{{ profil.prenom }} {{ profil.nom }}</h1>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statutVisuel.classe">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current" />
                                        {{ statutVisuel.label }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-[#78716C]">{{ profil.fonction || 'Fonction non renseignée' }}</p>
                            </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                v-if="cvDocument?.url"
                                :href="cvDocument.url"
                                target="_blank"
                                :class="[boutonPrimaire, boutonFocus]"
                            >
                                <FileText class="h-4 w-4" />
                                Voir CV
                            </a>
                            <span v-else title="Aucun CV disponible">
                                <button type="button" disabled :class="[boutonPrimaire, 'cursor-not-allowed opacity-45']">
                                    <FileText class="h-4 w-4" />
                                    Voir CV
                                </button>
                            </span>
                            <a
                                v-if="contactHref"
                                :href="contactHref"
                                :class="[boutonSecondaire, boutonFocus]"
                            >
                                <Mail class="h-4 w-4" />
                                Contacter
                            </a>
                            <button v-else type="button" disabled :class="[boutonSecondaire, 'cursor-not-allowed opacity-45']">
                                <Mail class="h-4 w-4" />
                                Contacter
                            </button>
                            <Link
                                v-if="peutGerer"
                                :href="`/profils/${profil.id}/edit`"
                                :class="[boutonSecondaire, boutonFocus]"
                            >Modifier</Link>
                            <DropdownMenu v-if="peutGererMouvements && profil.statut === 'actif'">
                                <DropdownMenuTrigger
                                    :class="[boutonSecondaire, boutonFocus]"
                                >
                                    Actions
                                    <ChevronDown class="h-4 w-4" />
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="min-w-52">
                                    <DropdownMenuItem as-child>
                                        <Link :href="`/profils/mouvements/changement-poste?profil_id=${profil.id}`">Changement de poste</Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem class="text-red-700 focus:text-red-800" @select="confirmerDepart = true">Déclarer un départ</DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                        </div>
                    </div>

                    <dl class="mt-6 flex flex-wrap gap-2 border-t border-[#F5F2F0] pt-5">
                        <div v-for="fait in faitsIdentite" :key="fait.label" class="fiche-chip flex min-w-[9.5rem] max-w-full items-center gap-2.5 rounded-2xl border border-[#F0EBE8] bg-[#FAFAF9] py-2 pl-2 pr-4">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-white text-[#9F1239] shadow-sm ring-1 ring-[#FECDD3]/50">
                                <component :is="fait.icone" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#A8A29E]">{{ fait.label }}</dt>
                                <dd class="truncate text-sm font-semibold text-[#1C1917]" :title="fait.valeur">{{ fait.valeur }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </section>

            <nav class="fiche-tabs flex gap-2 overflow-x-auto pb-1" aria-label="Rubriques du dossier">
                <button
                    v-for="etape in onglets"
                    :key="etape.key"
                    type="button"
                    class="inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium transition-all"
                    :class="[boutonFocus, onglet === etape.key
                        ? 'border-[#9F1239] bg-[#9F1239] font-semibold text-white shadow-[0_8px_20px_rgba(159,18,57,0.25)]'
                        : 'border-[#E7E5E4] bg-white/90 text-[#1C1917] hover:border-[#FECDD3] hover:bg-[#FFF7F8]']"
                    @click="onglet = etape.key"
                >
                    <component :is="icones[etape.key] ?? Home" class="h-4 w-4" />
                    {{ etape.label }}
                </button>
            </nav>

            <div v-show="onglet === 'vue_ensemble'" class="flex flex-col gap-5">
                <section :class="carte">
                    <div class="flex flex-col gap-5 lg:flex-row">
                        <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2">
                            <article v-for="info in infosCles" :key="info.label" class="flex items-center gap-3 rounded-2xl border border-[#F0EBE8] bg-[#FAFAF9] p-3.5">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl" :class="info.ton">
                                    <component :is="info.icone" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#A8A29E]">{{ info.label }}</p>
                                    <p v-if="info.valeur && info.valeur !== '—'" class="mt-0.5 text-sm font-bold leading-5 break-words text-[#1C1917]">{{ info.valeur }}</p>
                                    <p v-else class="mt-0.5 text-sm italic text-[#A8A29E]">Non renseigné</p>
                                </div>
                            </article>
                        </div>
                        <div class="rounded-2xl border border-[#FECDD3]/60 bg-gradient-to-br from-[#FFF1F2] to-white p-5 lg:w-[34%]">
                            <h2 class="flex items-center gap-2 text-sm font-bold text-[#1C1917]">
                                <ScrollText class="h-4 w-4 text-[#9F1239]" />
                                Résumé du parcours
                            </h2>
                            <p class="mt-3 text-sm leading-7 text-[#57534E]">{{ resumeParcours }}</p>
                        </div>
                    </div>
                </section>

                <div class="columns-1 gap-5 md:columns-2 xl:columns-3 [&>section]:mb-5 [&>section]:break-inside-avoid">
                    <section :class="carteRangee">
                        <div :class="enteteCarte">
                            <h2 class="flex items-center gap-2 text-base font-bold text-[var(--fiche-ink)]">
                                <span :class="iconeCarte"><Briefcase class="h-4 w-4" /></span>
                                Parcours professionnel
                            </h2>
                            <button type="button" :class="lienVoirTout" @click="onglet = 'parcours'">Voir tout <ChevronRight class="h-4 w-4" /></button>
                        </div>
                        <p v-if="etapesParcours.length === 0" class="flex flex-1 items-center justify-center text-sm text-[#475569]">Aucun mouvement enregistré.</p>
                        <ol v-else class="flex flex-1 flex-col">
                            <li v-for="(etape, index) in etapesParcours" :key="etape.id" class="relative flex min-h-0 flex-1 gap-3">
                                <div class="relative flex w-8 shrink-0 justify-center">
                                    <span v-if="index < etapesParcours.length - 1" class="absolute top-8 bottom-0 w-px bg-[#FECDD3]" />
                                    <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full border border-[#FECDD3] bg-[#FFF1F2] text-[#9F1239]">
                                        <Briefcase class="h-3.5 w-3.5" />
                                    </span>
                                </div>
                                <div class="min-w-0 flex-1 pb-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p :class="texteSecondaire">{{ etape.date }}</p>
                                            <p class="text-sm font-bold leading-5 text-[var(--fiche-ink)]">{{ etape.titre }}</p>
                                            <p v-if="etape.detail" :class="texteSecondaire">({{ etape.detail }})</p>
                                        </div>
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[13px] font-semibold" :class="etape.classe">{{ etape.badge }}</span>
                                    </div>
                                </div>
                            </li>
                        </ol>
                    </section>

                    <section v-if="voitEvaluation" :class="carteRangee">
                        <div :class="enteteCarte">
                            <h2 class="flex items-center gap-2 text-base font-bold text-[var(--fiche-ink)]">
                                <span :class="iconeCarte"><Star class="h-4 w-4" /></span>
                                Évaluations
                            </h2>
                            <button type="button" :class="lienVoirTout" @click="onglet = 'evaluation'">Voir tout <ChevronRight class="h-4 w-4" /></button>
                        </div>
                        <div v-if="!evaluationRecente" class="flex flex-1 flex-col items-center justify-center gap-2.5 py-3 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                <Star class="h-5 w-5" />
                            </span>
                            <p class="text-sm font-semibold text-[var(--fiche-ink)]">Aucune évaluation enregistrée.</p>
                            <p class="max-w-xs text-[13px] leading-5 text-[#475569]">Les campagnes d’évaluation de ce collaborateur apparaîtront ici, avec le score et l’appréciation du manager.</p>
                            <button type="button" class="inline-flex h-9 items-center rounded-lg bg-[var(--fiche-accent)] px-3 text-sm font-semibold text-white hover:bg-blue-700" :class="boutonFocus" @click="onglet = 'evaluation'">Ajouter une évaluation</button>
                        </div>
                        <div v-else class="space-y-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p v-if="evaluationRecente.note_finale" class="text-3xl font-bold leading-none text-[var(--fiche-ink)]">{{ evaluationRecente.note_finale }}</p>
                                    <p v-if="evaluationRecente.positionnement || evaluationRecente.position_9box_actuelle" class="mt-1 text-sm font-semibold text-[#475569]">{{ evaluationRecente.positionnement || evaluationRecente.position_9box_actuelle }}</p>
                                </div>
                                <p v-if="evaluationRecente.annee" class="text-right text-xs font-medium text-[var(--fiche-muted)]">Année : {{ evaluationRecente.annee }}</p>
                            </div>
                            <p v-if="evaluationRecente.commentaire" class="rounded-xl bg-blue-50 p-3 text-sm italic leading-6 text-slate-700">{{ evaluationRecente.commentaire }}</p>
                            <p v-if="evaluationRecente.forces" class="text-sm text-slate-700"><span class="text-[var(--fiche-muted)]">Forces. </span>{{ evaluationRecente.forces }}</p>
                        </div>
                    </section>

                    <section v-if="voitRemuneration" :class="carteRangee">
                        <div :class="enteteCarte">
                            <h2 class="flex items-center gap-2 text-base font-bold leading-5 text-[var(--fiche-ink)]">
                                <span :class="iconeCarte"><Wallet class="h-4 w-4" /></span>
                                Rémunérations et avantages
                            </h2>
                            <button type="button" :class="lienVoirTout" @click="onglet = 'remuneration'">Voir tout <ChevronRight class="h-4 w-4" /></button>
                        </div>
                        <div v-if="!salaireActuel" class="flex flex-1 flex-col items-center justify-center gap-2.5 py-3 text-center">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-50 text-amber-500"><Coins class="h-5 w-5" /></span>
                            <p class="text-sm text-[var(--fiche-muted)]">Aucune rémunération enregistrée.</p>
                            <button v-if="peutGerer" type="button" class="inline-flex h-9 items-center rounded-lg bg-[var(--fiche-accent)] px-3 text-sm font-semibold text-white hover:bg-blue-700" :class="boutonFocus" @click="ouvrirSaisieRemuneration">Ajouter une rémunération</button>
                        </div>
                        <template v-else>
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-500">
                                    <Coins class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p :class="texteSecondaire">Salaire de base (brut mensuel)</p>
                                    <p class="mt-0.5 whitespace-nowrap text-2xl font-bold tracking-tight text-[var(--fiche-ink)]">{{ montant(salaireActuel.nouveau_brut) }} <span class="text-sm font-semibold text-[var(--fiche-muted)]">FCFA</span></p>
                                </div>
                            </div>
                            <dl class="mt-4 space-y-2 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <dt :class="texteSecondaire">Bonus et avantages</dt>
                                    <dd class="font-semibold text-[var(--fiche-ink)]">Non renseignés</dd>
                                </div>
                                <div v-if="montantNombre(salaireActuel.nouveau_net) > 0" class="flex items-center justify-between gap-3">
                                    <dt :class="texteSecondaire">Salaire net</dt>
                                    <dd class="font-semibold text-[var(--fiche-ink)]">{{ montant(salaireActuel.nouveau_net) }} FCFA</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt :class="texteSecondaire">Dernière revalorisation</dt>
                                    <dd class="font-semibold text-[var(--fiche-ink)]">{{ formatDate(salaireActuel.date_effet) }}</dd>
                                </div>
                            </dl>
                            <div v-if="barresSalaire.length > 0" class="mt-4 h-40 overflow-hidden">
                                <p class="text-[13px] font-semibold text-[var(--fiche-ink)]">Évolution du salaire (FCFA)</p>
                                <div class="mt-2 flex h-[calc(100%-1.75rem)] items-end gap-3">
                                    <div v-for="barre in barresSalaire" :key="barre.id" class="flex h-full min-w-0 flex-1 flex-col items-center justify-end">
                                        <span class="mb-1 text-center text-[13px] text-[#475569]">{{ barre.montant }}</span>
                                        <div class="flex w-full flex-1 items-end justify-center">
                                            <div class="w-full max-w-8 rounded-t bg-[var(--fiche-accent)]" :style="{ height: `${Math.max(barre.hauteur, 18)}%` }" />
                                        </div>
                                        <span class="mt-1 text-[13px] text-[#475569]">{{ barre.annee }}</span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </section>
                    <section :class="carteRangee">
                        <div :class="enteteCarte">
                            <h2 class="flex items-center gap-2 text-base font-bold text-[var(--fiche-ink)]">
                                <span :class="iconeCarte"><GraduationCap class="h-4 w-4" /></span>
                                Formation
                            </h2>
                            <button type="button" :class="lienVoirTout" @click="onglet = 'formation'">Voir tout <ChevronRight class="h-4 w-4" /></button>
                        </div>
                        <ul v-if="profil.diplome || (profil.formations && profil.formations.length > 0)" class="space-y-3">
                            <li v-if="profil.diplome" class="flex items-center justify-between gap-3">
                                <span class="flex min-w-0 items-center gap-2 text-sm font-semibold text-[var(--fiche-ink)]">
                                    <GraduationCap class="h-4 w-4 shrink-0 text-[var(--fiche-accent)]" />
                                    <span class="truncate">{{ profil.diplome }}</span>
                                </span>
                            </li>
                            <li v-for="ligne in (profil.formations ?? []).slice(0, 3)" :key="ligne.id" class="flex min-w-0 items-center gap-2 text-sm text-[var(--fiche-ink)]">
                                <Award class="h-4 w-4 shrink-0 text-[var(--fiche-accent)]" />
                                <span class="truncate">{{ ligne.type_label }} · {{ ligne.intitule }}</span>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-[var(--fiche-muted)]">Aucune formation enregistrée.</p>
                    </section>
                    <section :class="carteRangee">
                        <div :class="enteteCarte">
                            <h2 class="flex items-center gap-2 text-base font-bold text-[var(--fiche-ink)]">
                                <span :class="iconeCarte"><Building2 class="h-4 w-4" /></span>
                                Historique des mobilités
                            </h2>
                        </div>
                        <p v-if="tableauMobilites.length === 0" class="text-sm text-[var(--fiche-muted)]">Aucune mobilité enregistrée.</p>
                        <div v-else class="overflow-x-auto"><table class="w-full min-w-[640px] text-left text-sm">
                            <thead>
                                <tr class="text-[12px] font-semibold uppercase tracking-[0.08em] text-[#A8A29E]">
                                    <th class="pb-2.5 font-semibold">Date</th>
                                    <th class="pb-2.5 font-semibold">Ancienne affectation</th>
                                    <th class="pb-2.5 font-semibold">Nouvelle affectation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="ligne in tableauMobilites" :key="ligne.id" class="border-t border-[#F0EBE8] text-[#44403C]">
                                    <td class="py-2.5 pr-2 text-[13px] text-[#78716C]">{{ ligne.date }}</td>
                                    <td class="py-2.5 pr-2">{{ ligne.avant }}</td>
                                    <td class="py-2.5 font-medium text-[#1C1917]">{{ ligne.apres }}</td>
                                </tr>
                            </tbody>
                        </table></div>
                    </section>
                    <section :class="carteRangee">
                        <div :class="enteteCarte">
                            <h2 class="flex items-center gap-2 text-base font-bold text-[var(--fiche-ink)]">
                                <span :class="iconeCarte"><Files class="h-4 w-4" /></span>
                                Documents associés
                            </h2>
                            <div class="flex items-center gap-2">
                                <button
                                    v-if="peutDeclarerDocuments && !saisieDocumentAdministratif"
                                    type="button"
                                    class="inline-flex h-8 items-center rounded-full bg-[#9F1239] px-3 text-[13px] font-semibold text-white hover:bg-[#881337]"
                                    @click="ouvrirDeclarationDocument"
                                >
                                    Déclarer un document
                                </button>
                                <button
                                    v-if="documents.length > 0"
                                    type="button"
                                    :class="lienVoirTout"
                                    :disabled="documents.length <= 3"
                                    @click="documents.length > 3 && (documentsEtendus = !documentsEtendus)"
                                >
                                    {{ documentsEtendus && documents.length > 3 ? 'Réduire' : 'Voir tout' }}
                                    <ChevronRight class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <form
                            v-if="saisieDocumentAdministratif"
                            class="mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4"
                            @submit.prevent="enregistrerDocumentAdministratif"
                        >
                            <p class="text-sm font-semibold text-slate-900">Déclarer un document administratif</p>
                            <p class="mt-0.5 text-[13px] text-slate-600">
                                {{
                                    peutValiderDocumentsDrh
                                        ? 'En tant que DRH, le document sera validé immédiatement.'
                                        : peutValiderDocumentsRh
                                            ? 'Le dépôt RH sera soumis à validation du DRH.'
                                            : peutGerer
                                                ? 'Document enregistré hors circuit de validation RH.'
                                                : 'Le document sera soumis à validation RH.'
                                }}
                            </p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <label class="block text-[13px] text-slate-700">
                                    Type
                                    <select v-model="documentAdministratifForm.type" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                                        <option v-for="(label, cle) in typesDocumentsAdministratifs" :key="cle" :value="cle">{{ label }}</option>
                                    </select>
                                </label>
                                <label class="block text-[13px] text-slate-700">
                                    Libellé (optionnel)
                                    <input v-model="documentAdministratifForm.libelle" type="text" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm" placeholder="Ex. CNI recto-verso" />
                                </label>
                                <label class="block text-[13px] text-slate-700 sm:col-span-2">
                                    Fichier (PDF, JPG, PNG — 5 Mo max)
                                    <input
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="mt-1 block w-full text-sm"
                                        @change="documentAdministratifForm.fichier = (($event.target as HTMLInputElement).files?.[0] ?? null)"
                                    />
                                    <span v-if="documentAdministratifForm.errors.fichier" class="mt-1 block text-xs text-red-600">{{ documentAdministratifForm.errors.fichier }}</span>
                                    <span v-if="documentAdministratifForm.errors.type" class="mt-1 block text-xs text-red-600">{{ documentAdministratifForm.errors.type }}</span>
                                </label>
                            </div>
                            <div class="mt-3 flex justify-end gap-2">
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-100" @click="saisieDocumentAdministratif = false">Annuler</button>
                                <button
                                    type="submit"
                                    class="rounded-lg bg-[var(--fiche-accent)] px-3 py-1.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                                    :disabled="documentAdministratifForm.processing"
                                >
                                    Envoyer
                                </button>
                            </div>
                        </form>
                        <p v-if="documents.length === 0" class="text-sm text-[var(--fiche-muted)]">Aucun document déposé.</p>
                        <ul v-else class="space-y-2">
                            <li v-for="document in documentsVisibles" :key="document.id" class="flex items-center gap-2 rounded-2xl border border-[#F0EBE8] bg-[#FAFAF9] px-2.5 py-1.5">
                                <component
                                    :is="document.url ? 'a' : 'div'"
                                    v-bind="document.url ? { href: document.url, target: '_blank' } : {}"
                                    class="flex min-w-0 flex-1 items-center gap-3 rounded-xl py-1.5 hover:bg-white"
                                    :class="document.url ? boutonFocus : ''"
                                    :title="document.motifRefus ? `${document.nom} — ${document.motifRefus}` : document.nom"
                                >
                                    <svg viewBox="0 0 28 32" class="h-8 w-7 shrink-0" aria-hidden="true">
                                        <path d="M6 1h11l7 7v22a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2z" :fill="document.badge === 'PDF' ? '#e11d48' : '#2563EB'" />
                                        <path d="M17 1v7h7" fill="#ffffff" fill-opacity="0.35" />
                                        <text x="14" y="23" text-anchor="middle" fill="#ffffff" font-size="7" font-weight="700">{{ document.badge }}</text>
                                    </svg>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm text-slate-800">{{ document.nom }}</span>
                                        <span v-if="document.motifRefus" class="block truncate text-[12px] text-red-600">{{ document.motifRefus }}</span>
                                    </span>
                                    <span
                                        v-if="document.statutLabel"
                                        class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                        :class="classeStatutDocument(document.statut)"
                                    >
                                        {{ document.statutLabel }}
                                    </span>
                                    <span v-if="document.date !== '—'" class="shrink-0 text-[13px] text-[#475569]">{{ document.date }}</span>
                                </component>
                                <button
                                    v-if="document.peutValider && document.annexeId"
                                    type="button"
                                    class="shrink-0 text-[13px] font-medium text-emerald-700 hover:underline"
                                    @click="validerDocumentAnnexe(document.annexeId)"
                                >
                                    Valider
                                </button>
                                <button
                                    v-if="document.peutValider && document.annexeId"
                                    type="button"
                                    class="shrink-0 text-[13px] font-medium text-red-700 hover:underline"
                                    @click="refuserDocumentAnnexe(document.annexeId)"
                                >
                                    Refuser
                                </button>
                                <button
                                    v-if="peutGerer && document.annexeId"
                                    type="button"
                                    class="shrink-0 text-[13px] font-medium text-[#1D4ED8] hover:underline"
                                    @click="definirCommeCv(document.annexeId)"
                                >
                                    {{ document.annexeId === profil.cv_document_id ? 'Retirer comme CV' : 'Définir comme CV' }}
                                </button>
                                <button
                                    v-if="document.peutRetirer && document.annexeId"
                                    type="button"
                                    class="shrink-0 text-[13px] font-medium text-slate-500 hover:underline"
                                    @click="retirerDocumentAdministratif(document.annexeId)"
                                >
                                    Retirer
                                </button>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>

            <div v-show="onglet === 'parcours'" class="flex flex-col gap-4">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-950">
                        <Briefcase class="h-4 w-4 text-[var(--fiche-accent)]" />
                        Situation professionnelle
                    </h2>
                    <div class="mt-5 grid gap-4 lg:grid-cols-2">
                        <article v-for="groupe in parcoursGroupes" :key="groupe.titre" class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                            <h3 class="flex items-center gap-2 text-[13px] font-semibold uppercase tracking-wide text-slate-600">
                                <component :is="groupe.icone" class="h-4 w-4 text-[var(--fiche-accent)]" />
                                {{ groupe.titre }}
                            </h3>
                            <dl class="mt-1 divide-y divide-slate-200/80">
                                <div v-for="ligne in groupe.lignes" :key="ligne.label" class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="shrink-0 text-[13px] text-slate-600">{{ ligne.label }}</dt>
                                    <dd class="min-w-0 text-right text-sm font-medium text-slate-900">{{ ligne.valeur }}</dd>
                                </div>
                            </dl>
                        </article>
                    </div>
                </section>

                <section v-if="historiqueParcours.length > 0" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-950">
                        <History class="h-4 w-4 text-[var(--fiche-accent)]" />
                        {{ (profil.parcours?.length ?? 0) > 0 ? 'Parcours' : 'Historique des mouvements' }}
                    </h2>
                    <ol class="mt-5 space-y-5">
                        <li v-for="(etape, index) in historiqueParcours" :key="etape.id" class="relative flex gap-3">
                            <div class="relative flex w-8 shrink-0 justify-center">
                                <span
                                    v-if="index < historiqueParcours.length - 1"
                                    class="absolute top-8 h-[calc(100%+1.25rem)] w-px bg-slate-200"
                                />
                                <span
                                    v-if="etape.point"
                                    class="relative z-10 mt-1.5 h-2.5 w-2.5 rounded-full bg-slate-300 ring-4 ring-white"
                                />
                                <span
                                    v-else
                                    class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-slate-500"
                                >
                                    <Briefcase class="h-3.5 w-3.5" />
                                </span>
                            </div>
                            <div class="min-w-0 flex-1 pb-1">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="text-[13px] text-[#475569]">{{ etape.date }}</p>
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[13px] font-semibold" :class="etape.classe">{{ etape.badge }}</span>
                                </div>
                                <p class="mt-0.5 text-sm font-semibold leading-5 text-slate-900">{{ etape.titre }}</p>
                                <p v-if="etape.detail" class="text-[13px] text-[#475569]">({{ etape.detail }})</p>
                            </div>
                        </li>
                    </ol>
                </section>

                <section v-if="journalActivite.length > 0" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-950">
                        <Activity class="h-4 w-4 text-[var(--fiche-accent)]" />
                        Journal d’activité
                    </h2>
                    <ul class="mt-4 divide-y divide-slate-100">
                        <li v-for="entree in journalActivite" :key="entree.id" class="flex items-start justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ entree.titre }}</p>
                                <p v-if="entree.detail" class="text-[13px] text-[#475569]">{{ entree.detail }}</p>
                            </div>
                            <span class="shrink-0 text-[13px] text-[#475569]">{{ entree.date }}</span>
                        </li>
                    </ul>
                </section>

                <section v-if="profil.subordonnes && profil.subordonnes.length > 0" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-950">
                        <Users class="h-4 w-4 text-[var(--fiche-accent)]" />
                        Collaborateurs supervisés
                    </h2>
                    <ul class="mt-4 divide-y divide-slate-100">
                        <li v-for="subordonne in profil.subordonnes" :key="subordonne.id">
                            <Link
                                :href="`/profils/${subordonne.id}`"
                                class="flex items-center justify-between gap-3 py-2.5 text-sm font-medium text-slate-900 hover:text-slate-600"
                            >
                                <span>{{ subordonne.prenom }} {{ subordonne.nom }}</span>
                                <span class="text-[13px] font-normal text-slate-600">{{ subordonne.matricule }}</span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </div>

            <div v-show="onglet === 'remuneration'" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-950">
                        <Wallet class="h-4 w-4 text-[var(--fiche-accent)]" />
                        Historique des rémunérations
                    </h2>
                    <button
                        v-if="peutGerer && !saisieRemuneration"
                        type="button"
                        class="inline-flex h-10 items-center rounded-lg bg-[var(--fiche-accent)] px-3 text-sm font-semibold text-white hover:bg-blue-700"
                        :class="boutonFocus"
                        @click="ouvrirSaisieRemuneration"
                    >
                        Ajouter une rémunération
                    </button>
                </div>
                <form v-if="saisieRemuneration" class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4" @submit.prevent="enregistrerRemuneration">
                    <p class="text-sm font-semibold text-slate-900">Nouvelle ligne</p>
                    <p class="mt-1 text-xs text-slate-500">L’historique déjà enregistré est conservé. L’ancien salaire est repris de la ligne précédente.</p>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label for="remuneration_date_effet" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Date d’effet</label>
                            <input id="remuneration_date_effet" v-model="remunerationForm.date_effet" type="date" required class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="remunerationForm.errors.date_effet" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.date_effet }}</p>
                        </div>
                        <div>
                            <label for="remuneration_date_decision" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Date de décision</label>
                            <input id="remuneration_date_decision" v-model="remunerationForm.date_decision" type="date" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="remunerationForm.errors.date_decision" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.date_decision }}</p>
                        </div>
                        <div>
                            <label for="remuneration_motif" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Motif</label>
                            <select id="remuneration_motif" v-model="remunerationForm.motif" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15">
                                <option value="embauche">Embauche</option>
                                <option value="augmentation">Augmentation annuelle</option>
                                <option value="promotion">Promotion</option>
                                <option value="revision">Révision salariale</option>
                            </select>
                            <p v-if="remunerationForm.errors.motif" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.motif }}</p>
                        </div>
                        <div>
                            <label for="remuneration_nouveau_brut" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Salaire brut</label>
                            <input id="remuneration_nouveau_brut" v-model="remunerationForm.nouveau_brut" type="number" min="0" step="1" required class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="remunerationForm.errors.nouveau_brut" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.nouveau_brut }}</p>
                        </div>
                        <div>
                            <label for="remuneration_nouveau_net" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Salaire net</label>
                            <input id="remuneration_nouveau_net" v-model="remunerationForm.nouveau_net" type="number" min="0" step="1" required class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="remunerationForm.errors.nouveau_net" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.nouveau_net }}</p>
                        </div>
                        <div class="sm:col-span-2 xl:col-span-3">
                            <label for="remuneration_commentaire" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Commentaire</label>
                            <input id="remuneration_commentaire" v-model="remunerationForm.commentaire" type="text" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="remunerationForm.errors.commentaire" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.commentaire }}</p>
                        </div>
                        <div class="sm:col-span-2 xl:col-span-3">
                            <label for="remuneration_piece" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Pièce justificative</label>
                            <input id="remuneration_piece" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-600" @change="choisirPieceRemuneration" />
                            <p v-if="remunerationForm.errors.piece" class="mt-1 text-xs text-red-700">{{ remunerationForm.errors.piece }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" class="inline-flex h-10 items-center rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-800 hover:bg-slate-50" :class="boutonFocus" @click="annulerSaisieRemuneration">Annuler</button>
                        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-[var(--fiche-accent)] px-4 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60" :class="boutonFocus" :disabled="remunerationForm.processing">Enregistrer</button>
                    </div>
                </form>
                <p v-if="!profil.remunerations || profil.remunerations.length === 0" class="mt-4 text-sm text-slate-500">
                    Aucune rémunération enregistrée.
                </p>
                <div v-else class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-b border-slate-100 text-[13px] text-slate-600">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Date d’effet</th>
                                <th class="py-2 pr-4 font-medium">Ancien brut</th>
                                <th class="py-2 pr-4 font-medium">Nouveau brut</th>
                                <th class="py-2 pr-4 font-medium">Ancien net</th>
                                <th class="py-2 pr-4 font-medium">Nouveau net</th>
                                <th class="py-2 pr-4 font-medium">Motif</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="ligne in profil.remunerations" :key="ligne.id">
                                <tr class="border-b border-slate-100 text-slate-800">
                                    <td class="py-3 pr-4">{{ formatDate(ligne.date_effet) }}</td>
                                    <td class="py-3 pr-4">{{ montant(ligne.ancien_brut) }}</td>
                                    <td class="py-3 pr-4">{{ montant(ligne.nouveau_brut) }}</td>
                                    <td class="py-3 pr-4">{{ montant(ligne.ancien_net) }}</td>
                                    <td class="py-3 pr-4">{{ montant(ligne.nouveau_net) }}</td>
                                    <td class="py-3 pr-4">
                                        {{ ligne.motif_label }}
                                        <p v-if="ligne.commentaire" class="text-[13px] text-slate-600">{{ ligne.commentaire }}</p>
                                        <p v-if="ligne.piece_nom" class="text-[13px] text-slate-600">{{ ligne.piece_nom }}</p>
                                    </td>
                                </tr>
                                <tr v-if="ligne.composantes?.length || ligne.emploi_occupe || ligne.departement" class="border-b border-slate-100">
                                    <td colspan="6" class="pb-3 text-[13px] leading-5 text-slate-600">
                                        <p v-if="ligne.emploi_occupe || ligne.departement || ligne.unite || ligne.qualification">
                                            {{ [ligne.emploi_occupe, ligne.qualification, ligne.departement, ligne.unite].filter(Boolean).join(' · ') }}
                                            <span v-if="ligne.date_integration"> · embauché le {{ formatDate(ligne.date_integration) }}</span>
                                        </p>
                                        <p v-if="ligne.composantes?.length" class="mt-1">
                                            <span v-for="composante in ligne.composantes" :key="composante.libelle" class="mr-3 inline-block">
                                                {{ composante.libelle }} {{ montant(composante.montant) }}
                                            </span>
                                        </p>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-show="onglet === 'evaluation'" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-950">
                    <Star class="h-4 w-4 text-[var(--fiche-accent)]" />
                    Évaluations
                </h2>
                <div v-if="!profil.evaluations || profil.evaluations.length === 0" class="mt-8 flex flex-col items-center gap-3 py-8 text-center">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                        <Star class="h-5 w-5" />
                    </span>
                    <p class="text-sm font-medium text-slate-800">Aucune évaluation enregistrée.</p>
                    <p class="max-w-md text-[13px] leading-5 text-slate-600">Les campagnes d’évaluation de ce collaborateur apparaîtront ici. La saisie reste hors du dossier de création.</p>
                </div>
                <ul v-else class="space-y-4">
                    <li
                        v-for="ligne in profil.evaluations"
                        :key="ligne.id"
                        class="rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm"
                    >
                        <p class="font-medium text-gray-900">{{ ligne.annee || 'Année non renseignée' }}</p>
                        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div v-if="ligne.statut_evaluation">
                                <dt class="text-[13px] text-slate-600">Statut évaluation</dt>
                                <dd>{{ ligne.statut_evaluation }}</dd>
                            </div>
                            <div v-if="ligne.note_finale">
                                <dt class="text-[13px] text-slate-600">Note finale</dt>
                                <dd>{{ ligne.note_finale }}</dd>
                            </div>
                            <div v-if="ligne.positionnement">
                                <dt class="text-[13px] text-slate-600">Positionnement</dt>
                                <dd>{{ ligne.positionnement }}</dd>
                            </div>
                            <div v-if="ligne.position_9box_precedente">
                                <dt class="text-[13px] text-slate-600">9 Box N-1</dt>
                                <dd>{{ ligne.position_9box_precedente }}</dd>
                            </div>
                            <div v-if="ligne.position_9box_actuelle">
                                <dt class="text-[13px] text-slate-600">9 Box actuelle</dt>
                                <dd>{{ ligne.position_9box_actuelle }}</dd>
                            </div>
                            <div v-if="ligne.risque_label">
                                <dt class="text-[13px] text-slate-600">Risque de départ</dt>
                                <dd>{{ ligne.risque_label }}</dd>
                            </div>
                            <div v-if="ligne.readiness">
                                <dt class="text-[13px] text-slate-600">Readiness</dt>
                                <dd>{{ ligne.readiness }}</dd>
                            </div>
                            <div v-if="ligne.prochain_poste">
                                <dt class="text-[13px] text-slate-600">Prochain poste</dt>
                                <dd>{{ ligne.prochain_poste }}</dd>
                            </div>
                            <div v-if="ligne.parcours_annee" class="sm:col-span-2">
                                <dt class="text-[13px] text-slate-600">Parcours année N</dt>
                                <dd>{{ ligne.parcours_annee }}</dd>
                            </div>
                            <div v-if="ligne.forces" class="sm:col-span-2">
                                <dt class="text-[13px] text-slate-600">Forces</dt>
                                <dd>{{ ligne.forces }}</dd>
                            </div>
                            <div v-if="ligne.gaps" class="sm:col-span-2">
                                <dt class="text-[13px] text-slate-600">Écarts</dt>
                                <dd>{{ ligne.gaps }}</dd>
                            </div>
                            <div v-if="ligne.adn_cofina">
                                <dt class="text-[13px] text-slate-600">ADN COFINA</dt>
                                <dd>{{ ligne.adn_cofina }}</dd>
                            </div>
                            <div v-if="ligne.engagement">
                                <dt class="text-[13px] text-slate-600">Engagement</dt>
                                <dd>{{ ligne.engagement }}</dd>
                            </div>
                            <div v-if="ligne.competences_techniques" class="sm:col-span-2">
                                <dt class="text-[13px] text-slate-600">Compétences techniques</dt>
                                <dd>{{ ligne.competences_techniques }}</dd>
                            </div>
                            <div v-if="ligne.commentaire" class="sm:col-span-2">
                                <dt class="text-[13px] text-slate-600">Commentaire</dt>
                                <dd>{{ ligne.commentaire }}</dd>
                            </div>
                        </dl>
                    </li>
                </ul>
            </div>

            <div v-show="onglet === 'formation'" class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-6 shadow-[var(--fiche-shadow)]">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-base font-bold text-[var(--fiche-ink)]">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-[#EFF6FF] text-[#2563EB]"><GraduationCap class="h-4 w-4" /></span>
                        Formation
                    </h2>
                    <button
                        v-if="peutGerer && !saisieFormation"
                        type="button"
                        class="inline-flex h-10 items-center rounded-lg bg-[var(--fiche-accent)] px-3 text-sm font-semibold text-white hover:bg-blue-700"
                        :class="boutonFocus"
                        @click="ouvrirSaisieFormation"
                    >
                        Ajouter
                    </button>
                </div>
                <form v-if="saisieFormation" class="mt-4 rounded-xl border border-[var(--fiche-border)] bg-slate-50 p-4" @submit.prevent="enregistrerFormation">
                    <p class="text-sm font-semibold text-[var(--fiche-ink)]">Nouvelle formation ou certificat</p>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="formation_type" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Type</label>
                            <select id="formation_type" v-model="formationForm.type" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15">
                                <option value="formation">Formation</option>
                                <option value="certificat">Certificat</option>
                            </select>
                            <p v-if="formationForm.errors.type" class="mt-1 text-xs text-red-700">{{ formationForm.errors.type }}</p>
                        </div>
                        <div>
                            <label for="formation_intitule" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Intitulé</label>
                            <input id="formation_intitule" v-model="formationForm.intitule" type="text" required class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="formationForm.errors.intitule" class="mt-1 text-xs text-red-700">{{ formationForm.errors.intitule }}</p>
                        </div>
                        <div>
                            <label for="formation_organisme" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Organisme</label>
                            <input id="formation_organisme" v-model="formationForm.organisme" type="text" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="formationForm.errors.organisme" class="mt-1 text-xs text-red-700">{{ formationForm.errors.organisme }}</p>
                        </div>
                        <div>
                            <label for="formation_annee" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Année</label>
                            <input id="formation_annee" v-model="formationForm.annee" type="number" min="1950" max="2100" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15" />
                            <p v-if="formationForm.errors.annee" class="mt-1 text-xs text-red-700">{{ formationForm.errors.annee }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="formation_piece" class="mb-1.5 block text-[13px] font-medium text-[#475569]">Pièce</label>
                            <input id="formation_piece" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-600" @change="choisirPieceFormation" />
                            <p v-if="formationForm.errors.piece" class="mt-1 text-xs text-red-700">{{ formationForm.errors.piece }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" class="inline-flex h-10 items-center rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-800 hover:bg-slate-50" :class="boutonFocus" @click="annulerSaisieFormation">Annuler</button>
                        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-[var(--fiche-accent)] px-4 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60" :class="boutonFocus" :disabled="formationForm.processing">Enregistrer</button>
                    </div>
                </form>
                <ul class="mt-4">
                    <li v-if="profil.diplome" class="flex items-center gap-2 border-t border-[var(--fiche-border)] py-3 text-sm font-semibold text-[var(--fiche-ink)]">
                        <GraduationCap class="h-4 w-4 text-[var(--fiche-accent)]" />
                        <span>Diplôme · {{ profil.diplome }}</span>
                    </li>
                    <li v-for="ligne in profil.formations ?? []" :key="ligne.id" class="flex items-start justify-between gap-3 border-t border-[var(--fiche-border)] py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[var(--fiche-ink)]">{{ ligne.type_label }} · {{ ligne.intitule }}</p>
                            <p v-if="ligne.organisme || ligne.annee" class="mt-0.5 text-[13px] text-[#475569]">
                                {{ [ligne.organisme, ligne.annee].filter(Boolean).join(' · ') }}
                            </p>
                            <a
                                v-if="ligne.piece_nom"
                                :href="`/profils/${profil.id}/formations/${ligne.id}/piece`"
                                target="_blank"
                                class="mt-1 inline-block text-[13px] font-medium text-[#1D4ED8] hover:underline"
                            >{{ ligne.piece_nom }}</a>
                        </div>
                        <button v-if="peutGerer" type="button" class="shrink-0 text-[13px] font-medium text-red-700 hover:underline" @click="retirerFormation(ligne.id)">Retirer</button>
                    </li>
                </ul>
                <p v-if="!profil.diplome && !(profil.formations && profil.formations.length)" class="mt-4 text-sm text-[var(--fiche-muted)]">Aucune formation enregistrée.</p>
            </div>
        </div>

        <Dialog v-model:open="confirmerDepart">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Déclarer un départ</DialogTitle>
                    <DialogDescription>
                        Confirmez l’ouverture de la déclaration de départ de {{ profil.prenom }} {{ profil.nom }}. Aucune sortie n’est enregistrée tant que le formulaire n’est pas validé.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <button
                        type="button"
                        class="inline-flex h-10 items-center rounded-lg border border-slate-300 bg-white px-3 text-sm font-medium text-slate-800 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cofina-red)] focus-visible:ring-offset-2"
                        @click="confirmerDepart = false"
                    >Annuler</button>
                    <Link
                        :href="`/profils/mouvements/depart?profil_id=${profil.id}`"
                        class="inline-flex h-10 items-center rounded-lg bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700 focus-visible:ring-offset-2"
                    >Confirmer</Link>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

<style scoped>
.fiche-page {
    background:
        radial-gradient(900px 280px at 12% -8%, rgb(159 18 57 / 0.07), transparent 55%),
        linear-gradient(180deg, #f7f4f2 0%, #f3efec 40%, #fafaf9 100%);
    animation: fiche-page-in 0.55s ease-out both;
}

.fiche-hero {
    animation: fiche-rise 0.65s ease-out both;
}

.fiche-title {
    font-family: 'Iowan Old Style', 'Palatino Linotype', Palatino, Georgia, serif;
    font-weight: 600;
    letter-spacing: -0.02em;
}

.fiche-tabs,
.fiche-carte {
    animation: fiche-rise 0.6s ease-out 0.08s both;
}

.fiche-chip {
    transition: transform 0.18s ease, border-color 0.18s ease, background 0.18s ease;
}

.fiche-chip:hover {
    transform: translateY(-1px);
    border-color: #fecdd3;
    background: #fff7f8;
}

@keyframes fiche-page-in {
    from {
        opacity: 0.75;
    }
    to {
        opacity: 1;
    }
}

@keyframes fiche-rise {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .fiche-page,
    .fiche-hero,
    .fiche-tabs,
    .fiche-carte,
    .fiche-chip {
        animation: none !important;
        transition: none !important;
    }
}
</style>

