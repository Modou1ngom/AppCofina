<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import DataTable, { type Column } from '@/components/DataTable.vue';
import { ChevronRight, Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Direction {
    id: number;
    nom: string;
    description?: string | null;
    actif: boolean;
    departements_count?: number;
    responsable?: { prenom: string; nom: string; matricule: string } | null;
}

interface DirectionCarte {
    id: number;
    nom: string;
    href: string;
    responsable: string;
    departements: number;
}

interface Rattache {
    id: number;
    nom: string;
    fonction: string | null;
    href: string;
}

interface DepartementDirect {
    id: number;
    nom: string;
    href: string;
    responsable: string;
}

interface DirectionGenerale {
    nom: string;
    responsable: string;
    responsable_id: number | null;
    directions_count: number;
    departements_count: number;
    rattaches_count: number;
    rattaches: Rattache[];
    directions: DirectionCarte[];
    departements: DepartementDirect[];
}

interface Props {
    directions: {
        data: Direction[];
        meta?: { current_page?: number; per_page?: number; total?: number };
        current_page?: number;
        per_page?: number;
        total?: number;
    };
    peutGerer?: boolean;
    directionGenerale?: DirectionGenerale | null;
}

const props = withDefaults(defineProps<Props>(), {
    peutGerer: false,
    directionGenerale: null,
});

const currentPage = computed(() => props.directions.current_page || props.directions.meta?.current_page || 1);
const totalItems = computed(() => props.directions.total || props.directions.meta?.total || 0);
const perPage = computed(() => props.directions.per_page || props.directions.meta?.per_page || 5);

const visiter = (page: number, perPageValue = perPage.value) => {
    const params = new URLSearchParams(window.location.search);
    params.set('page', String(page));
    params.set('per_page', String(perPageValue));
    router.get(`/directions?${params.toString()}`, {}, { preserveScroll: true, preserveState: true, only: ['directions'] });
};

const columns = computed<Column[]>(() =>
    props.peutGerer
        ? [
              { key: 'nom', title: 'Direction', sortable: true },
              { key: 'responsable', title: 'Responsable' },
              { key: 'departements', title: 'Départements' },
              { key: 'description', title: 'Description' },
              { key: 'actif', title: 'Statut' },
              { key: 'actions', title: '' },
          ]
        : [
              { key: 'nom', title: 'Direction', sortable: true },
              { key: 'responsable', title: 'Responsable' },
              { key: 'departements', title: 'Départements' },
          ],
);

const tableData = computed(() => {
    const lignes = props.directions.data || props.directions;
    return (Array.isArray(lignes) ? lignes : []).map((direction) => ({
        id: direction.id,
        nom: direction.nom,
        responsable: direction.responsable ? `${direction.responsable.prenom} ${direction.responsable.nom}` : 'Non renseigné',
        departements: direction.departements_count ?? 0,
        description: direction.description || '—',
        actif: direction.actif,
    }));
});

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Directions', href: '/directions' }];

const supprimer = (id: number) => {
    if (confirm('Supprimer cette direction ? Les départements resteront, sans direction.')) {
        router.delete(`/directions/${id}`);
    }
};

const initiales = (nom: string) => {
    if (!nom || nom.startsWith('Non renseign')) {
        return '—';
    }
    return nom
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((mot) => mot[0]?.toUpperCase() ?? '')
        .join('');
};

const teinte = (nom: string) => {
    const teintes = [
        'bg-[#E8EEF5] text-[#0F2744]',
        'bg-[#FEE2E2] text-[#B91C1C]',
        'bg-[#DBEAFE] text-[#1D4ED8]',
        'bg-[#D1FAE5] text-[#047857]',
        'bg-[#FFEDD5] text-[#C2410C]',
    ];
    const somme = [...nom].reduce((total, lettre) => total + lettre.charCodeAt(0), 0);
    return teintes[somme % teintes.length];
};
</script>

<template>
    <Head title="Directions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div v-if="!peutGerer && directionGenerale" class="min-h-[calc(100vh-4.5rem)] bg-[#F7F8FA] p-4 md:p-8">
            <div class="mx-auto max-w-6xl">
                <h1 class="mb-8 text-center text-sm font-semibold uppercase tracking-[0.28em] text-[#94A3B8]">Organigramme Cofina</h1>

                <!-- Arbre : DG → Directions -->
                <div class="flex flex-col items-center">
                    <div class="w-full max-w-md rounded-lg border-2 border-[#0F2744] bg-white px-5 py-4 text-center shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#DC2626]">Direction Générale</p>
                        <p class="mt-1 text-lg font-bold text-[#0F2744]">{{ directionGenerale.nom }}</p>
                        <p class="mt-1 text-sm text-[#64748B]">{{ directionGenerale.responsable }}</p>
                    </div>

                    <template v-if="directionGenerale.directions.length">
                        <div class="h-8 w-px bg-[#94A3B8]" />
                        <div class="relative flex w-full max-w-4xl justify-center">
                            <div
                                v-if="directionGenerale.directions.length > 1"
                                class="absolute top-0 h-px bg-[#94A3B8]"
                                :style="{
                                    left: `${100 / (directionGenerale.directions.length * 2)}%`,
                                    right: `${100 / (directionGenerale.directions.length * 2)}%`,
                                }"
                            />
                            <div
                                class="grid w-full gap-4"
                                :style="{ gridTemplateColumns: `repeat(${directionGenerale.directions.length}, minmax(0, 1fr))` }"
                            >
                                <div v-for="carte in directionGenerale.directions" :key="carte.id" class="flex flex-col items-center">
                                    <div class="h-8 w-px bg-[#94A3B8]" />
                                    <Link
                                        :href="carte.href"
                                        class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-3 text-center transition hover:border-[#0F2744] hover:shadow-md"
                                    >
                                        <p class="text-[10px] font-semibold uppercase tracking-wider text-[#94A3B8]">Direction</p>
                                        <p class="mt-0.5 text-sm font-bold text-[#0F2744]">{{ carte.nom }}</p>
                                        <p class="mt-1 truncate text-xs text-[#64748B]">{{ carte.responsable }}</p>
                                        <p class="mt-2 text-[11px] font-medium tabular-nums text-[#94A3B8]">
                                            {{ carte.departements }} dépt{{ carte.departements > 1 ? 's' : '' }}
                                        </p>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Rattachements directs à la DG -->
                <div
                    v-if="directionGenerale.departements.length || directionGenerale.rattaches.length"
                    class="mx-auto mt-10 grid max-w-5xl gap-6 lg:grid-cols-2"
                >
                    <section v-if="directionGenerale.departements.length" class="rounded-lg border border-[#E2E8F0] bg-white">
                        <div class="border-b border-[#E2E8F0] px-4 py-3">
                            <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-[#0F2744]">
                                Départements directs
                                <span class="ml-1 font-semibold text-[#94A3B8]">({{ directionGenerale.departements_count }})</span>
                            </h2>
                        </div>
                        <ul class="divide-y divide-[#F1F5F9]">
                            <li v-for="departement in directionGenerale.departements" :key="departement.id">
                                <Link :href="departement.href" class="flex items-center justify-between gap-2 px-4 py-2.5 text-sm hover:bg-[#F8FAFC]">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-[#0F172A]">{{ departement.nom }}</span>
                                        <span
                                            v-if="departement.responsable && !departement.responsable.startsWith('Non renseign')"
                                            class="block truncate text-xs text-[#64748B]"
                                        >{{ departement.responsable }}</span>
                                    </span>
                                    <ChevronRight class="h-4 w-4 shrink-0 text-[#CBD5E1]" />
                                </Link>
                            </li>
                        </ul>
                    </section>

                    <section v-if="directionGenerale.rattaches.length" class="rounded-lg border border-[#E2E8F0] bg-white">
                        <div class="border-b border-[#E2E8F0] px-4 py-3">
                            <h2 class="text-xs font-bold uppercase tracking-[0.16em] text-[#0F2744]">
                                Rattachés directs
                                <span class="ml-1 font-semibold text-[#94A3B8]">({{ directionGenerale.rattaches_count }})</span>
                            </h2>
                        </div>
                        <ul class="divide-y divide-[#F1F5F9]">
                            <li v-for="personne in directionGenerale.rattaches" :key="personne.id">
                                <Link :href="personne.href" class="flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-[#F8FAFC]">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-[10px] font-semibold" :class="teinte(personne.nom)">
                                        {{ initiales(personne.nom) }}
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium text-[#0F172A]">{{ personne.nom }}</span>
                                        <span class="block truncate text-xs text-[#64748B]">{{ personne.fonction || '—' }}</span>
                                    </span>
                                    <ChevronRight class="h-4 w-4 shrink-0 text-[#CBD5E1]" />
                                </Link>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>

        <div v-else class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">Directions</h1>
                <Link v-if="peutGerer" href="/directions/create">
                    <Button>Nouvelle direction</Button>
                </Link>
            </div>

            <DataTable
                :headers="columns"
                :items="tableData"
                :current-page="currentPage"
                :items-per-page="perPage"
                :total-items="totalItems"
                :show-select="peutGerer"
                :selectable="peutGerer"
                @page-change="visiter"
                @items-per-page-change="(items: number) => visiter(1, items)"
            >
                <template #item.nom="{ item }">
                    <Link :href="`/directions/${item.id}`" class="font-medium text-gray-900 hover:text-[#1D4ED8]">{{ item.nom }}</Link>
                </template>
                <template #item.actif="{ item }">
                    <span class="rounded-full px-3 py-1 text-xs font-medium" :class="item.actif ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700'">
                        {{ item.actif ? 'Actif' : 'Inactif' }}
                    </span>
                </template>
                <template #item.actions="{ item }">
                    <div class="flex items-center gap-1">
                        <Link :href="`/directions/${item.id}`" class="rounded-md p-2 text-gray-600 hover:bg-gray-100" title="Voir">
                            <Eye class="h-5 w-5" />
                        </Link>
                        <template v-if="peutGerer">
                            <Link :href="`/directions/${item.id}/edit`" class="rounded-md p-2 text-gray-600 hover:bg-gray-100" title="Modifier">
                                <Pencil class="h-5 w-5" />
                            </Link>
                            <button type="button" class="rounded-md p-2 text-red-600 hover:bg-red-50" title="Supprimer" @click="supprimer(item.id)">
                                <Trash2 class="h-5 w-5" />
                            </button>
                        </template>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
