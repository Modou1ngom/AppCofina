<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import InputError from '@/components/InputError.vue';
import ProfilSearchSelect from '@/components/ProfilSearchSelect.vue';
import CompteUtilisateurSelect from '@/components/CompteUtilisateurSelect.vue';
import ProfilSignatureSelector from '@/components/ProfilSignatureSelector.vue';
import { User, Mail, Phone, Building2, Briefcase, FileText, ArrowLeft, IdCard, PenLine } from 'lucide-vue-next';
import { useNiveauxOrganisation } from '@/composables/useNiveauxOrganisation';
import { computed, reactive, ref, watch } from 'vue';

interface Profil {
    id: number;
    nom: string;
    prenom: string;
    matricule: string;
}

interface Departement {
    id: number;
    nom: string;
    direction?: string | null;
    responsable_departement_id?: number | null;
    responsable?: {
        id: number;
        nom: string;
        prenom: string;
        matricule: string;
    } | null;
}

interface Agence {
    id: number;
    nom: string;
    filiale_id?: number | null;
    departement_id?: number | null;
}

interface Filiale {
    id: number;
    nom: string;
}

interface Props {
    profil: {
        id: number;
        matricule: string;
        prenom: string;
        nom: string;
        fonction?: string;
        departement?: string;
        email?: string;
        telephone?: string;
        site?: string;
        filiale_id?: number | null;
        type_contrat: string;
        statut: string;
        type_office?: string;
        n_plus_1_id?: number;
        n_plus_2_id?: number;
        date_entree?: string | null;
        date_sortie?: string | null;
        motif_depart?: string | null;
        created_at?: string | null;
        matricule_sirh?: string | null;
        entite?: string | null;
        nationalite?: string | null;
        genre?: string | null;
        date_naissance?: string | null;
        diplome?: string | null;
        age?: number | null;
        situation_matrimoniale?: string | null;
        nombre_enfants?: number | null;
        numero_cni?: string | null;
        categorie?: string | null;
        duree_contrat?: string | null;
        date_debut_contrat?: string | null;
        date_fin_contrat?: string | null;
        date_embauche?: string | null;
        dossier_a_jour?: boolean | null;
        anciennete?: string | null;
        grade?: string | null;
        h?: string | null;
        numero_carte_assurance?: string | null;
        signature?: string | null;
        lieu_naissance?: string | null;
        email_personnel?: string | null;
        telephone_professionnel?: string | null;
        adresse?: string | null;
        ayants_droit?: Array<{ nom?: string | null; lien?: string | null; date_naissance?: string | null }> | null;
        adhesion_assurance?: boolean | null;
        assureur?: string | null;
        taux_couverture?: string | null;
        beneficiaires_assurance?: Array<{ nom?: string | null; lien?: string | null }> | null;
        direction?: string | null;
        code_poste?: string | null;
        famille_metier?: string | null;
        niveau?: string | null;
        equipe?: string | null;
        responsable_fonctionnel_id?: number | null;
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
        piece_identite_nom?: string | null;
        document_contrat_nom?: string | null;
        photo_identite_nom?: string | null;
        cv_nom?: string | null;
        cv_document_id?: number | null;
        documents_annexes?: Array<{
            id: number;
            libelle: string;
            nom: string;
        }>;
        };
    profils: Profil[];
    departements: Departement[];
    agences: Agence[];
    directions?: string[];
    filiales?: Filiale[];
    fonctions?: string[];
    utilisateursDisponibles?: Array<{ id: number; name: string; email: string }>;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profils',
        href: '/profils',
    },
    {
        title: 'Modifier le profil',
        href: '#',
    },
];

const normaliserModeTravail = (valeur?: string | null): '' | 'presentiel' | 'hybride' | 'teletravail' => {
    const texte = (valeur || '')
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();

    if (texte.includes('hybrid')) {
        return 'hybride';
    }
    if (texte.includes('tele')) {
        return 'teletravail';
    }
    if (texte.includes('present')) {
        return 'presentiel';
    }

    return '';
};

const normaliserStatutProfessionnel = (valeur?: string | null): 'actif' | 'suspendu' | 'sorti' => {
    const texte = (valeur || '').toLowerCase();

    if (texte === 'suspendu' || texte === 'suspendue') {
        return 'suspendu';
    }
    if (texte === 'sorti' || texte === 'sortie' || texte === 'inactif') {
        return 'sorti';
    }

    return 'actif';
};

const form = useForm({
    nom: props.profil.nom,
    prenom: props.profil.prenom,
    matricule: props.profil.matricule,
    fonction: props.profil.fonction || '',
    departement: props.profil.departement || '',
    email: props.profil.email || '',
    telephone: props.profil.telephone || '',
    site: props.profil.site || '',
    filiale_id: props.profil.filiale_id || null,
    type_contrat: (props.profil.type_contrat || '') as '' | 'CDI' | 'CDD' | 'Stagiaire' | 'Autre',
    statut: props.profil.statut as 'actif' | 'inactif',
    type_office: (props.profil.type_office || '') as '' | 'Back Office' | 'Front Office',
    n_plus_1_id: props.profil.n_plus_1_id || null,
    date_entree: (props.profil.date_entree || props.profil.created_at)
        ? String(props.profil.date_entree || props.profil.created_at).slice(0, 10)
        : '',
    matricule_sirh: props.profil.matricule_sirh || '',
    entite: props.profil.entite || '',
    nationalite: props.profil.nationalite || '',
    genre: (props.profil.genre || '') as '' | 'Homme' | 'Femme',
    date_naissance: props.profil.date_naissance ? String(props.profil.date_naissance).slice(0, 10) : '',
    diplome: props.profil.diplome || '',
    age: props.profil.age ?? '',
    situation_matrimoniale: props.profil.situation_matrimoniale || '',
    nombre_enfants: props.profil.nombre_enfants ?? '',
    numero_cni: props.profil.numero_cni || '',
    categorie: props.profil.categorie || '',
    duree_contrat: props.profil.duree_contrat || '',
    date_debut_contrat: props.profil.date_debut_contrat ? String(props.profil.date_debut_contrat).slice(0, 10) : '',
    date_fin_contrat: props.profil.date_fin_contrat ? String(props.profil.date_fin_contrat).slice(0, 10) : '',
    date_embauche: props.profil.date_embauche ? String(props.profil.date_embauche).slice(0, 10) : '',
    dossier_a_jour: props.profil.dossier_a_jour === null || props.profil.dossier_a_jour === undefined
        ? ''
        : (props.profil.dossier_a_jour ? '1' : '0'),
    anciennete: props.profil.anciennete || '',
    date_sortie: props.profil.date_sortie ? String(props.profil.date_sortie).slice(0, 10) : '',
    motif_depart: props.profil.motif_depart || '',
    grade: props.profil.grade || '',
    h: props.profil.h || '',
    numero_carte_assurance: props.profil.numero_carte_assurance || '',
    lieu_naissance: props.profil.lieu_naissance || '',
    email_personnel: props.profil.email_personnel || '',
    telephone_professionnel: props.profil.telephone_professionnel || '',
    adresse: props.profil.adresse || '',
    ayants_droit: (props.profil.ayants_droit || []).map((ligne) => ({
        nom: ligne.nom || '',
        lien: ligne.lien || '',
        date_naissance: ligne.date_naissance ? String(ligne.date_naissance).slice(0, 10) : '',
    })),
    adhesion_assurance: props.profil.adhesion_assurance === null || props.profil.adhesion_assurance === undefined
        ? ''
        : (props.profil.adhesion_assurance ? '1' : '0'),
    assureur: props.profil.assureur || '',
    taux_couverture: props.profil.taux_couverture || '',
    beneficiaires_assurance: (props.profil.beneficiaires_assurance || []).map((ligne) => ({
        nom: ligne.nom || '',
        lien: ligne.lien || '',
    })),
    direction: props.profil.direction || '',
    code_poste: props.profil.code_poste || '',
    famille_metier: props.profil.famille_metier || '',
    niveau: props.profil.niveau || '',
    equipe: props.profil.equipe || '',
    responsable_fonctionnel_id: props.profil.responsable_fonctionnel_id || null,
    niveau_hierarchique: props.profil.niveau_hierarchique || '',
    nombre_supervises: props.profil.nombre_supervises ?? '',
    statut_professionnel: normaliserStatutProfessionnel(
        props.profil.statut_professionnel
            || (props.profil.statut === 'inactif' ? 'sorti' : 'actif'),
    ),
    date_debut_essai: props.profil.date_debut_essai ? String(props.profil.date_debut_essai).slice(0, 10) : '',
    date_fin_essai: props.profil.date_fin_essai ? String(props.profil.date_fin_essai).slice(0, 10) : '',
    validation_essai: (props.profil.validation_essai || '') as '' | 'en_cours' | 'valide' | 'non_valide',
    pays: props.profil.pays || '',
    ville: props.profil.ville || '',
    mode_travail: normaliserModeTravail(props.profil.mode_travail),
    date_derniere_affectation: props.profil.date_derniere_affectation ? String(props.profil.date_derniere_affectation).slice(0, 10) : '',
    signature: props.profil.signature ?? '',
    replace_signature: false,
    piece_identite: null as File | null,
    document_contrat: null as File | null,
});

// Filtrer les profils pour exclure le profil actuel
const availableProfils = computed(() => {
    return props.profils.filter(p => p.id !== props.profil.id);
});

const utilisateursDisponibles = computed(() => props.utilisateursDisponibles ?? []);
const compteUtilisateurId = ref<number | null>(
    utilisateursDisponibles.value.find(
        (utilisateur) => utilisateur.email.trim().toLowerCase() === (props.profil.email || '').trim().toLowerCase(),
    )?.id ?? null,
);

watch(compteUtilisateurId, (id) => {
    if (!id) {
        return;
    }

    const compte = utilisateursDisponibles.value.find((utilisateur) => utilisateur.id === id);
    if (compte) {
        form.email = compte.email;
    }
});

watch(
    () => form.email,
    (email) => {
        const normalise = String(email || '').trim().toLowerCase();
        const compte = utilisateursDisponibles.value.find(
            (utilisateur) => utilisateur.email.trim().toLowerCase() === normalise,
        );
        compteUtilisateurId.value = compte?.id ?? null;
    },
);

const { directions, departementsFiltres, agencesFiltrees } = useNiveauxOrganisation(
    form,
    computed(() => props.departements),
    computed(() => props.agences),
    computed(() => props.directions || []),
);

watch(() => form.filiale_id, (nouvelle, precedente) => {
    if (precedente === undefined || !form.site || !nouvelle) {
        return;
    }

    const agence = props.agences.find((item) => item.nom === form.site);
    if (agence && agence.filiale_id !== Number(nouvelle)) {
        form.site = '';
    }
});

// Formatage et validation du numéro de téléphone
const formatTelephone = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const raw = input.value;
    const digits = raw.replace(/\D/g, '');

    if (raw.includes('/') || digits.length > 9) {
        form.telephone = raw.slice(0, 64);

        return;
    }

    let value = digits;

    if (value.startsWith('221')) {
        value = '+221' + value.substring(3);
    } else if (value.startsWith('00221')) {
        value = '+221' + value.substring(5);
    }

    form.telephone = value;
};

const inputClass = 'h-11 rounded-lg border-slate-200 bg-white text-slate-900 shadow-none transition-colors placeholder:text-slate-400 focus-visible:border-red-700/40 focus-visible:ring-2 focus-visible:ring-red-700/10';
const selectClass = 'flex h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 shadow-none outline-none transition-colors focus:border-red-700/40 focus:ring-2 focus:ring-red-700/10';
const textareaClass = 'min-h-24 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-none outline-none transition-colors placeholder:text-slate-400 focus:border-red-700/40 focus:ring-2 focus:ring-red-700/10';
const lectureClass = 'flex h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-600';
const labelClass = 'mb-1.5 block text-[13px] font-medium text-slate-700';

const ageCalcule = computed(() => {
    if (!form.date_naissance) {
        return form.age === '' || form.age === null ? null : Number(form.age);
    }

    const birth = new Date(`${form.date_naissance}T00:00:00`);
    if (Number.isNaN(birth.getTime())) {
        return null;
    }

    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const month = today.getMonth() - birth.getMonth();
    if (month < 0 || (month === 0 && today.getDate() < birth.getDate())) {
        age -= 1;
    }

    return age >= 0 ? age : null;
});

const ancienneteCalculee = computed(() => {
    const raw = form.date_embauche || form.date_entree;
    if (!raw) {
        return form.anciennete || '';
    }

    const start = new Date(`${raw}T00:00:00`);
    if (Number.isNaN(start.getTime())) {
        return form.anciennete || '';
    }

    const now = new Date();
    let years = now.getFullYear() - start.getFullYear();
    let months = now.getMonth() - start.getMonth();
    if (now.getDate() < start.getDate()) {
        months -= 1;
    }
    if (months < 0) {
        years -= 1;
        months += 12;
    }
    if (years < 0) {
        return '';
    }

    const parts: string[] = [];
    if (years > 0) {
        parts.push(`${years} an${years > 1 ? 's' : ''}`);
    }
    if (months > 0) {
        parts.push(`${months} mois`);
    }

    return parts.length ? parts.join(' ') : 'Moins d’un mois';
});

watch(() => form.date_naissance, () => {
    if (form.date_naissance && ageCalcule.value !== null) {
        form.age = ageCalcule.value;
    }
});

watch(() => form.situation_matrimoniale, (situation) => {
    if (situation === 'Célibataire') {
        form.nombre_enfants = '';
        form.ayants_droit = [];
    }
});

watch(() => form.statut_professionnel, (statut) => {
    form.statut = statut === 'sorti' ? 'inactif' : 'actif';
});

const ajouterAyant = () => {
    form.ayants_droit.push({ nom: '', lien: '', date_naissance: '' });
};
const retirerAyant = (index: number) => {
    form.ayants_droit.splice(index, 1);
};
const ajouterBeneficiaire = () => {
    form.beneficiaires_assurance.push({ nom: '', lien: '' });
};
const retirerBeneficiaire = (index: number) => {
    form.beneficiaires_assurance.splice(index, 1);
};

const documentsActuels = reactive({
    piece_identite: props.profil.piece_identite_nom || '',
    document_contrat: props.profil.document_contrat_nom || '',
    cv: props.profil.cv_nom || '',
});
const erreurFichier = reactive({
    piece_identite: '',
    document_contrat: '',
    cv: '',
});
const envoiFichier = ref<'piece_identite' | 'document_contrat' | 'cv' | null>(null);
const intituleAnnexe = ref('');
const fichierAnnexe = ref<File | null>(null);
const erreurAnnexe = ref('');
const envoiAnnexe = ref(false);
const photoUrl = ref(props.profil.photo_identite_nom ? `/profils/${props.profil.id}/documents/photo` : '');
const erreurPhoto = ref('');
const envoiPhoto = ref(false);

const initiales = computed(() =>
    `${form.prenom?.[0] ?? ''}${form.nom?.[0] ?? ''}`.toUpperCase(),
);

const choisirPhoto = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const fichier = input.files?.[0] ?? null;
    erreurPhoto.value = '';
    if (!fichier) {
        return;
    }

    envoiPhoto.value = true;
    router.post(`/profils/${props.profil.id}/documents`, { photo_identite: fichier }, {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            photoUrl.value = `/profils/${props.profil.id}/documents/photo?v=${Date.now()}`;
            input.value = '';
        },
        onError: (errors) => {
            erreurPhoto.value = errors.photo_identite || 'La photo n’a pas pu être enregistrée.';
        },
        onFinish: () => {
            envoiPhoto.value = false;
        },
    });
};

const choisirAnnexe = (event: Event) => {
    const input = event.target as HTMLInputElement;
    fichierAnnexe.value = input.files?.[0] ?? null;
    erreurAnnexe.value = '';
};

const envoyerAnnexe = () => {
    if (!fichierAnnexe.value) {
        return;
    }

    envoiAnnexe.value = true;
    router.post(`/profils/${props.profil.id}/documents`, {
        autre_document: fichierAnnexe.value,
        autre_libelle: intituleAnnexe.value,
    }, {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            intituleAnnexe.value = '';
            fichierAnnexe.value = null;
            const input = document.getElementById('autre_document') as HTMLInputElement | null;
            if (input) {
                input.value = '';
            }
        },
        onError: (errors) => {
            erreurAnnexe.value = errors.autre_document || errors.autre_libelle || 'Le document n’a pas pu être enregistré.';
        },
        onFinish: () => {
            envoiAnnexe.value = false;
        },
    });
};

const definirCommeCv = (id: number) => {
    router.post(`/profils/${props.profil.id}/documents/annexes/${id}/cv`, {}, {
        preserveScroll: true,
        preserveState: true,
    });
};

const retirerAnnexe = (id: number) => {
    router.delete(`/profils/${props.profil.id}/documents/annexes/${id}`, {
        preserveScroll: true,
        preserveState: true,
    });
};

const choisirFichier = (champ: 'piece_identite' | 'document_contrat' | 'cv', event: Event) => {
    const input = event.target as HTMLInputElement;
    const fichier = input.files?.[0] ?? null;
    form[champ] = null;
    erreurFichier[champ] = '';

    if (!fichier) {
        return;
    }

    envoiFichier.value = champ;
    router.post(`/profils/${props.profil.id}/documents`, { [champ]: fichier }, {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            documentsActuels[champ] = fichier.name;
            input.value = '';
        },
        onError: (errors) => {
            erreurFichier[champ] = errors[champ] || 'Le fichier n’a pas pu être enregistré.';
        },
        onFinish: () => {
            envoiFichier.value = null;
        },
    });
};

const submit = () => {
    form.put(`/profils/${props.profil.id}`, {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Modifier le profil" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-slate-50">
            <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6 sm:py-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-medium tracking-[0.14em] text-slate-500 uppercase">Dossier collaborateur</p>
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ profil.prenom }} {{ profil.nom }}</h1>
                        <p class="mt-1 text-sm text-slate-500">Mise à jour de la fiche · {{ profil.matricule }}</p>
                    </div>
                    <Button type="button" variant="outline" class="h-10 rounded-lg border-slate-200 bg-white text-slate-700 shadow-none" @click="router.visit(`/profils/${profil.id}`)">
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Retour à la fiche
                    </Button>
                </div>

                <form class="flex flex-col gap-5" @submit.prevent="submit">
                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <User class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Identité</h2>
                                <p class="text-xs text-slate-500">État civil et informations personnelles</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                            <div class="sm:col-span-2 xl:col-span-3">
                                <Label for="photo_identite" class="mb-1.5 block text-[13px] font-medium text-slate-700">Photo d’identité</Label>
                                <div class="flex items-center gap-4">
                                    <img v-if="photoUrl" :src="photoUrl" alt="Photo d’identité" class="h-28 w-40 rounded-2xl bg-slate-100 object-contain" />
                                    <div v-else class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-900 text-lg font-semibold text-white">{{ initiales }}</div>
                                    <div class="min-w-0 flex-1">
                                        <input id="photo_identite" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" :disabled="envoiPhoto" @change="choisirPhoto" />
                                        <p class="mt-1.5 text-xs text-slate-500">{{ envoiPhoto ? 'Enregistrement…' : 'JPG ou PNG, 5 Mo maximum. Elle s’affiche sur la fiche.' }}</p>
                                        <InputError :message="erreurPhoto" />
                                    </div>
                                </div>
                            </div>
                            <div>
                                <Label for="matricule" class="mb-1.5 block text-[13px] font-medium text-slate-700">Matricule <span class="text-red-700">*</span></Label>
                                <Input id="matricule" v-model="form.matricule" type="text" required :class="inputClass" />
                                <InputError :message="form.errors.matricule" />
                            </div>
                            <div>
                                <Label for="prenom" class="mb-1.5 block text-[13px] font-medium text-slate-700">Prénom <span class="text-red-700">*</span></Label>
                                <Input id="prenom" v-model="form.prenom" type="text" required :class="inputClass" />
                                <InputError :message="form.errors.prenom" />
                            </div>
                            <div>
                                <Label for="nom" class="mb-1.5 block text-[13px] font-medium text-slate-700">Nom <span class="text-red-700">*</span></Label>
                                <Input id="nom" v-model="form.nom" type="text" required :class="inputClass" />
                                <InputError :message="form.errors.nom" />
                            </div>
                            <div>
                                <Label for="genre" class="mb-1.5 block text-[13px] font-medium text-slate-700">Genre</Label>
                                <select id="genre" v-model="form.genre" :class="selectClass">
                                    <option value="">Sélectionner</option>
                                    <option value="Homme">Homme</option>
                                    <option value="Femme">Femme</option>
                                </select>
                                <InputError :message="form.errors.genre" />
                            </div>
                            <div>
                                <Label for="nationalite" class="mb-1.5 block text-[13px] font-medium text-slate-700">Nationalité</Label>
                                <Input id="nationalite" v-model="form.nationalite" type="text" :class="inputClass" />
                                <InputError :message="form.errors.nationalite" />
                            </div>
                            <div>
                                <Label for="date_naissance" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date de naissance</Label>
                                <Input id="date_naissance" v-model="form.date_naissance" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_naissance" />
                            </div>
                            <div>
                                <Label for="lieu_naissance" class="mb-1.5 block text-[13px] font-medium text-slate-700">Lieu de naissance</Label>
                                <Input id="lieu_naissance" v-model="form.lieu_naissance" type="text" :class="inputClass" />
                                <InputError :message="form.errors.lieu_naissance" />
                            </div>
                            <div>
                                <Label class="mb-1.5 block text-[13px] font-medium text-slate-700">Âge</Label>
                                <div :class="lectureClass">
                                    {{ ageCalcule !== null ? `${ageCalcule} ans` : 'Calculé depuis la date de naissance' }}
                                </div>
                            </div>
                            <div>
                                <Label for="diplome" class="mb-1.5 block text-[13px] font-medium text-slate-700">Diplôme</Label>
                                <Input id="diplome" v-model="form.diplome" type="text" :class="inputClass" />
                                <InputError :message="form.errors.diplome" />
                            </div>
                            <div>
                                <Label for="situation_matrimoniale" class="mb-1.5 block text-[13px] font-medium text-slate-700">Situation matrimoniale</Label>
                                <select id="situation_matrimoniale" v-model="form.situation_matrimoniale" :class="selectClass">
                                    <option value="">Sélectionner</option>
                                    <option
                                        v-if="form.situation_matrimoniale && !['Célibataire', 'Marié(e)', 'Divorcé(e)', 'Veuf(ve)'].includes(form.situation_matrimoniale)"
                                        :value="form.situation_matrimoniale"
                                    >{{ form.situation_matrimoniale }}</option>
                                    <option value="Célibataire">Célibataire</option>
                                    <option value="Marié(e)">Marié(e)</option>
                                    <option value="Divorcé(e)">Divorcé(e)</option>
                                    <option value="Veuf(ve)">Veuf(ve)</option>
                                </select>
                                <InputError :message="form.errors.situation_matrimoniale" />
                            </div>
                            <div v-if="form.situation_matrimoniale !== 'Célibataire'">
                                <Label for="nombre_enfants" class="mb-1.5 block text-[13px] font-medium text-slate-700">Nombre d'enfants</Label>
                                <Input id="nombre_enfants" v-model="form.nombre_enfants" type="number" min="0" :class="inputClass" />
                                <InputError :message="form.errors.nombre_enfants" />
                            </div>
                            <div v-if="form.situation_matrimoniale !== 'Célibataire'" class="sm:col-span-2 xl:col-span-3">
                                <div class="mb-2 flex items-center justify-between">
                                    <Label class="text-[13px] font-medium text-slate-700">Ayants droit</Label>
                                    <button type="button" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50" @click="ajouterAyant">Ajouter</button>
                                </div>
                                <p v-if="form.ayants_droit.length === 0" class="rounded-lg border border-dashed border-slate-200 px-3 py-2 text-sm text-slate-500">Aucun ayant droit.</p>
                                <div v-for="(ayant, index) in form.ayants_droit" :key="`ayant-${index}`" class="mb-3 grid grid-cols-1 gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_1fr_1fr_auto]">
                                    <Input v-model="ayant.nom" type="text" :class="inputClass" placeholder="Nom" />
                                    <Input v-model="ayant.lien" type="text" :class="inputClass" placeholder="Lien" />
                                    <Input v-model="ayant.date_naissance" type="date" :class="inputClass" />
                                    <button type="button" class="h-11 rounded-lg px-3 text-sm text-slate-500 hover:bg-slate-100 hover:text-red-700" @click="retirerAyant(index)">Retirer</button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <IdCard class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Coordonnées et pièces</h2>
                                <p class="text-xs text-slate-500">Contact professionnel, contact personnel et pièce d’identité</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div class="sm:col-span-2">
                                <Label class="mb-1.5 block text-[13px] font-medium text-slate-700">Compte utilisateur existant</Label>
                                <CompteUtilisateurSelect
                                    v-model="compteUtilisateurId"
                                    :utilisateurs="utilisateursDisponibles"
                                    input-class="h-11 rounded-xl border-slate-200"
                                />
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Sélectionnez un compte déjà créé pour le rattacher à cette fiche, même s’il n’avait pas encore de profil.
                                </p>
                            </div>
                            <div>
                                <Label for="email" class="mb-1.5 block text-[13px] font-medium text-slate-700">E-mail professionnel</Label>
                                <div class="relative">
                                    <Mail class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                    <Input id="email" v-model="form.email" type="email" :class="[inputClass, 'pl-10']" />
                                </div>
                                <InputError :message="form.errors.email" />
                            </div>
                            <div>
                                <Label for="telephone" class="mb-1.5 block text-[13px] font-medium text-slate-700">Téléphone personnel</Label>
                                <div class="relative">
                                    <Phone class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                    <Input id="telephone" v-model="form.telephone" type="tel" maxlength="64" :class="[inputClass, 'pl-10']" @input="formatTelephone" />
                                </div>
                                <InputError :message="form.errors.telephone" />
                            </div>
                            <div>
                                <Label for="email_personnel" class="mb-1.5 block text-[13px] font-medium text-slate-700">E-mail personnel</Label>
                                <Input id="email_personnel" v-model="form.email_personnel" type="email" :class="inputClass" />
                                <InputError :message="form.errors.email_personnel" />
                            </div>
                            <div>
                                <Label for="telephone_professionnel" class="mb-1.5 block text-[13px] font-medium text-slate-700">Téléphone professionnel</Label>
                                <Input id="telephone_professionnel" v-model="form.telephone_professionnel" type="tel" maxlength="64" :class="inputClass" />
                                <InputError :message="form.errors.telephone_professionnel" />
                            </div>
                            <div class="sm:col-span-2">
                                <Label for="adresse" class="mb-1.5 block text-[13px] font-medium text-slate-700">Adresse</Label>
                                <textarea id="adresse" v-model="form.adresse" :class="textareaClass" />
                                <InputError :message="form.errors.adresse" />
                            </div>
                            <div>
                                <Label for="numero_cni" class="mb-1.5 block text-[13px] font-medium text-slate-700">N° CNI</Label>
                                <Input id="numero_cni" v-model="form.numero_cni" type="text" :class="inputClass" />
                                <InputError :message="form.errors.numero_cni" />
                            </div>
                            <div>
                                <Label for="numero_carte_assurance" class="mb-1.5 block text-[13px] font-medium text-slate-700">N° carte assurance</Label>
                                <Input id="numero_carte_assurance" v-model="form.numero_carte_assurance" type="text" :class="inputClass" />
                                <InputError :message="form.errors.numero_carte_assurance" />
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <IdCard class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Assurance</h2>
                                <p class="text-xs text-slate-500">Adhésion, assureur, couverture et bénéficiaires</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                            <div>
                                <Label for="adhesion_assurance" class="mb-1.5 block text-[13px] font-medium text-slate-700">Adhésion</Label>
                                <select id="adhesion_assurance" v-model="form.adhesion_assurance" :class="selectClass">
                                    <option value="">Non renseigné</option>
                                    <option value="1">Oui</option>
                                    <option value="0">Non</option>
                                </select>
                                <InputError :message="form.errors.adhesion_assurance" />
                            </div>
                            <div>
                                <Label for="assureur" class="mb-1.5 block text-[13px] font-medium text-slate-700">Assureur</Label>
                                <Input id="assureur" v-model="form.assureur" type="text" :class="inputClass" />
                                <InputError :message="form.errors.assureur" />
                            </div>
                            <div>
                                <Label for="taux_couverture" class="mb-1.5 block text-[13px] font-medium text-slate-700">Taux de couverture</Label>
                                <Input id="taux_couverture" v-model="form.taux_couverture" type="text" :class="inputClass" placeholder="80 %" />
                                <InputError :message="form.errors.taux_couverture" />
                            </div>
                            <div class="sm:col-span-2 xl:col-span-3">
                                <div class="mb-2 flex items-center justify-between">
                                    <Label class="text-[13px] font-medium text-slate-700">Bénéficiaires</Label>
                                    <button type="button" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50" @click="ajouterBeneficiaire">Ajouter</button>
                                </div>
                                <p v-if="form.beneficiaires_assurance.length === 0" class="rounded-lg border border-dashed border-slate-200 px-3 py-2 text-sm text-slate-500">Aucun bénéficiaire.</p>
                                <div v-for="(beneficiaire, index) in form.beneficiaires_assurance" :key="`benef-${index}`" class="mb-3 grid grid-cols-1 gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_1fr_auto]">
                                    <Input v-model="beneficiaire.nom" type="text" :class="inputClass" placeholder="Nom" />
                                    <Input v-model="beneficiaire.lien" type="text" :class="inputClass" placeholder="Lien" />
                                    <button type="button" class="h-11 rounded-lg px-3 text-sm text-slate-500 hover:bg-slate-100 hover:text-red-700" @click="retirerBeneficiaire(index)">Retirer</button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <Building2 class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Rattachement</h2>
                                <p class="text-xs text-slate-500">Direction, puis département, puis service ou agence</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                            <div>
                                <Label for="direction" class="mb-1.5 block text-[13px] font-medium text-slate-700">Direction</Label>
                                <select id="direction" v-model="form.direction" :class="selectClass">
                                    <option value="">Sélectionner une direction</option>
                                    <option v-for="direction in directions" :key="direction" :value="direction">{{ direction }}</option>
                                </select>
                                <InputError :message="form.errors.direction" />
                            </div>
                            <div>
                                <Label for="departement" class="mb-1.5 block text-[13px] font-medium text-slate-700">Département</Label>
                                <select id="departement" v-model="form.departement" :class="selectClass">
                                    <option value="">Sélectionner un département</option>
                                    <option v-for="departement in departementsFiltres" :key="departement.id" :value="departement.nom">{{ departement.nom }}</option>
                                </select>
                                <InputError :message="form.errors.departement" />
                                <p v-if="form.direction && departementsFiltres.length === 0" class="mt-2 text-xs text-slate-500">
                                    Aucun département n’est rattaché à cette direction.
                                </p>
                            </div>
                            <div>
                                <Label for="site" class="mb-1.5 block text-[13px] font-medium text-slate-700">Service / Agence</Label>
                                <select id="site" v-model="form.site" :class="selectClass">
                                    <option value="">Sélectionner un service ou une agence</option>
                                    <option v-for="agence in agencesFiltrees" :key="agence.id" :value="agence.nom">{{ agence.nom }}</option>
                                </select>
                                <InputError :message="form.errors.site" />
                                <p v-if="form.departement && agencesFiltrees.length === 0" class="mt-2 text-xs text-slate-500">
                                    Aucun service ou agence n’est rattaché à ce département.
                                </p>
                            </div>
                            <div>
                                <Label for="entite" class="mb-1.5 block text-[13px] font-medium text-slate-700">Entité</Label>
                                <Input id="entite" v-model="form.entite" type="text" :class="inputClass" />
                                <InputError :message="form.errors.entite" />
                            </div>
                            <div v-if="props.filiales && props.filiales.length > 0">
                                <Label for="filiale" class="mb-1.5 block text-[13px] font-medium text-slate-700">Filiale</Label>
                                <select id="filiale" v-model="form.filiale_id" :class="selectClass">
                                    <option :value="null">Non renseignée</option>
                                    <option v-for="filiale in props.filiales" :key="filiale.id" :value="filiale.id">{{ filiale.nom }}</option>
                                </select>
                                <InputError :message="form.errors.filiale_id" />
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <Briefcase class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Poste</h2>
                                <p class="text-xs text-slate-500">Intitulé, classification et hiérarchie</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                            <div>
                                <Label for="fonction" class="mb-1.5 block text-[13px] font-medium text-slate-700">Fonction</Label>
                                <select id="fonction" v-model="form.fonction" :class="selectClass">
                                    <option value="">Sélectionner une fonction</option>
                                    <option v-for="fonction in props.fonctions || []" :key="fonction" :value="fonction">
                                        {{ fonction }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.fonction" />
                            </div>
                            <div>
                                <Label for="code_poste" class="mb-1.5 block text-[13px] font-medium text-slate-700">Code poste</Label>
                                <Input id="code_poste" v-model="form.code_poste" type="text" :class="inputClass" />
                                <InputError :message="form.errors.code_poste" />
                            </div>
                            <div>
                                <Label for="famille_metier" class="mb-1.5 block text-[13px] font-medium text-slate-700">Famille de métier</Label>
                                <Input id="famille_metier" v-model="form.famille_metier" type="text" :class="inputClass" />
                                <InputError :message="form.errors.famille_metier" />
                            </div>
                            <div>
                                <Label for="categorie" class="mb-1.5 block text-[13px] font-medium text-slate-700">Catégorie</Label>
                                <Input id="categorie" v-model="form.categorie" type="text" :class="inputClass" />
                                <InputError :message="form.errors.categorie" />
                            </div>
                            <div>
                                <Label for="niveau" class="mb-1.5 block text-[13px] font-medium text-slate-700">Niveau</Label>
                                <Input id="niveau" v-model="form.niveau" type="text" :class="inputClass" />
                                <InputError :message="form.errors.niveau" />
                            </div>
                            <div>
                                <Label for="grade" class="mb-1.5 block text-[13px] font-medium text-slate-700">Grade</Label>
                                <Input id="grade" v-model="form.grade" type="text" :class="inputClass" />
                                <InputError :message="form.errors.grade" />
                            </div>
                            <div>
                                <Label for="equipe" class="mb-1.5 block text-[13px] font-medium text-slate-700">Équipe</Label>
                                <Input id="equipe" v-model="form.equipe" type="text" :class="inputClass" />
                                <InputError :message="form.errors.equipe" />
                            </div>
                            <div>
                                <Label for="h" class="mb-1.5 block text-[13px] font-medium text-slate-700">Code SIRH (H)</Label>
                                <Input id="h" v-model="form.h" type="text" :class="inputClass" />
                                <InputError :message="form.errors.h" />
                            </div>
                            <div>
                                <Label for="type_office" class="mb-1.5 block text-[13px] font-medium text-slate-700">Front / Back</Label>
                                <select id="type_office" v-model="form.type_office" :class="selectClass">
                                    <option value="">Sélectionner</option>
                                    <option value="Front Office">Front Office</option>
                                    <option value="Back Office">Back Office</option>
                                </select>
                                <InputError :message="form.errors.type_office" />
                            </div>
                            <div>
                                <Label for="n_plus_1" class="mb-1.5 block text-[13px] font-medium text-slate-700">Supérieur hiérarchique</Label>
                                <ProfilSearchSelect
                                    id="n_plus_1"
                                    v-model="form.n_plus_1_id"
                                    :profils="availableProfils"
                                    :exclude-id="profil.id"
                                    clear-option-label="Aucun supérieur"
                                    input-class="h-11 rounded-lg border-slate-200 shadow-none"
                                />
                                <InputError :message="form.errors.n_plus_1_id" />
                            </div>
                            <div>
                                <Label for="responsable_fonctionnel" class="mb-1.5 block text-[13px] font-medium text-slate-700">Responsable fonctionnel</Label>
                                <ProfilSearchSelect
                                    id="responsable_fonctionnel"
                                    v-model="form.responsable_fonctionnel_id"
                                    :profils="availableProfils"
                                    :exclude-id="profil.id"
                                    clear-option-label="Aucun responsable"
                                    input-class="h-11 rounded-lg border-slate-200 shadow-none"
                                />
                                <InputError :message="form.errors.responsable_fonctionnel_id" />
                            </div>
                            <div>
                                <Label for="niveau_hierarchique" class="mb-1.5 block text-[13px] font-medium text-slate-700">Niveau hiérarchique</Label>
                                <Input id="niveau_hierarchique" v-model="form.niveau_hierarchique" type="text" :class="inputClass" />
                                <InputError :message="form.errors.niveau_hierarchique" />
                            </div>
                            <div>
                                <Label for="nombre_supervises" class="mb-1.5 block text-[13px] font-medium text-slate-700">Collaborateurs supervisés</Label>
                                <Input id="nombre_supervises" v-model="form.nombre_supervises" type="number" min="0" :class="inputClass" />
                                <InputError :message="form.errors.nombre_supervises" />
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <Building2 class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Affectation</h2>
                                <p class="text-xs text-slate-500">Pays, ville, mode de travail et dernière affectation</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-4">
                            <div>
                                <Label for="pays" class="mb-1.5 block text-[13px] font-medium text-slate-700">Pays</Label>
                                <Input id="pays" v-model="form.pays" type="text" :class="inputClass" />
                                <InputError :message="form.errors.pays" />
                            </div>
                            <div>
                                <Label for="ville" class="mb-1.5 block text-[13px] font-medium text-slate-700">Ville</Label>
                                <Input id="ville" v-model="form.ville" type="text" :class="inputClass" />
                                <InputError :message="form.errors.ville" />
                            </div>
                            <div>
                                <Label for="mode_travail" class="mb-1.5 block text-[13px] font-medium text-slate-700">Mode de travail</Label>
                                <select id="mode_travail" v-model="form.mode_travail" :class="selectClass">
                                    <option value="">Non renseigné</option>
                                    <option value="presentiel">Présentiel</option>
                                    <option value="hybride">Hybride</option>
                                    <option value="teletravail">Télétravail</option>
                                </select>
                                <InputError :message="form.errors.mode_travail" />
                            </div>
                            <div>
                                <Label for="date_derniere_affectation" class="mb-1.5 block text-[13px] font-medium text-slate-700">Dernière affectation</Label>
                                <Input id="date_derniere_affectation" v-model="form.date_derniere_affectation" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_derniere_affectation" />
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <FileText class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Contrat</h2>
                                <p class="text-xs text-slate-500">Dates, statut professionnel, essai et départ</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                            <div>
                                <Label for="matricule_sirh" class="mb-1.5 block text-[13px] font-medium text-slate-700">Matricule SIRH</Label>
                                <Input id="matricule_sirh" v-model="form.matricule_sirh" type="text" :class="inputClass" />
                                <InputError :message="form.errors.matricule_sirh" />
                            </div>
                            <div>
                                <Label for="type_contrat" class="mb-1.5 block text-[13px] font-medium text-slate-700">Type de contrat</Label>
                                <select id="type_contrat" v-model="form.type_contrat" :class="selectClass">
                                    <option value="">Non renseigné</option>
                                    <option value="CDI">CDI</option>
                                    <option value="CDD">CDD</option>
                                    <option value="Stagiaire">Stagiaire</option>
                                    <option value="Autre">Autre</option>
                                </select>
                                <InputError :message="form.errors.type_contrat" />
                            </div>
                            <div>
                                <Label for="duree_contrat" class="mb-1.5 block text-[13px] font-medium text-slate-700">Durée</Label>
                                <Input id="duree_contrat" v-model="form.duree_contrat" type="text" :class="inputClass" />
                                <InputError :message="form.errors.duree_contrat" />
                            </div>
                            <div>
                                <Label for="date_debut_contrat" class="mb-1.5 block text-[13px] font-medium text-slate-700">Début de contrat</Label>
                                <Input id="date_debut_contrat" v-model="form.date_debut_contrat" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_debut_contrat" />
                            </div>
                            <div>
                                <Label for="date_fin_contrat" class="mb-1.5 block text-[13px] font-medium text-slate-700">Fin de contrat</Label>
                                <Input id="date_fin_contrat" v-model="form.date_fin_contrat" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_fin_contrat" />
                            </div>
                            <div>
                                <Label for="date_embauche" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date d'embauche</Label>
                                <Input id="date_embauche" v-model="form.date_embauche" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_embauche" />
                            </div>
                            <div>
                                <Label for="date_entree" class="mb-1.5 block text-[13px] font-medium text-slate-700">Entrée dans l'établissement</Label>
                                <Input id="date_entree" v-model="form.date_entree" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_entree" />
                            </div>
                            <div>
                                <Label for="statut_professionnel" class="mb-1.5 block text-[13px] font-medium text-slate-700">Statut professionnel</Label>
                                <select id="statut_professionnel" v-model="form.statut_professionnel" :class="selectClass">
                                    <option value="actif">Actif</option>
                                    <option value="suspendu">Suspendu</option>
                                    <option value="sorti">Sorti</option>
                                </select>
                                <InputError :message="form.errors.statut_professionnel" />
                            </div>
                            <div>
                                <Label for="date_debut_essai" class="mb-1.5 block text-[13px] font-medium text-slate-700">Début d’essai</Label>
                                <Input id="date_debut_essai" v-model="form.date_debut_essai" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_debut_essai" />
                            </div>
                            <div>
                                <Label for="date_fin_essai" class="mb-1.5 block text-[13px] font-medium text-slate-700">Fin d’essai</Label>
                                <Input id="date_fin_essai" v-model="form.date_fin_essai" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_fin_essai" />
                            </div>
                            <div>
                                <Label for="validation_essai" class="mb-1.5 block text-[13px] font-medium text-slate-700">Validation de l’essai</Label>
                                <select id="validation_essai" v-model="form.validation_essai" :class="selectClass">
                                    <option value="">Non renseignée</option>
                                    <option value="en_cours">En cours</option>
                                    <option value="valide">Validée</option>
                                    <option value="non_valide">Non validée</option>
                                </select>
                                <InputError :message="form.errors.validation_essai" />
                            </div>
                            <div>
                                <Label for="dossier_a_jour" class="mb-1.5 block text-[13px] font-medium text-slate-700">Dossier à jour</Label>
                                <select id="dossier_a_jour" v-model="form.dossier_a_jour" :class="selectClass">
                                    <option value="">Non renseigné</option>
                                    <option value="1">Oui</option>
                                    <option value="0">Non</option>
                                </select>
                                <InputError :message="form.errors.dossier_a_jour" />
                            </div>
                            <div>
                                <Label for="date_sortie" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date de départ</Label>
                                <Input id="date_sortie" v-model="form.date_sortie" type="date" :class="inputClass" />
                                <InputError :message="form.errors.date_sortie" />
                            </div>
                            <div>
                                <Label for="motif_depart" class="mb-1.5 block text-[13px] font-medium text-slate-700">Motifs</Label>
                                <Input id="motif_depart" v-model="form.motif_depart" type="text" :class="inputClass" />
                                <InputError :message="form.errors.motif_depart" />
                            </div>
                            <div>
                                <Label class="mb-1.5 block text-[13px] font-medium text-slate-700">Ancienneté</Label>
                                <div :class="lectureClass">
                                    {{ ancienneteCalculee || 'Calculée depuis la date d’embauche ou d’entrée' }}
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <FileText class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Documents</h2>
                                <p class="text-xs text-slate-500">PDF ou image, 5 Mo maximum. Le fichier est enregistré dès qu’il est choisi.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                            <div>
                                <Label for="piece_identite" class="mb-1.5 block text-[13px] font-medium text-slate-700">Pièce d’identité</Label>
                                <input id="piece_identite" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" :disabled="envoiFichier !== null" @change="choisirFichier('piece_identite', $event)" />
                                <p v-if="envoiFichier === 'piece_identite'" class="mt-1.5 text-xs text-slate-500">Enregistrement…</p>
                                <p v-else-if="documentsActuels.piece_identite" class="mt-1.5 text-xs text-slate-500">Document actuel : {{ documentsActuels.piece_identite }}</p>
                                <InputError :message="erreurFichier.piece_identite || form.errors.piece_identite" />
                            </div>
                            <div>
                                <Label for="document_contrat" class="mb-1.5 block text-[13px] font-medium text-slate-700">Contrat</Label>
                                <input id="document_contrat" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" :disabled="envoiFichier !== null" @change="choisirFichier('document_contrat', $event)" />
                                <p v-if="envoiFichier === 'document_contrat'" class="mt-1.5 text-xs text-slate-500">Enregistrement…</p>
                                <p v-else-if="documentsActuels.document_contrat" class="mt-1.5 text-xs text-slate-500">Document actuel : {{ documentsActuels.document_contrat }}</p>
                                <InputError :message="erreurFichier.document_contrat || form.errors.document_contrat" />
                            </div>
                            <div class="sm:col-span-2">
                                <Label for="cv" class="mb-1.5 block text-[13px] font-medium text-slate-700">CV</Label>
                                <input id="cv" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" :disabled="envoiFichier !== null" @change="choisirFichier('cv', $event)" />
                                <p v-if="envoiFichier === 'cv'" class="mt-1.5 text-xs text-slate-500">Enregistrement…</p>
                                <p v-else-if="documentsActuels.cv" class="mt-1.5 text-xs text-slate-500">Document actuel : {{ documentsActuels.cv }}</p>
                                <p v-else class="mt-1.5 text-xs text-slate-500">Ce fichier ouvre le bouton Voir CV, quel que soit son nom.</p>
                                <InputError :message="erreurFichier.cv" />
                            </div>
                            <div class="sm:col-span-2">
                                <Label for="autre_libelle" class="mb-1.5 block text-[13px] font-medium text-slate-700">Autre document</Label>
                                <input id="autre_libelle" v-model="intituleAnnexe" type="text" placeholder="Intitulé, par exemple CV ou diplôme" :class="[inputClass, 'mb-3 w-full px-3']" :disabled="envoiAnnexe" />
                                <input id="autre_document" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" :disabled="envoiAnnexe" @change="choisirAnnexe" />
                                <div class="mt-3 flex items-center justify-between gap-3">
                                    <p v-if="envoiAnnexe" class="text-xs text-slate-500">Enregistrement…</p>
                                    <p v-else class="text-xs text-slate-500">{{ fichierAnnexe ? fichierAnnexe.name : 'Indiquez l’intitulé, puis ajoutez le fichier. La pièce d’identité et le contrat restent inchangés.' }}</p>
                                    <button type="button" class="inline-flex h-10 shrink-0 items-center rounded-lg bg-slate-900 px-3 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50" :disabled="!fichierAnnexe || envoiAnnexe" @click="envoyerAnnexe">Ajouter le document</button>
                                </div>
                                <InputError :message="erreurAnnexe" />
                                <ul v-if="profil.documents_annexes?.length" class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-200">
                                    <li v-for="document in profil.documents_annexes" :key="document.id" class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <a :href="`/profils/${profil.id}/documents/annexes/${document.id}`" target="_blank" class="min-w-0 truncate text-sm font-medium text-slate-800 hover:underline">
                                            {{ document.libelle }}
                                            <span v-if="document.libelle !== document.nom" class="font-normal text-slate-500"> — {{ document.nom }}</span>
                                        </a>
                                        <span class="flex shrink-0 items-center gap-3">
                                            <button type="button" class="text-[13px] font-medium text-blue-700 hover:underline" @click="definirCommeCv(document.id)">{{ document.id === profil.cv_document_id ? 'Retirer comme CV' : 'Définir comme CV' }}</button>
                                            <button type="button" class="text-[13px] font-medium text-red-700 hover:underline" @click="retirerAnnexe(document.id)">Retirer</button>
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                            <PenLine class="h-4 w-4 text-slate-500" />
                            <div>
                                <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Signature</h2>
                                <p class="text-xs text-slate-500">Réutilisée pour les validations d’habilitation</p>
                            </div>
                        </div>
                        <div class="p-5 sm:p-6">
                            <ProfilSignatureSelector
                                v-model="form.signature"
                                :stored-signature="profil.signature"
                                :width="400"
                                :height="160"
                            />
                            <div v-if="profil.signature" class="mt-4 flex items-center gap-2">
                                <Checkbox id="replace_signature" v-model:checked="form.replace_signature" />
                                <Label for="replace_signature" class="cursor-pointer text-sm">Remplacer la signature existante</Label>
                            </div>
                            <InputError :message="form.errors.signature" />
                        </div>
                    </section>

                    <div class="sticky bottom-4 z-10 flex flex-col-reverse gap-3 rounded-xl border border-slate-200 bg-white/95 p-4 shadow-sm backdrop-blur sm:flex-row sm:items-center sm:justify-end">
                        <Button type="button" variant="outline" class="h-11 rounded-lg border-slate-200 text-slate-700 shadow-none" @click="router.visit(`/profils/${profil.id}`)">
                            Annuler
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-11 rounded-lg bg-red-700 px-8 text-white shadow-none hover:bg-red-800">
                            {{ form.processing ? 'Mise à jour…' : 'Enregistrer la fiche' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
