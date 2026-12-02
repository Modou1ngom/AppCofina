<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Input } from '@/components/ui/input';
import DataTable, { type Column } from '@/components/DataTable.vue';
import { getInitials } from '@/composables/useInitials';
import { computed, ref } from 'vue';
import { ArrowLeftRight, Download, Filter, Upload, UserMinus, UserPlus } from 'lucide-vue-next';

interface MouvementRow {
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
    profil: {
        id: number;
        nom: string;
        prenom: string;
        matricule: string;
        statut: string;
    } | null;
    createur: string | null;
}

interface Props {
    mouvements: {
        data: MouvementRow[];
        total?: number;
        current_page?: number;
        per_page?: number;
        last_page?: number;
        meta?: { total?: number; current_page?: number; per_page?: number };
    };
    types: { value: string; label: string }[];
    filters: { type: string; search: string; date_debut: string; date_fin: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Enrôlement staff', href: '/profils' },
    { title: 'Mouvements RH', href: '/profils/mouvements' },
];

const filters = ref({
    type: props.filters.type || '',
    search: props.filters.search || '',
    date_debut: props.filters.date_debut || '',
    date_fin: props.filters.date_fin || '',
});
const exportMessage = ref('');

const currentPage = computed(() => props.mouvements.current_page || props.mouvements.meta?.current_page || 1);
const totalItems = computed(() => props.mouvements.total || props.mouvements.meta?.total || 0);
const perPage = computed(() => props.mouvements.per_page || props.mouvements.meta?.per_page || 15);

const filterParams = () => {
    const params = new URLSearchParams();
    if (filters.value.type) {
        params.set('type', filters.value.type);
    }
    if (filters.value.date_debut) {
        params.set('date_debut', filters.value.date_debut);
    }
    if (filters.value.date_fin) {
        params.set('date_fin', filters.value.date_fin);
    }
    if (filters.value.search) {
        params.set('search', filters.value.search);
    }

    return params;
};

const applyFilters = () => {
    exportMessage.value = '';
    const params = filterParams();
    params.set('page', '1');
    router.visit(`/profils/mouvements?${params.toString()}`, { preserveScroll: true });
};

const exportMouvements = () => {
    exportMessage.value = '';
    if (filters.value.type !== 'arrivee' && filters.value.type !== 'depart') {
        exportMessage.value = 'Choisissez Arrivée ou Départ avant d’exporter.';
        return;
    }
    if (!filters.value.date_debut || !filters.value.date_fin) {
        exportMessage.value = 'Indiquez la période : date de début et date de fin.';
        return;
    }
    if (filters.value.date_fin < filters.value.date_debut) {
        exportMessage.value = 'La date de fin doit être au moins égale à la date de début.';
        return;
    }

    window.location.href = `/profils/mouvements/export?${filterParams().toString()}`;
};

const handlePageChange = (page: number) => {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('page', page.toString());
    router.get(`/profils/mouvements?${urlParams.toString()}`, {}, { preserveState: true, preserveScroll: true });
};

const handleItemsPerPageChange = (items: number) => {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('per_page', items.toString());
    urlParams.set('page', '1');
    router.get(`/profils/mouvements?${urlParams.toString()}`, {}, { preserveState: true, preserveScroll: true });
};

const typeBadge = (type: string) => {
    if (type === 'arrivee') {
        return 'bg-[#ECFDF5] text-[#047857]';
    }
    if (type === 'depart') {
        return 'bg-[#FEF2F2] text-[#B91C1C]';
    }
    return 'bg-[#EFF6FF] text-[#1D4ED8]';
};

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

const transition = (avant: string | null, apres: string | null) => {
    const depart = avant?.trim() || '';
    const arrivee = apres?.trim() || '';
    if (!depart && !arrivee) {
        return '';
    }
    if (!depart || depart === arrivee) {
        return arrivee || depart;
    }
    if (!arrivee) {
        return depart;
    }
    return `${depart} → ${arrivee}`;
};

const champClass = 'flex h-10 w-full rounded-lg border border-[#E6EAF2] bg-[#F8FAFC] px-3 text-sm text-[#0F172A] outline-none transition-colors focus:border-[#93C5FD] focus:bg-white focus:ring-2 focus:ring-[#2563EB]/15';

const formatDate = (value: string | null) => {
    if (!value) {
        return '—';
    }
    const [y, m, d] = value.split('-');
    return d && m && y ? `${d}/${m}/${y}` : value;
};

const columns: Column[] = [
    { key: 'date_effet', title: 'Date' },
    { key: 'collaborateur', title: 'Collaborateur' },
    { key: 'type_label', title: 'Mouvement' },
    { key: 'detail', title: 'Détail' },
    { key: 'motif', title: 'Motif' },
];

const tableData = computed(() =>
    (props.mouvements.data || []).map((item) => ({
        ...item,
        collaborateur: item.profil ? `${item.profil.prenom} ${item.profil.nom}` : '—',
        detail: transition(item.fonction_avant, item.fonction_apres) || '—',
        departement: transition(item.departement_avant, item.departement_apres),
    })),
);
</script>

<template>
    <Head title="Mouvements RH" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-[calc(100vh-4.5rem)] flex-col gap-5 bg-[#F4F6FB] px-4 py-6 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-[1.75rem] font-bold tracking-tight text-[#0F172A]">Arrivées, départs et changements de poste</h1>
                    <p class="mt-1 text-sm text-[#64748B]">Historique des mouvements du personnel.</p>
                </div>
                <p class="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2]">
                    {{ totalItems }} mouvement{{ totalItems > 1 ? 's' : '' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link href="/profils/create" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#ECFDF5] px-3 text-sm font-semibold text-[#047857] ring-1 ring-[#A7F3D0] hover:bg-[#D1FAE5]">
                    <UserPlus class="h-4 w-4" />
                    Arrivée
                </Link>
                <Link href="/profils/mouvements/changement-poste" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#EFF6FF] px-3 text-sm font-semibold text-[#1D4ED8] ring-1 ring-[#BFDBFE] hover:bg-[#DBEAFE]">
                    <ArrowLeftRight class="h-4 w-4" />
                    Changement de poste
                </Link>
                <Link href="/profils/mouvements/depart" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#FEF2F2] px-3 text-sm font-semibold text-[#B91C1C] ring-1 ring-[#FECACA] hover:bg-[#FEE2E2]">
                    <UserMinus class="h-4 w-4" />
                    Départ
                </Link>
                <Link href="/profils/mouvements/import" class="inline-flex h-10 items-center gap-2 rounded-lg bg-white px-3 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2] hover:bg-[#F8FAFC]">
                    <Upload class="h-4 w-4" />
                    Importer
                </Link>
            </div>

            <section class="rounded-2xl border border-[#E6EAF2] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                <div class="mb-3 flex items-center gap-2">
                    <Filter class="h-4 w-4 text-[#94A3B8]" />
                    <h2 class="text-sm font-semibold text-[#0F172A]">Filtres</h2>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Type</label>
                        <select v-model="filters.type" :class="champClass">
                            <option value="">Tous</option>
                            <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Du</label>
                        <Input v-model="filters.date_debut" type="date" class="h-10 rounded-lg border-[#E6EAF2] bg-[#F8FAFC] shadow-none focus-visible:border-[#93C5FD] focus-visible:ring-[#2563EB]/15" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Au</label>
                        <Input v-model="filters.date_fin" type="date" class="h-10 rounded-lg border-[#E6EAF2] bg-[#F8FAFC] shadow-none focus-visible:border-[#93C5FD] focus-visible:ring-[#2563EB]/15" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Recherche</label>
                        <Input
                            v-model="filters.search"
                            type="text"
                            placeholder="Nom, prénom, matricule"
                            class="h-10 rounded-lg border-[#E6EAF2] bg-[#F8FAFC] shadow-none focus-visible:border-[#93C5FD] focus-visible:ring-[#2563EB]/15"
                            @keyup.enter="applyFilters"
                        />
                    </div>
                </div>
                <p v-if="exportMessage" class="mt-3 text-sm text-[#B91C1C]">{{ exportMessage }}</p>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="button" class="inline-flex h-10 items-center rounded-lg bg-[#2563EB] px-4 text-sm font-semibold text-white hover:bg-[#1D4ED8]" @click="applyFilters">
                        Appliquer
                    </button>
                    <button type="button" class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]" @click="() => { filters.type = ''; filters.search = ''; filters.date_debut = ''; filters.date_fin = ''; exportMessage = ''; applyFilters(); }">
                        Réinitialiser
                    </button>
                    <button type="button" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]" @click="exportMouvements">
                        <Download class="h-4 w-4" />
                        Exporter
                    </button>
                </div>
            </section>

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
                <template #item.date_effet="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ formatDate(item.date_effet) }}</span>
                </template>
                <template #item.collaborateur="{ item }">
                    <Link v-if="item.profil" :href="`/profils/${item.profil.id}`" class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-sm font-semibold" :class="teinte(item.collaborateur)">
                            {{ getInitials(item.collaborateur) }}
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-[#0F172A]">{{ item.collaborateur }}</span>
                            <span class="block text-xs text-[#64748B]">{{ item.profil.matricule }}</span>
                        </span>
                    </Link>
                    <span v-else class="text-sm text-[#64748B]">{{ item.collaborateur }}</span>
                </template>
                <template #item.type_label="{ item }">
                    <span :class="['inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold', typeBadge(item.type)]">
                        {{ item.type_label }}
                    </span>
                </template>
                <template #item.detail="{ item }">
                    <p class="text-sm text-[#0F172A]">{{ item.detail }}</p>
                    <p v-if="item.departement" class="mt-0.5 text-xs text-[#64748B]">{{ item.departement }}</p>
                </template>
                <template #item.motif="{ item }">
                    <span class="text-sm text-[#475569]">{{ item.motif || '—' }}</span>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
