<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Download, Upload } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Input } from '@/components/ui/input';
import DataTable, { type Column } from '@/components/DataTable.vue';
import ListeFiltres from '@/components/ListeFiltres.vue';

interface ParcoursRow {
    id: number;
    numero: number | null;
    matricule: string;
    prenom: string;
    nom: string;
    poste_actuel: string | null;
    departement: string | null;
    date_debut: string | null;
    date_fin: string | null;
    poste_1: string | null;
    debut_1: string | null;
    fin_1: string | null;
    poste_2: string | null;
    debut_2: string | null;
    fin_2: string | null;
    poste_3: string | null;
    debut_3: string | null;
    fin_3: string | null;
    poste_4: string | null;
    debut_4: string | null;
    fin_4: string | null;
    poste_5: string | null;
    debut_5: string | null;
    fin_5: string | null;
    poste_6: string | null;
    debut_6: string | null;
    fin_6: string | null;
}

interface Props {
    parcours: {
        data: ParcoursRow[];
        total?: number;
        current_page?: number;
        per_page?: number;
        last_page?: number;
        meta?: { total?: number; current_page?: number; per_page?: number };
    };
    filters: { search: string };
}

const props = defineProps<Props>();
const page = usePage<{ flash?: { success?: string | null; import_erreurs?: string[] } }>();
const succes = computed(() => page.props.flash?.success ?? null);
const erreurs = computed(() => page.props.flash?.import_erreurs ?? []);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Liste des collaborateurs', href: '/profils' },
    { title: 'Parcours', href: '/profils/parcours' },
];

const filtresOuverts = ref(typeof window !== 'undefined' && window.location.search.length > 1);
const recherche = ref(props.filters.search || '');
const currentPage = computed(() => props.parcours.current_page || props.parcours.meta?.current_page || 1);
const totalItems = computed(() => props.parcours.total || props.parcours.meta?.total || 0);
const perPage = computed(() => props.parcours.per_page || props.parcours.meta?.per_page || 15);

const appliquer = () => {
    const params = new URLSearchParams();
    if (recherche.value.trim()) {
        params.set('search', recherche.value.trim());
    }
    params.set('page', '1');
    router.visit(`/profils/parcours?${params.toString()}`, { preserveScroll: true });
};

const exporter = () => {
    const params = new URLSearchParams();
    if (recherche.value.trim()) {
        params.set('search', recherche.value.trim());
    }
    const suffixe = params.toString();
    window.location.href = suffixe ? `/profils/parcours/export?${suffixe}` : '/profils/parcours/export';
};

const handlePageChange = (pageNumber: number) => {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('page', pageNumber.toString());
    router.get(`/profils/parcours?${urlParams.toString()}`, {}, { preserveState: true, preserveScroll: true });
};

const handleItemsPerPageChange = (items: number) => {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('per_page', items.toString());
    urlParams.set('page', '1');
    router.get(`/profils/parcours?${urlParams.toString()}`, {}, { preserveState: true, preserveScroll: true });
};

const vide = (valeur: string | null | undefined) => valeur?.trim() || '—';

const columns: Column[] = [
    { key: 'numero', title: 'N°' },
    { key: 'matricule', title: 'Matricule' },
    { key: 'prenom', title: 'Prénom' },
    { key: 'nom', title: 'Nom' },
    { key: 'poste_actuel', title: 'Poste actuel' },
    { key: 'departement', title: 'Département' },
    { key: 'date_debut', title: 'Date début' },
    { key: 'date_fin', title: 'Date fin' },
    ...[1, 2, 3, 4, 5, 6].flatMap((rang) => [
        { key: `poste_${rang}`, title: `Poste antérieur ${rang}` },
        { key: `debut_${rang}`, title: `Date début ${rang}` },
        { key: `fin_${rang}`, title: `Date fin ${rang}` },
    ]),
];
</script>

<template>
    <Head title="Parcours des collaborateurs" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-[calc(100vh-4.5rem)] flex-col gap-5 bg-[#F4F6FB] px-4 py-6 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-[1.75rem] font-bold tracking-tight text-[#0F172A]">Parcours des collaborateurs</h1>
                    <p class="mt-1 text-sm text-[#64748B]">Poste actuel et postes antérieurs, rattachés par matricule.</p>
                </div>
                <p class="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2]">
                    {{ totalItems }} parcours
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="inline-flex h-10 items-center gap-2 rounded-lg bg-white px-3 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2] hover:bg-[#F8FAFC]" @click="exporter">
                    <Download class="h-4 w-4" />
                    Exporter
                </button>
                <Link href="/profils/parcours/import" class="inline-flex h-10 items-center gap-2 rounded-lg bg-white px-3 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2] hover:bg-[#F8FAFC]">
                    <Upload class="h-4 w-4" />
                    Importer
                </Link>
            </div>

            <p v-if="succes" class="rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm text-[#166534]">{{ succes }}</p>
            <ul v-if="erreurs.length" class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-sm text-[#92400E]">
                <li v-for="erreur in erreurs.slice(0, 12)" :key="erreur">{{ erreur }}</li>
                <li v-if="erreurs.length > 12">… et {{ erreurs.length - 12 }} autre(s)</li>
            </ul>

            <ListeFiltres v-model="filtresOuverts">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-[13px] font-medium text-[#475569]">Recherche</label>
                        <Input
                            v-model="recherche"
                            type="text"
                            placeholder="Nom, prénom, matricule"
                            class="h-10 rounded-lg border-[#E6EAF2] bg-[#F8FAFC] shadow-none focus-visible:border-[#93C5FD] focus-visible:ring-[#2563EB]/15"
                            @keyup.enter="appliquer"
                        />
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="button" class="inline-flex h-10 items-center rounded-lg bg-[#9F1239] px-4 text-sm font-semibold text-white hover:bg-[#881337]" @click="appliquer">
                        Appliquer
                    </button>
                    <button type="button" class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-medium text-[#475569] hover:bg-[#F8FAFC]" @click="() => { recherche = ''; appliquer(); }">
                        Réinitialiser
                    </button>
                </div>
            </ListeFiltres>

            <DataTable
                :headers="columns"
                :items="parcours.data"
                :current-page="currentPage"
                :items-per-page="perPage"
                :total-items="totalItems"
                :show-select="false"
                :selectable="false"
                @page-change="handlePageChange"
                @items-per-page-change="handleItemsPerPageChange"
            >
                <template #item.numero="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#475569]">{{ item.numero }}</span>
                </template>
                <template #item.matricule="{ item }">
                    <Link :href="`/profils/${item.id}`" class="whitespace-nowrap text-sm font-semibold text-[#1D4ED8] hover:underline">{{ item.matricule }}</Link>
                </template>
                <template #item.prenom="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ item.prenom }}</span>
                </template>
                <template #item.nom="{ item }">
                    <span class="whitespace-nowrap text-sm font-medium text-[#0F172A]">{{ item.nom }}</span>
                </template>
                <template #item.poste_actuel="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item.poste_actuel) }}</span>
                </template>
                <template #item.departement="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item.departement) }}</span>
                </template>
                <template #item.date_debut="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item.date_debut) }}</span>
                </template>
                <template #item.date_fin="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item.date_fin) }}</span>
                </template>
                <template v-for="rang in [1, 2, 3, 4, 5, 6]" :key="`poste-${rang}`" #[`item.poste_${rang}`]="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item[`poste_${rang}`]) }}</span>
                </template>
                <template v-for="rang in [1, 2, 3, 4, 5, 6]" :key="`debut-${rang}`" #[`item.debut_${rang}`]="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item[`debut_${rang}`]) }}</span>
                </template>
                <template v-for="rang in [1, 2, 3, 4, 5, 6]" :key="`fin-${rang}`" #[`item.fin_${rang}`]="{ item }">
                    <span class="whitespace-nowrap text-sm text-[#0F172A]">{{ vide(item[`fin_${rang}`]) }}</span>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
