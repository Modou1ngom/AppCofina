<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import DataTable, { type Column } from '@/components/DataTable.vue';
import ListeFiltres from '@/components/ListeFiltres.vue';
import { getInitials } from '@/composables/useInitials';
import { computed } from 'vue';
import { Upload, Download, ShieldCheck, Plus, MoreHorizontal } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { ref } from 'vue';

import { useAppDialog } from '@/composables/useAppDialog';


const { confirmer: confirmerDialogue } = useAppDialog();

const page = usePage();
const peutGererPerformance = computed(() => {
    const auth = page.props.auth as { peutGererPerformance?: boolean } | undefined;

    return Boolean(auth?.peutGererPerformance);
});
const peutGererRemuneration = computed(() => {
    const auth = page.props.auth as { peutGererRemuneration?: boolean } | undefined;

    return Boolean(auth?.peutGererRemuneration);
});
const peutGererMouvements = computed(() => {
    const auth = page.props.auth as { peutGererMouvements?: boolean } | undefined;

    return Boolean(auth?.peutGererMouvements);
});
const peutDeleguerRemuneration = computed(() => {
    const auth = page.props.auth as { isResponsableRh?: boolean } | undefined;

    return Boolean(auth?.isResponsableRh);
});
const peutExporterRevueAcces = computed(() => {
    const auth = page.props.auth as { isExecuteurIt?: boolean } | undefined;

    return Boolean(auth?.isExecuteurIt);
});

interface Profil {
    id: number;
    matricule: string;
    prenom: string;
    nom: string;
    fonction?: string;
    departement?: string;
    email?: string;
    telephone?: string;
    site?: string;
    type_contrat: string;
    statut: string;
    pointage_statut?: string | null;
}

interface Props {
    profils: {
        data: Profil[];
        links?: any[];
        meta?: any;
        total?: number;
        current_page?: number;
        per_page?: number;
        last_page?: number;
    };
    departements?: Array<{ id: number; nom: string }>;
    agences?: Array<{ id: number; nom: string }>;
}

const props = defineProps<Props>();

// Filtres
const filtresOuverts = ref(typeof window !== 'undefined' && window.location.search.length > 1);
const filters = ref({
    statut: '',
    departement: '',
    fonction: '',
    site: '',
    type_contrat: '',
    search: '',
    alerte: '',
    categorie_rh: '',
    sexe: '',
    population_rh: '',
    office: '',
    nationalite_rh: '',
    contrat_rh: '',
    au: '',
});

const applyFilters = () => {
    const params = new URLSearchParams();
    Object.entries(filters.value).forEach(([key, value]) => {
        if (value) {
            params.set(key, value);
        }
    });
    params.set('page', '1');
    router.visit(`/profils?${params.toString()}`, { preserveScroll: true });
};

const exportQuery = () => {
    const params = new URLSearchParams();
    Object.entries(filters.value).forEach(([key, value]) => {
        if (value) {
            params.set(key, value);
        }
    });
    return params.toString();
};

const exportProfils = () => {
    window.location.href = `/profils/export?${exportQuery()}`;
};

const exportRevueAcces = () => {
    window.location.href = `/profils/revue-acces/export?${exportQuery()}`;
};

// Initialiser les filtres depuis l'URL
const initializeFilters = () => {
    const urlParams = new URLSearchParams(window.location.search);
    filters.value.statut = urlParams.get('statut') || '';
    filters.value.departement = urlParams.get('departement') || '';
    filters.value.fonction = urlParams.get('fonction') || '';
    filters.value.site = urlParams.get('site') || '';
    filters.value.type_contrat = urlParams.get('type_contrat') || '';
    filters.value.search = urlParams.get('search') || '';
    filters.value.alerte = urlParams.get('alerte') || '';
    filters.value.categorie_rh = urlParams.get('categorie_rh') || '';
    filters.value.sexe = urlParams.get('sexe') || '';
    filters.value.population_rh = urlParams.get('population_rh') || '';
    filters.value.office = urlParams.get('office') || '';
    filters.value.nationalite_rh = urlParams.get('nationalite_rh') || '';
    filters.value.contrat_rh = urlParams.get('contrat_rh') || '';
    filters.value.au = urlParams.get('au') || '';
};

// Initialiser au chargement
initializeFilters();

const libellesAlerte: Record<string, string> = {
    cdd: 'CDD arrivant à échéance sous 30 jours',
    essai: 'Périodes d\'essai à confirmer',
    incomplet: 'Profils incomplets ou documents manquants',
    enrolement: 'Enrôlements en cours',
    departs: 'Départs prévus',
};

const libelleSnapshot = (libelle: string) => {
    if (!filters.value.au) {
        return libelle;
    }

    const [annee, mois, jour] = filters.value.au.split('-');
    if (!annee || !mois || !jour) {
        return libelle;
    }

    return `${libelle} au ${jour}/${mois}/${annee}`;
};

const libelleFiltreTableau = computed(() => {
    if (filters.value.alerte) {
        return libellesAlerte[filters.value.alerte] || 'Filtre du tableau de bord';
    }
    if (filters.value.population_rh || filters.value.office) {
        const base = filters.value.population_rh && filters.value.population_rh !== 'tous'
            ? filters.value.population_rh
            : 'Front / Back Office';
        if (filters.value.office === 'front') {
            return libelleSnapshot(`${base} — Front Office`);
        }
        if (filters.value.office === 'back') {
            return libelleSnapshot(`${base} — Back Office`);
        }
        return libelleSnapshot(base);
    }
    if (filters.value.nationalite_rh) {
        return libelleSnapshot(
            filters.value.nationalite_rh === 'tous'
                ? 'Nationalité (CDI+CDD)'
                : `Nationalité — ${filters.value.nationalite_rh}`,
        );
    }
    if (filters.value.contrat_rh) {
        return libelleSnapshot(`Contrat — ${filters.value.contrat_rh}`);
    }
    const categorie = filters.value.categorie_rh || 'Effectif actif';
    if (filters.value.sexe === 'f') {
        return libelleSnapshot(`${categorie} — Femmes`);
    }
    if (filters.value.sexe === 'h') {
        return libelleSnapshot(`${categorie} — Hommes`);
    }
    if (filters.value.sexe === 'nr') {
        return libelleSnapshot(`${categorie} — Genre non renseigné`);
    }
    if (filters.value.categorie_rh) {
        return libelleSnapshot(categorie);
    }
    if (filters.value.au) {
        return libelleSnapshot('Effectif');
    }
    return '';
});

const retirerAlerte = () => {
    filters.value.alerte = '';
    filters.value.categorie_rh = '';
    filters.value.sexe = '';
    filters.value.population_rh = '';
    filters.value.office = '';
    filters.value.nationalite_rh = '';
    filters.value.contrat_rh = '';
    filters.value.au = '';
    applyFilters();
};

const currentPage = computed(() => props.profils.current_page || props.profils.meta?.current_page || 1);
const totalItems = computed(() => props.profils.total || props.profils.meta?.total || 0);
const perPage = computed(() => props.profils.per_page || props.profils.meta?.per_page || 15);

const handlePageChange = (page: number) => {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('page', page.toString());
    if (perPage.value) {
        urlParams.set('per_page', perPage.value.toString());
    }
    const newUrl = `/profils?${urlParams.toString()}`;
    router.get(newUrl, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['profils'],
        replace: false,
    });
};

const handleItemsPerPageChange = (items: number) => {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('per_page', items.toString());
    urlParams.set('page', '1');
    const newUrl = `/profils?${urlParams.toString()}`;
    router.get(newUrl, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['profils'],
        replace: false,
    });
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profils',
        href: '#',
    },
];

const deleteProfil = async (id: number) => {
    if (await confirmerDialogue('Êtes-vous sûr de vouloir supprimer ce profil ?')) {
        router.delete(`/profils/${id}`);
    }
};

const champClass = 'flex h-10 w-full rounded-lg border border-[#E6EAF2] bg-[#F8FAFC] px-3 text-sm text-[#0F172A] outline-none transition-colors focus:border-[#93C5FD] focus:bg-white focus:ring-2 focus:ring-[#2563EB]/15';

const teinte = (nom: string) => {
    const teintes = [
        'bg-[#EFF6FF] text-[#1D4ED8]',
        'bg-[#F5F3FF] text-[#6D28D9]',
        'bg-[#ECFDF5] text-[#047857]',
        'bg-[#FFF7ED] text-[#C2410C]',
        'bg-[#FDF2F8] text-[#BE185D]',
    ];
    const somme = [...nom].reduce((total, lettre) => total + lettre.charCodeAt(0), 0);
    return teintes[somme % teintes.length];
};

const boutonSecondaire = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-sm font-medium text-[#475569] transition-colors hover:bg-white hover:text-[#0F172A]';

const getStatusBadge = (profil: { statut: string; pointage_statut?: string | null }) => {
    if (profil.pointage_statut === 'en_attente') {
        return 'bg-amber-50 text-amber-700';
    }
    if (profil.statut === 'actif') {
        return 'bg-emerald-50 text-emerald-700';
    }
    return 'bg-slate-100 text-slate-600';
};

const getStatusLabel = (profil: { statut: string; pointage_statut?: string | null }) => {
    if (profil.pointage_statut === 'en_attente') {
        return 'En attente de pointage';
    }
    return profil.statut === 'actif' ? 'Actif' : 'Inactif';
};

const columns: Column[] = [
    {
        key: 'name',
        title: 'Collaborateur',
        sortable: true,
    },
    {
        key: 'matricule',
        title: 'Matricule',
        sortable: true,
    },
    {
        key: 'email',
        title: 'E-mail',
    },
    {
        key: 'site',
        title: 'Site',
    },
    {
        key: 'statut',
        title: 'Statut',
    },
    {
        key: 'actions',
        title: '',
    },
];

const tableData = computed(() => {
    const profilsData = props.profils.data || props.profils;
    const profilsArray = Array.isArray(profilsData) ? profilsData : [];
    return profilsArray.map(profil => ({
        id: profil.id,
        name: `${profil.prenom} ${profil.nom}`,
        matricule: profil.matricule,
        email: profil.email || '—',
        fonction: profil.fonction || '—',
        departement: profil.departement || '',
        site: profil.site || '—',
        statut: profil.statut,
        pointage_statut: profil.pointage_statut,
        profil: profil,
    }));
});
</script>

<template>
    <Head title="Profils" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-[calc(100vh-4.5rem)] flex-col gap-5 bg-[#F4F6FB] px-4 py-6 sm:px-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-[1.75rem] font-bold tracking-tight text-[#0F172A]">Collaborateurs</h1>
                    <p class="mt-1 text-sm text-[#64748B]">Recherchez un profil, puis ouvrez sa fiche.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2]">
                        {{ totalItems }} profil{{ totalItems > 1 ? 's' : '' }}
                    </p>
                    <Link href="/profils/create" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#9F1239] px-3.5 text-sm font-semibold text-white hover:bg-[#881337]">
                        <Plus class="h-4 w-4" />
                        Créer un profil
                    </Link>
                </div>
            </div>
            <div class="flex flex-wrap gap-1">
                <button type="button" :class="boutonSecondaire" @click="exportProfils">
                    <Download class="h-4 w-4" />
                    Exporter
                </button>
                <button
                    v-if="peutExporterRevueAcces"
                    type="button"
                    :class="boutonSecondaire"
                    title="Extrait matricule, identité, contrat, départ et e-mail pour la revue des accès"
                    @click="exportRevueAcces"
                >
                    <ShieldCheck class="h-4 w-4" />
                    Revue des accès
                </button>
                <button type="button" :class="boutonSecondaire" @click="router.visit('/profils/import')">
                    <Upload class="h-4 w-4" />
                    Importer
                </button>
                <button
                    v-if="peutGererRemuneration"
                    type="button"
                    :class="boutonSecondaire"
                    @click="router.visit('/profils/remunerations/import')"
                >
                    <Upload class="h-4 w-4" />
                    Salaires
                </button>
                <button
                    v-if="peutGererPerformance"
                    type="button"
                    :class="boutonSecondaire"
                    @click="router.visit('/profils/performances/import')"
                >
                    <Upload class="h-4 w-4" />
                    Performance
                </button>
                <Link
                    v-if="peutDeleguerRemuneration"
                    href="/profils/delegation-remuneration"
                    :class="boutonSecondaire"
                >
                    Délégations RH
                </Link>
                <Link v-if="peutGererMouvements" href="/profils/mouvements" :class="boutonSecondaire">
                    Mouvements
                </Link>
                <Link v-if="peutGererMouvements" href="/profils/parcours" :class="boutonSecondaire">
                    Parcours
                </Link>
            </div>

            <p v-if="libelleFiltreTableau" class="flex flex-wrap items-center gap-3 text-[13px] leading-5 text-[#475569]">
                <span>Liste filtrée : {{ libelleFiltreTableau }}</span>
                <button type="button" class="font-medium text-[#1D4ED8] underline-offset-2 hover:underline" @click="retirerAlerte">
                    Retirer le filtre
                </button>
            </p>

            <ListeFiltres v-model="filtresOuverts">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Statut</label>
                        <select v-model="filters.statut" :class="champClass">
                            <option value="">Tous les statuts</option>
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Département</label>
                        <select v-model="filters.departement" :class="champClass">
                            <option value="">Tous les départements</option>
                            <option v-for="dept in props.departements || []" :key="dept.id" :value="dept.id">{{ dept.nom }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Service / Agence</label>
                        <select v-model="filters.site" :class="champClass">
                            <option value="">Tous les sites</option>
                            <option v-for="agence in props.agences || []" :key="agence.id" :value="agence.id">{{ agence.nom }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Fonction</label>
                        <Input v-model="filters.fonction" type="text" placeholder="Rechercher une fonction" class="h-10 rounded-lg border-[#E6EAF2] bg-[#F8FAFC] shadow-none focus-visible:border-[#93C5FD] focus-visible:ring-[#2563EB]/15" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Type de contrat</label>
                        <select v-model="filters.type_contrat" :class="champClass">
                            <option value="">Tous les types</option>
                            <option value="CDI">CDI</option>
                            <option value="CDD">CDD</option>
                            <option value="Stagiaire">Stagiaire</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Recherche</label>
                        <Input v-model="filters.search" type="text" placeholder="Prénom, nom, matricule ou e-mail" class="h-10 rounded-lg border-[#E6EAF2] bg-[#F8FAFC] shadow-none focus-visible:border-[#93C5FD] focus-visible:ring-[#2563EB]/15" @keyup.enter="applyFilters" />
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="inline-flex h-10 items-center rounded-lg bg-[#9F1239] px-4 text-sm font-semibold text-white hover:bg-[#881337]" @click="applyFilters">
                        Appliquer les filtres
                    </button>
                    <button type="button" class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]" @click="() => { filters.statut = ''; filters.departement = ''; filters.fonction = ''; filters.site = ''; filters.type_contrat = ''; filters.search = ''; applyFilters(); }">
                        Réinitialiser
                    </button>
                </div>
            </ListeFiltres>

            <DataTable
                :headers="columns"
                :items="tableData"
                :current-page="currentPage"
                :items-per-page="perPage"
                :total-items="totalItems"
                :show-select="false"
                :selectable="false"
                @page-change="handlePageChange"
                @items-per-page-change="handleItemsPerPageChange"
            >
                <template #item.name="{ item }">
                    <Link :href="`/profils/${item.id}`" class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-sm font-semibold" :class="teinte(item.name)">
                            {{ getInitials(item.name) }}
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-[#0F172A]">{{ item.name }}</span>
                            <span class="block truncate text-xs text-[#64748B]">{{ item.fonction }}</span>
                        </span>
                    </Link>
                </template>

                <template #item.matricule="{ item }">
                    <span class="text-sm text-slate-700">{{ item.matricule }}</span>
                </template>

                <template #item.site="{ item }">
                    <span class="block text-sm text-slate-700">{{ item.site }}</span>
                    <span v-if="item.departement" class="block text-xs text-[#64748B]">{{ item.departement }}</span>
                </template>

                <template #item.statut="{ item }">
                    <span
                        :class="[
                            'rounded-full px-3 py-1 text-xs font-medium',
                            getStatusBadge(item),
                        ]"
                    >
                        {{ getStatusLabel(item) }}
                    </span>
                </template>

                <template #item.actions="{ item }">
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#0F172A]" title="Actions">
                                <MoreHorizontal class="h-4 w-4" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-52">
                            <DropdownMenuItem @click="router.visit(`/profils/${item.id}`)">Voir la fiche</DropdownMenuItem>
                            <DropdownMenuItem @click="router.visit(`/profils/${item.id}/edit`)">Modifier</DropdownMenuItem>
                            <DropdownMenuItem v-if="peutGererMouvements && item.statut === 'actif'" @click="router.visit(`/profils/mouvements/changement-poste?profil_id=${item.id}`)">Changement de poste</DropdownMenuItem>
                            <DropdownMenuItem v-if="peutGererMouvements && item.statut === 'actif'" @click="router.visit(`/profils/mouvements/depart?profil_id=${item.id}`)">Déclarer un départ</DropdownMenuItem>
                            <DropdownMenuItem variant="destructive" @click="deleteProfil(item.id)">Supprimer</DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>

