<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import ProfilSearchSelect from '@/components/ProfilSearchSelect.vue';
import CompteUtilisateurSelect from '@/components/CompteUtilisateurSelect.vue';
import { User, Mail, Phone, Globe, Building2, Briefcase, FileText, Users, ArrowLeft, ArrowRight, IdCard, Heart, Home, Wallet } from 'lucide-vue-next';
import { useNiveauxOrganisation } from '@/composables/useNiveauxOrganisation';
import { computed, watch, ref } from 'vue';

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

interface Etape {
    key: string;
    label: string;
}

interface Props {
    profils: Profil[];
    departements: Departement[];
    agences: Agence[];
    directions?: string[];
    filiales?: Filiale[];
    fonctions?: string[];
    userFilialeId?: number | null;
    isSuperAdmin?: boolean;
    etapes?: Etape[];
    utilisateursDisponibles?: Array<{ id: number; name: string; email: string }>;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profils',
        href: '/profils',
    },
    {
        title: 'Créer un profil',
        href: '#',
    },
];

const etapes = computed<Etape[]>(() =>
    props.etapes && props.etapes.length > 0
        ? props.etapes
        : [
              { key: 'vue_ensemble', label: "Vue d'ensemble" },
              { key: 'parcours', label: 'Parcours professionnel' },
          ],
);

const icones: Record<string, typeof Home> = {
    vue_ensemble: Home,
    parcours: Briefcase,
    remuneration: Wallet,
};

const voitDonneesSensibles = computed(() => etapes.value.some((etape) => etape.key === 'remuneration'));

const currentIndex = ref(0);
const currentKey = computed(() => etapes.value[currentIndex.value]?.key ?? 'vue_ensemble');
const estDerniereEtape = computed(() => currentIndex.value >= etapes.value.length - 1);

const form = useForm({
    nom: '',
    prenom: '',
    fonction: '',
    departement: '',
    email: '',
    telephone: '',
    site: '',
    filiale_id: null as number | null,
    type_contrat: '' as '' | 'CDI' | 'CDD' | 'Stagiaire' | 'Autre',
    statut: 'actif' as 'actif' | 'inactif',
    type_office: '' as '' | 'Back Office' | 'Front Office',
    n_plus_1_id: null as string | number | null,
    date_entree: '',
    matricule_sirh: '',
    entite: '',
    nationalite: '',
    genre: '' as '' | 'Homme' | 'Femme',
    date_naissance: '',
    diplome: '',
    age: '' as string | number,
    situation_matrimoniale: '',
    nombre_enfants: '' as string | number,
    numero_cni: '',
    categorie: '',
    duree_contrat: '',
    date_debut_contrat: '',
    date_fin_contrat: '',
    date_embauche: '',
    dossier_a_jour: '' as '' | '1' | '0',
    anciennete: '',
    grade: '',
    h: '',
    numero_carte_assurance: '',
    lieu_naissance: '',
    email_personnel: '',
    telephone_professionnel: '',
    adresse: '',
    ayants_droit: [] as Array<{ nom: string; lien: string; date_naissance: string }>,
    adhesion_assurance: '' as '' | '1' | '0',
    assureur: '',
    taux_couverture: '',
    beneficiaires_assurance: [] as Array<{ nom: string; lien: string }>,
    direction: '',
    code_poste: '',
    famille_metier: '',
    niveau: '',
    equipe: '',
    responsable_fonctionnel_id: null as string | number | null,
    niveau_hierarchique: '',
    nombre_supervises: '' as string | number,
    statut_professionnel: 'actif' as 'actif' | 'suspendu' | 'sorti',
    date_debut_essai: '',
    date_fin_essai: '',
    validation_essai: '' as '' | 'en_cours' | 'valide' | 'non_valide',
    pays: '',
    ville: '',
    mode_travail: '' as '' | 'presentiel' | 'hybride' | 'teletravail',
    date_derniere_affectation: '',
    piece_identite: null as File | null,
    document_contrat: null as File | null,
    photo_identite: null as File | null,
    motif_arrivee: 'Recrutement',
    remuneration_date_effet: '',
    remuneration_date_decision: '',
    remuneration_nouveau_brut: '' as string | number,
    remuneration_nouveau_net: '' as string | number,
    remuneration_motif: 'embauche',
    remuneration_commentaire: '',
    remuneration_piece: null as File | null,
});

const champsParEtape: Record<string, string[]> = {
    vue_ensemble: [
        'prenom',
        'nom',
        'genre',
        'nationalite',
        'date_naissance',
        'lieu_naissance',
        'diplome',
        'situation_matrimoniale',
        'nombre_enfants',
        'email',
        'email_personnel',
        'telephone',
        'telephone_professionnel',
        'adresse',
        'numero_cni',
        'numero_carte_assurance',
        'adhesion_assurance',
        'assureur',
        'taux_couverture',
        'piece_identite',
        'document_contrat',
        'photo_identite',
    ],
    parcours: [
        'entite',
        'direction',
        'filiale_id',
        'site',
        'fonction',
        'code_poste',
        'famille_metier',
        'departement',
        'equipe',
        'categorie',
        'niveau',
        'niveau_hierarchique',
        'responsable_fonctionnel_id',
        'nombre_supervises',
        'pays',
        'ville',
        'mode_travail',
        'date_derniere_affectation',
        'date_debut_essai',
        'date_fin_essai',
        'validation_essai',
        'statut_professionnel',
        'grade',
        'h',
        'type_office',
        'n_plus_1_id',
        'matricule_sirh',
        'type_contrat',
        'duree_contrat',
        'date_debut_contrat',
        'date_fin_contrat',
        'date_embauche',
        'date_entree',
        'statut',
        'dossier_a_jour',
        'motif_arrivee',
    ],
    remuneration: [
        'remuneration_date_effet',
        'remuneration_date_decision',
        'remuneration_nouveau_brut',
        'remuneration_nouveau_net',
        'remuneration_motif',
        'remuneration_commentaire',
        'remuneration_piece',
    ],
};

const selectedFiliale = ref<number | null>(
    props.userFilialeId && !props.isSuperAdmin ? props.userFilialeId : null
);

const utilisateursDisponibles = computed(() => props.utilisateursDisponibles ?? []);
const compteUtilisateurId = ref<number | null>(null);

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
        const normalise = email.trim().toLowerCase();
        const compte = utilisateursDisponibles.value.find(
            (utilisateur) => utilisateur.email.trim().toLowerCase() === normalise,
        );
        compteUtilisateurId.value = compte?.id ?? null;
    },
);

if (props.userFilialeId && !props.isSuperAdmin) {
    form.filiale_id = props.userFilialeId;
}

const { directions, departementsFiltres, agencesFiltrees } = useNiveauxOrganisation(
    form,
    computed(() => props.departements),
    computed(() => props.agences),
    computed(() => props.directions || []),
);

watch(selectedFiliale, (newValue) => {
    form.site = '';
    form.filiale_id = newValue;
});

watch(() => form.site, (newSite) => {
    if (newSite) {
        const agence = agencesFiltrees.value.find(a => a.nom === newSite) || props.agences.find(a => a.nom === newSite);
        if (agence && agence.filiale_id) {
            form.filiale_id = agence.filiale_id;
            selectedFiliale.value = agence.filiale_id;
        }
    }
});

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

const inputClass =
    'h-11 rounded-lg border-slate-200 bg-white text-slate-900 shadow-none transition-colors placeholder:text-slate-400 focus-visible:border-red-700/40 focus-visible:ring-2 focus-visible:ring-red-700/10';

const selectClass =
    'flex h-11 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 shadow-none outline-none transition-colors focus:border-red-700/40 focus:ring-2 focus:ring-red-700/10';

const textareaClass =
    'min-h-24 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-none outline-none transition-colors placeholder:text-slate-400 focus:border-red-700/40 focus:ring-2 focus:ring-red-700/10';

const lectureClass =
    'flex h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-600';

const matriculeResponsable = computed(() => {
    if (!form.n_plus_1_id) {
        return '';
    }
    const responsable = props.profils.find((profil) => profil.id === Number(form.n_plus_1_id));
    return responsable?.matricule ?? '';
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

const choisirFichier = (champ: 'piece_identite' | 'document_contrat' | 'photo_identite' | 'remuneration_piece', event: Event) => {
    const input = event.target as HTMLInputElement;
    form[champ] = input.files?.[0] ?? null;
};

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

watch(() => form.date_embauche, (valeur) => {
    if (valeur && !form.remuneration_date_effet) {
        form.remuneration_date_effet = valeur;
    }
    if (valeur && !form.date_entree) {
        form.date_entree = valeur;
    }
});

const situationAvecFamille = computed(() => form.situation_matrimoniale !== 'Célibataire');

watch(() => form.situation_matrimoniale, (situation) => {
    if (situation === 'Célibataire') {
        form.nombre_enfants = '';
        form.ayants_droit = [];
    }
});

const allerA = (index: number) => {
    if (index < 0 || index >= etapes.value.length) {
        return;
    }
    if (form.prenom.trim()) {
        form.clearErrors('prenom');
    }
    if (form.nom.trim()) {
        form.clearErrors('nom');
    }
    currentIndex.value = index;
};

const indexPourErreurs = (errors: Record<string, string>) => {
    const cles = Object.keys(errors);
    const index = etapes.value.findIndex((etape) =>
        (champsParEtape[etape.key] ?? []).some((champ) => cles.includes(champ)),
    );

    return index >= 0 ? index : currentIndex.value;
};

const suivant = () => {
    if (currentKey.value === 'vue_ensemble' && (!form.prenom.trim() || !form.nom.trim())) {
        if (!form.prenom.trim()) {
            form.setError('prenom', 'Le prénom est obligatoire.');
        }
        if (!form.nom.trim()) {
            form.setError('nom', 'Le nom est obligatoire.');
        }
        return;
    }

    allerA(currentIndex.value + 1);
};

const submit = () => {
    if (!form.prenom.trim() || !form.nom.trim()) {
        if (!form.prenom.trim()) {
            form.setError('prenom', 'Le prénom est obligatoire.');
        }
        if (!form.nom.trim()) {
            form.setError('nom', 'Le nom est obligatoire.');
        }
        allerA(etapes.value.findIndex((etape) => etape.key === 'vue_ensemble'));
        return;
    }

    form.post('/profils', {
        preserveScroll: true,
        forceFormData: true,
        onError: (errors) => {
            const normalises: Record<string, string> = {};
            Object.keys(errors).forEach((key) => {
                const message = Array.isArray(errors[key]) ? errors[key][0] : errors[key];
                form.setError(key as any, message);
                normalises[key] = message;
            });
            allerA(indexPourErreurs(normalises));
        },
    });
};
</script>

<template>
    <Head title="Créer un profil" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-slate-50">
            <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6 sm:py-8">
            <div class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-red-700">Enrôlement staff</p>
                    <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-slate-950">Nouveau collaborateur</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Étape {{ currentIndex + 1 }} sur {{ etapes.length }} — {{ etapes[currentIndex]?.label }}
                    </p>
                    </div>
                <Button type="button" variant="outline" class="h-10 rounded-lg border-slate-200 bg-white text-slate-700 shadow-none" @click="router.visit('/profils')">
                    <ArrowLeft class="mr-2 h-4 w-4" />
                    Retour à la liste
                </Button>
            </div>

            <div class="flex flex-col gap-3">
                <nav
                    class="flex flex-col gap-2 sm:grid"
                    :style="{ gridTemplateColumns: `repeat(${etapes.length}, minmax(0, 1fr))` }"
                    aria-label="Étapes du dossier"
                >
                    <button
                        v-for="(etape, index) in etapes"
                        :key="etape.key"
                        type="button"
                        class="flex min-w-0 flex-col gap-2 rounded-xl border px-3 py-3 text-left transition-colors"
                        :class="index === currentIndex
                            ? 'border-red-200 bg-white shadow-sm'
                            : 'border-slate-200 bg-white/70 hover:border-slate-300 hover:bg-white'"
                        @click="allerA(index)"
                    >
                        <span class="flex items-center gap-2">
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                                :class="index === currentIndex
                                    ? 'bg-red-700 text-white'
                                    : index < currentIndex
                                      ? 'bg-slate-900 text-white'
                                      : 'bg-slate-100 text-slate-500'"
                            >{{ index + 1 }}</span>
                            <component
                                :is="icones[etape.key] ?? Home"
                                class="h-3.5 w-3.5 shrink-0"
                                :class="index === currentIndex ? 'text-red-700' : 'text-slate-400'"
                            />
                        </span>
                        <span class="truncate text-sm font-medium" :class="index === currentIndex ? 'text-slate-950' : 'text-slate-600'">
                            {{ etape.label }}
                        </span>
                        <span class="h-0.5 overflow-hidden rounded-full bg-slate-100">
                            <span class="block h-full rounded-full bg-red-700 transition-all" :class="index <= currentIndex ? 'w-full' : 'w-0'" />
                        </span>
                    </button>
                </nav>
                <p v-if="!voitDonneesSensibles" class="text-xs text-slate-500">
                    La rémunération est réservée au responsable RH et à l’administrateur.
                </p>
            </div>

            <form class="flex flex-col gap-5" @submit.prevent="submit">
                <div v-show="currentKey === 'vue_ensemble'" class="flex flex-col gap-5">
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                        <User class="h-4 w-4 text-slate-500" />
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Identité</h2>
                            <p class="text-xs text-slate-500">État civil et informations personnelles</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                        <div>
                            <Label for="prenom" class="mb-1.5 block text-[13px] font-medium text-slate-700">Prénom <span class="text-red-700">*</span></Label>
                            <Input id="prenom" v-model="form.prenom" type="text" :class="inputClass" placeholder="Awa" />
                            <InputError :message="form.errors.prenom" />
                        </div>
                        <div>
                            <Label for="nom" class="mb-1.5 block text-[13px] font-medium text-slate-700">Nom <span class="text-red-700">*</span></Label>
                            <Input id="nom" v-model="form.nom" type="text" :class="inputClass" placeholder="Diop" />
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
                            <Input id="nationalite" v-model="form.nationalite" type="text" :class="inputClass" placeholder="Sénégalaise" />
                            <InputError :message="form.errors.nationalite" />
                        </div>
                        <div>
                            <Label for="date_naissance" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date de naissance</Label>
                            <Input id="date_naissance" v-model="form.date_naissance" type="date" :class="inputClass" />
                            <InputError :message="form.errors.date_naissance" />
                        </div>
                        <div>
                            <Label for="lieu_naissance" class="mb-1.5 block text-[13px] font-medium text-slate-700">Lieu de naissance</Label>
                            <Input id="lieu_naissance" v-model="form.lieu_naissance" type="text" :class="inputClass" placeholder="Dakar" />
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
                            <Input id="diplome" v-model="form.diplome" type="text" :class="inputClass" placeholder="Master, Licence…" />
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
                        <div v-if="situationAvecFamille">
                            <Label for="nombre_enfants" class="mb-1.5 block text-[13px] font-medium text-slate-700">Nombre d'enfants</Label>
                            <Input id="nombre_enfants" v-model="form.nombre_enfants" type="number" min="0" :class="inputClass" placeholder="0" />
                            <InputError :message="form.errors.nombre_enfants" />
                        </div>
                        <div v-if="situationAvecFamille" class="sm:col-span-2 xl:col-span-3">
                            <div class="mb-2 flex items-center justify-between">
                                <Label class="text-[13px] font-medium text-slate-700">Ayants droit</Label>
                                <button type="button" class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50" @click="ajouterAyant">Ajouter</button>
                            </div>
                            <p v-if="form.ayants_droit.length === 0" class="rounded-lg border border-dashed border-slate-200 px-3 py-2 text-sm text-slate-500">Aucun ayant droit. Ajoutez un nom, un lien et une date de naissance.</p>
                            <div v-for="(ayant, index) in form.ayants_droit" :key="`ayant-${index}`" class="mb-3 grid grid-cols-1 gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_1fr_1fr_auto]">
                                <Input v-model="ayant.nom" type="text" :class="inputClass" placeholder="Nom" />
                                <Input v-model="ayant.lien" type="text" :class="inputClass" placeholder="Lien (enfant, conjoint…)" />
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
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Coordonnées</h2>
                            <p class="text-xs text-slate-500">E-mails, téléphones et adresse</p>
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
                                Les comptes déjà créés restent visibles même s’ils ne sont pas encore rattachés à une fiche.
                            </p>
                        </div>
                        <div>
                            <Label for="email" class="mb-1.5 block text-[13px] font-medium text-slate-700">E-mail professionnel</Label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <Input id="email" v-model="form.email" type="email" :class="[inputClass, 'pl-10']" placeholder="prenom.nom@cofinacorp.com" />
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500">Si l’adresse correspond à un compte existant, ce compte est rattaché à la fiche. Sinon, un compte de connexion est créé.</p>
                            <InputError :message="form.errors.email" />
                        </div>
                        <div>
                            <Label for="telephone" class="mb-1.5 block text-[13px] font-medium text-slate-700">Téléphone personnel</Label>
                            <div class="relative">
                                <Phone class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <Input id="telephone" v-model="form.telephone" type="tel" maxlength="64" :class="[inputClass, 'pl-10']" placeholder="+221 XX XXX XX XX" @input="formatTelephone" />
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
                            <Input id="numero_cni" v-model="form.numero_cni" type="text" :class="inputClass" placeholder="Numéro de pièce" />
                            <InputError :message="form.errors.numero_cni" />
                        </div>
                        <div>
                            <Label for="numero_carte_assurance" class="mb-1.5 block text-[13px] font-medium text-slate-700">N° carte assurance</Label>
                            <div class="relative">
                                <Heart class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <Input id="numero_carte_assurance" v-model="form.numero_carte_assurance" type="text" :class="[inputClass, 'pl-10']" />
                            </div>
                            <InputError :message="form.errors.numero_carte_assurance" />
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                        <Heart class="h-4 w-4 text-slate-500" />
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
                        <FileText class="h-4 w-4 text-slate-500" />
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Documents</h2>
                            <p class="text-xs text-slate-500">Pièce d’identité et contrat, PDF ou image, 5 Mo maximum</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                        <div class="sm:col-span-2">
                            <Label for="photo_identite" class="mb-1.5 block text-[13px] font-medium text-slate-700">Photo d’identité</Label>
                            <input id="photo_identite" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" @change="choisirFichier('photo_identite', $event)" />
                            <p v-if="form.photo_identite" class="mt-1.5 text-xs text-slate-600">Fichier choisi : {{ form.photo_identite.name }}</p>
                            <p class="mt-1.5 text-xs text-slate-500">JPG ou PNG. Elle s’affiche sur la fiche à la place des initiales.</p>
                            <InputError :message="form.errors.photo_identite" />
                        </div>
                        <div>
                            <Label for="piece_identite" class="mb-1.5 block text-[13px] font-medium text-slate-700">Pièce d’identité</Label>
                            <input id="piece_identite" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" @change="choisirFichier('piece_identite', $event)" />
                            <InputError :message="form.errors.piece_identite" />
                        </div>
                        <div>
                            <Label for="document_contrat" class="mb-1.5 block text-[13px] font-medium text-slate-700">Contrat</Label>
                            <input id="document_contrat" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" @change="choisirFichier('document_contrat', $event)" />
                            <InputError :message="form.errors.document_contrat" />
                        </div>
                    </div>
                </section>
                </div>

                <div v-show="currentKey === 'parcours'" class="flex flex-col gap-5">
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
                            <Input id="entite" v-model="form.entite" type="text" :class="inputClass" placeholder="Cofina Sénégal" />
                            <InputError :message="form.errors.entite" />
                        </div>
                        <div v-if="props.filiales && props.filiales.length > 0 && props.isSuperAdmin">
                            <Label for="filiale" class="mb-2 flex items-center gap-2 text-[13px] font-medium text-slate-700">
                                <Globe class="h-4 w-4 text-slate-400" />
                                Filiale
                            </Label>
                            <select id="filiale" v-model="selectedFiliale" :class="selectClass">
                                <option :value="null">Toutes les filiales</option>
                                <option v-for="filiale in props.filiales" :key="filiale.id" :value="filiale.id">{{ filiale.nom }}</option>
                            </select>
                        </div>
                        <div v-else-if="props.userFilialeId && !props.isSuperAdmin">
                            <Label class="mb-1.5 block text-[13px] font-medium text-slate-700">Filiale</Label>
                            <div class="flex h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700">
                                {{ props.filiales?.find(f => f.id === props.userFilialeId)?.nom || 'Filiale assignée' }}
                            </div>
                        </div>
                        </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                        <Briefcase class="h-4 w-4 text-slate-500" />
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Poste et organisation</h2>
                            <p class="text-xs text-slate-500">Intitulé, classification, organisation et hiérarchie</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                        <div>
                            <Label for="fonction" class="mb-1.5 block text-[13px] font-medium text-slate-700">Intitulé du poste</Label>
                            <select id="fonction" v-model="form.fonction" :class="selectClass">
                                <option value="">Sélectionner une fonction</option>
                                <option v-for="fonction in props.fonctions || []" :key="fonction" :value="fonction">
                                    {{ fonction }}
                                </option>
                            </select>
                            <InputError :message="form.errors.fonction" />
                        </div>
                        <div>
                            <Label for="code_poste" class="mb-1.5 block text-[13px] font-medium text-slate-700">Code du poste</Label>
                            <Input id="code_poste" v-model="form.code_poste" type="text" :class="inputClass" />
                            <InputError :message="form.errors.code_poste" />
                        </div>
                        <div>
                            <Label for="famille_metier" class="mb-1.5 block text-[13px] font-medium text-slate-700">Famille de métier</Label>
                            <Input id="famille_metier" v-model="form.famille_metier" type="text" :class="inputClass" />
                            <InputError :message="form.errors.famille_metier" />
                        </div>
                        <div>
                            <Label for="equipe" class="mb-1.5 block text-[13px] font-medium text-slate-700">Équipe</Label>
                            <Input id="equipe" v-model="form.equipe" type="text" :class="inputClass" />
                            <InputError :message="form.errors.equipe" />
                        </div>
                        <div>
                            <Label for="categorie" class="mb-1.5 block text-[13px] font-medium text-slate-700">Catégorie professionnelle</Label>
                            <Input id="categorie" v-model="form.categorie" type="text" :class="inputClass" />
                            <InputError :message="form.errors.categorie" />
                        </div>
                        <div>
                            <Label for="grade" class="mb-1.5 block text-[13px] font-medium text-slate-700">Grade</Label>
                            <Input id="grade" v-model="form.grade" type="text" :class="inputClass" />
                            <InputError :message="form.errors.grade" />
                        </div>
                        <div>
                            <Label for="niveau" class="mb-1.5 block text-[13px] font-medium text-slate-700">Niveau</Label>
                            <Input id="niveau" v-model="form.niveau" type="text" :class="inputClass" />
                            <InputError :message="form.errors.niveau" />
                        </div>
                        <div>
                            <Label for="h" class="mb-1.5 block text-[13px] font-medium text-slate-700">H</Label>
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
                        <div class="sm:col-span-2 xl:col-span-2">
                            <Label for="n_plus_1" class="mb-2 flex items-center gap-2 text-[13px] font-medium text-slate-700">
                                <Users class="h-4 w-4 text-slate-400" />
                                Supérieur hiérarchique
                            </Label>
                            <ProfilSearchSelect
                                id="n_plus_1"
                                v-model="form.n_plus_1_id"
                                :profils="props.profils"
                                clear-option-label="Aucun supérieur"
                                input-class="h-11 rounded-xl border-gray-200 shadow-sm"
                            />
                            <p v-if="matriculeResponsable" class="mt-1.5 text-xs text-slate-500">Matricule du responsable : {{ matriculeResponsable }}</p>
                            <InputError :message="form.errors.n_plus_1_id" />
                        </div>
                        <div class="sm:col-span-2 xl:col-span-2">
                            <Label for="responsable_fonctionnel" class="mb-1.5 block text-[13px] font-medium text-slate-700">Responsable fonctionnel</Label>
                            <ProfilSearchSelect
                                id="responsable_fonctionnel"
                                v-model="form.responsable_fonctionnel_id"
                                :profils="props.profils"
                                clear-option-label="Aucun responsable fonctionnel"
                                input-class="h-11 rounded-xl border-gray-200 shadow-sm"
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
                        <div>
                            <Label for="motif_arrivee" class="mb-1.5 block text-[13px] font-medium text-slate-700">Motif d’entrée</Label>
                            <Input id="motif_arrivee" v-model="form.motif_arrivee" type="text" :class="inputClass" placeholder="Recrutement" />
                            <InputError :message="form.errors.motif_arrivee" />
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                        <FileText class="h-4 w-4 text-slate-500" />
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Contrat</h2>
                            <p class="text-xs text-slate-500">Contrat, période d’essai et ancienneté</p>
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
                            <Input id="duree_contrat" v-model="form.duree_contrat" type="text" :class="inputClass" placeholder="12 mois" />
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
                            <p v-if="form.type_contrat === 'CDD' || form.type_contrat === 'Stagiaire'" class="mt-1.5 text-xs text-slate-500">Obligatoire pour un CDD ou un stage.</p>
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
                            <p class="mt-1.5 text-xs text-slate-500">Par défaut, la date de création du profil.</p>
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
                            <Label for="date_debut_essai" class="mb-1.5 block text-[13px] font-medium text-slate-700">Début de période d’essai</Label>
                            <Input id="date_debut_essai" v-model="form.date_debut_essai" type="date" :class="inputClass" />
                            <InputError :message="form.errors.date_debut_essai" />
                        </div>
                        <div>
                            <Label for="date_fin_essai" class="mb-1.5 block text-[13px] font-medium text-slate-700">Fin de période d’essai</Label>
                            <Input id="date_fin_essai" v-model="form.date_fin_essai" type="date" :class="inputClass" />
                            <InputError :message="form.errors.date_fin_essai" />
                        </div>
                        <div>
                            <Label for="validation_essai" class="mb-1.5 block text-[13px] font-medium text-slate-700">Validation de l’essai</Label>
                            <select id="validation_essai" v-model="form.validation_essai" :class="selectClass">
                                <option value="">Non renseigné</option>
                                <option value="en_cours">En cours</option>
                                <option value="valide">Validé</option>
                                <option value="non_valide">Non validé</option>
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
                        <div class="sm:col-span-2 xl:col-span-3">
                            <Label class="mb-1.5 block text-[13px] font-medium text-slate-700">Ancienneté</Label>
                            <div :class="lectureClass">
                                {{ ancienneteCalculee || 'Calculée depuis la date d’embauche' }}
                            </div>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                        <Building2 class="h-4 w-4 text-slate-500" />
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Affectation</h2>
                            <p class="text-xs text-slate-500">Pays, ville, mode de travail et date d’affectation</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                        <div>
                            <Label for="pays" class="mb-1.5 block text-[13px] font-medium text-slate-700">Pays</Label>
                            <Input id="pays" v-model="form.pays" type="text" :class="inputClass" placeholder="Sénégal" />
                            <InputError :message="form.errors.pays" />
                        </div>
                        <div>
                            <Label for="ville" class="mb-1.5 block text-[13px] font-medium text-slate-700">Ville</Label>
                            <Input id="ville" v-model="form.ville" type="text" :class="inputClass" placeholder="Dakar" />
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
                            <Label for="date_derniere_affectation" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date de dernière affectation</Label>
                            <Input id="date_derniere_affectation" v-model="form.date_derniere_affectation" type="date" :class="inputClass" />
                            <InputError :message="form.errors.date_derniere_affectation" />
                        </div>
                    </div>
                </section>
                </div>

                <div v-if="voitDonneesSensibles" v-show="currentKey === 'remuneration'" class="flex flex-col gap-5">
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 sm:px-6">
                        <Wallet class="h-4 w-4 text-slate-500" />
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-tight text-slate-950">Rémunération d’embauche</h2>
                            <p class="text-xs text-slate-500">Première ligne d’historique. Laissez vide pour la saisir plus tard.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                        <div>
                            <Label for="remuneration_date_effet" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date d’effet</Label>
                            <Input id="remuneration_date_effet" v-model="form.remuneration_date_effet" type="date" :class="inputClass" />
                            <InputError :message="form.errors.remuneration_date_effet" />
                        </div>
                        <div>
                            <Label for="remuneration_date_decision" class="mb-1.5 block text-[13px] font-medium text-slate-700">Date de décision</Label>
                            <Input id="remuneration_date_decision" v-model="form.remuneration_date_decision" type="date" :class="inputClass" />
                            <InputError :message="form.errors.remuneration_date_decision" />
                        </div>
                        <div>
                            <Label for="remuneration_motif" class="mb-1.5 block text-[13px] font-medium text-slate-700">Motif</Label>
                            <select id="remuneration_motif" v-model="form.remuneration_motif" :class="selectClass">
                                <option value="embauche">Embauche</option>
                                <option value="augmentation">Augmentation annuelle</option>
                                <option value="promotion">Promotion</option>
                                <option value="revision">Révision salariale</option>
                            </select>
                            <InputError :message="form.errors.remuneration_motif" />
                        </div>
                        <div>
                            <Label for="remuneration_nouveau_brut" class="mb-1.5 block text-[13px] font-medium text-slate-700">Salaire brut</Label>
                            <Input id="remuneration_nouveau_brut" v-model="form.remuneration_nouveau_brut" type="number" min="0" step="1" :class="inputClass" placeholder="350000" />
                            <InputError :message="form.errors.remuneration_nouveau_brut" />
                        </div>
                        <div>
                            <Label for="remuneration_nouveau_net" class="mb-1.5 block text-[13px] font-medium text-slate-700">Salaire net</Label>
                            <Input id="remuneration_nouveau_net" v-model="form.remuneration_nouveau_net" type="number" min="0" step="1" :class="inputClass" placeholder="280000" />
                            <InputError :message="form.errors.remuneration_nouveau_net" />
                        </div>
                        <div class="sm:col-span-2 xl:col-span-3">
                            <Label for="remuneration_commentaire" class="mb-1.5 block text-[13px] font-medium text-slate-700">Commentaire</Label>
                            <Input id="remuneration_commentaire" v-model="form.remuneration_commentaire" type="text" :class="inputClass" />
                            <InputError :message="form.errors.remuneration_commentaire" />
                        </div>
                        <div class="sm:col-span-2 xl:col-span-3">
                            <Label for="remuneration_piece" class="mb-1.5 block text-[13px] font-medium text-slate-700">Pièce justificative</Label>
                            <input id="remuneration_piece" type="file" accept="image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" class="block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-800" @change="choisirFichier('remuneration_piece', $event)" />
                            <InputError :message="form.errors.remuneration_piece" />
                        </div>
                    </div>
                </section>
                </div>

                <div class="sticky bottom-4 z-10 flex flex-col-reverse gap-3 rounded-xl border border-slate-200 bg-white/95 p-3 shadow-[0_8px_24px_rgba(15,23,42,0.06)] backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-4">
                    <Button type="button" variant="outline" class="h-10 rounded-lg border-slate-200 text-slate-600" @click="router.visit('/profils')">
                        Annuler
                    </Button>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <Button v-if="currentIndex > 0" type="button" variant="outline" class="h-10 rounded-lg border-slate-200" @click="allerA(currentIndex - 1)">
                            <ArrowLeft class="mr-2 h-4 w-4" />
                            Précédent
                        </Button>
                        <Button v-if="!estDerniereEtape" type="button" class="h-10 rounded-lg bg-slate-900 px-5 text-white hover:bg-slate-800" @click="suivant">
                            Suivant
                            <ArrowRight class="ml-2 h-4 w-4" />
                        </Button>
                        <Button v-else type="submit" :disabled="form.processing" class="h-10 rounded-lg bg-red-700 px-6 text-white hover:bg-red-800">
                        <span v-if="form.processing">Création en cours…</span>
                        <span v-else class="flex items-center gap-2">
                            <User class="h-4 w-4" />
                            Créer le profil
                        </span>
                    </Button>
                    </div>
                </div>
            </form>
            </div>
        </div>
    </AppLayout>
</template>
