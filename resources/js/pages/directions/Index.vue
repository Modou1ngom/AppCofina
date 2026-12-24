<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import DataTable, { type Column } from '@/components/DataTable.vue';
import { Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

import { useAppDialog } from '@/composables/useAppDialog';


const { confirmer: confirmerDialogue } = useAppDialog();

interface Direction {
    id: number;
    nom: string;
    description?: string | null;
    actif: boolean;
    departements_count?: number;
    responsable?: { prenom: string; nom: string; matricule: string } | null;
}

interface ServiceDirect {
    id: number;
    nom: string;
    href: string;
    responsable: string;
}

interface DepartementDirect {
    id: number;
    nom: string;
    href: string;
    responsable: string;
    services?: ServiceDirect[];
}

interface DirectionCarte {
    id: number;
    nom: string;
    href: string;
    responsable: string;
    departements: number;
    enfants: DepartementDirect[];
    agences?: DepartementDirect[];
}

interface Rattache {
    id: number;
    nom: string;
    fonction: string | null;
    href: string;
}

interface DirectionGenerale {
    nom: string;
    responsable: string;
    responsable_id: number | null;
    directions_count: number;
    departements_count: number;
    assistants: Rattache[];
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
const perPage = computed(() => props.directions.per_page || props.directions.meta?.per_page || 15);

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

const supprimer = async (id: number) => {
    if (await confirmerDialogue('Supprimer cette direction ? Les départements resteront, sans direction.')) {
        router.delete(`/directions/${id}`);
    }
};

const initiales = (nom: string) => {
    if (!nom || nom.startsWith('Non renseign')) {
        return 'DG';
    }
    return nom
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((mot) => mot[0]?.toUpperCase() ?? '')
        .join('');
};

const enfantsDirection = (carte: DirectionCarte) => {
    const enfants = carte.enfants.map((enfant) => ({
        ...enfant,
        cle: `departement-${enfant.id}`,
        type: 'Département',
        detail: enfant.responsable,
    }));
    const nombreAgences = carte.agences?.length ?? 0;
    if (nombreAgences > 0) {
        enfants.push({
            id: 0,
            nom: 'Agences',
            href: '/agences',
            responsable: '',
            cle: 'agences',
            type: 'Agence',
            detail: `${nombreAgences} agence${nombreAgences > 1 ? 's' : ''}`,
        });
    }

    return enfants;
};

const accentDirection = (nom: string) => {
    const accents: Record<string, { barre: string; fond: string; texte: string }> = {
        CREDIT: { barre: 'bg-[#0F2744]', fond: 'bg-[#EEF3F8]', texte: 'text-[#0F2744]' },
        EXPLOITATION: { barre: 'bg-[#1D4ED8]', fond: 'bg-[#EFF4FF]', texte: 'text-[#1D4ED8]' },
        SUPPORT: { barre: 'bg-[#0F766E]', fond: 'bg-[#ECFDF8]', texte: 'text-[#0F766E]' },
    };
    return accents[nom.toUpperCase()] ?? { barre: 'bg-[#DC2626]', fond: 'bg-[#FEF2F2]', texte: 'text-[#DC2626]' };
};
</script>

<template>
    <Head title="Directions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div v-if="!peutGerer && directionGenerale" class="min-h-[calc(100vh-4.5rem)] bg-[radial-gradient(circle_at_top,_#ffffff_0%,_#f4f7fb_48%,_#eef2f7_100%)] p-4 md:p-8">
            <div class="mx-auto max-w-7xl">
                <div class="mb-8 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.32em] text-[#DC2626]">Cofina</p>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-[#0F2744]">Organigramme</h1>
                    <p class="mt-1 text-sm text-[#64748B]">Direction Générale, directions, départements, services et agences rattachés</p>
                </div>

                <div class="relative mx-auto grid max-w-6xl grid-cols-1 gap-6 overflow-visible lg:grid-cols-[15.5rem_minmax(0,1fr)] lg:gap-x-10">
                    <div class="flex flex-col items-center overflow-visible lg:col-start-2 lg:row-start-1">
                        <div class="relative flex w-full flex-col items-center lg:px-40">
                            <div
                                v-if="directionGenerale.departements.length"
                                class="pointer-events-none absolute top-1/2 right-[calc(50%+9.5rem)] -left-10 hidden h-0.5 -translate-y-1/2 bg-[#94A3B8] lg:block"
                                aria-hidden="true"
                            />
                            <component
                                :is="directionGenerale.responsable_id ? Link : 'div'"
                                :href="directionGenerale.responsable_id ? `/profils/${directionGenerale.responsable_id}` : undefined"
                                class="block w-[min(100%,19rem)] overflow-hidden rounded-2xl border border-[#0F2744]/10 bg-white text-center shadow-[0_18px_40px_rgba(15,39,68,0.10)] transition hover:-translate-y-0.5 hover:shadow-[0_22px_44px_rgba(15,39,68,0.14)]"
                            >
                                <div class="bg-[#0F2744] px-5 py-2">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-white/80">Direction Générale</p>
                                </div>
                                <div class="px-5 py-4">
                                    <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-[#FEF2F2] text-sm font-bold text-[#DC2626]">
                                        {{ initiales(directionGenerale.responsable) }}
                                    </span>
                                    <p class="mt-3 text-lg font-semibold text-[#0F2744]">{{ directionGenerale.responsable }}</p>
                                    <p class="mt-1 text-xs text-[#64748B]">{{ directionGenerale.nom }}</p>
                                </div>
                            </component>

                            <div
                                v-if="directionGenerale.assistants?.length"
                                class="mt-3 flex flex-col items-center lg:absolute lg:top-1/2 lg:left-[calc(50%+9.5rem)] lg:mt-0 lg:-translate-y-1/2 lg:flex-row"
                            >
                                <div class="hidden h-0.5 w-8 bg-[#94A3B8] lg:block" />
                                <Link
                                    v-for="assistant in directionGenerale.assistants"
                                    :key="assistant.id"
                                    :href="assistant.href"
                                    class="flex w-[min(100%,13rem)] items-center gap-3 rounded-2xl border border-[#E2E8F0] bg-white px-3 py-3 text-left shadow-[0_10px_24px_rgba(15,39,68,0.06)] transition hover:-translate-y-0.5 hover:border-[#0F2744]/20 hover:shadow-[0_14px_28px_rgba(15,39,68,0.10)]"
                                >
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#EEF3F8] text-[11px] font-bold text-[#0F2744]">
                                        {{ initiales(assistant.nom) }}
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#94A3B8]">Office Manager</span>
                                        <span class="mt-0.5 block truncate text-sm font-semibold text-[#0F2744]">{{ assistant.nom }}</span>
                                    </span>
                                </Link>
                            </div>
                        </div>

                        <div v-if="directionGenerale.directions.length" class="flex w-full flex-col items-center">
                            <div class="h-8 w-px bg-[#CBD5E1]" />
                            <div class="relative flex w-full justify-center">
                                <div
                                    v-if="directionGenerale.directions.length > 1"
                                    class="absolute top-0 h-px bg-[#CBD5E1]"
                                    :style="{
                                        left: `${100 / (directionGenerale.directions.length * 2)}%`,
                                        right: `${100 / (directionGenerale.directions.length * 2)}%`,
                                    }"
                                />
                                <div
                                    class="grid w-full items-start gap-4"
                                    :style="{ gridTemplateColumns: `repeat(${directionGenerale.directions.length}, minmax(0, 1fr))` }"
                                >
                                    <div v-for="carte in directionGenerale.directions" :key="carte.id" class="flex flex-col items-center">
                                        <div class="h-8 w-px bg-[#CBD5E1]" />
                                        <Link
                                            :href="carte.href"
                                            class="w-full overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white text-center shadow-[0_10px_24px_rgba(15,39,68,0.06)] transition hover:-translate-y-0.5 hover:shadow-[0_16px_30px_rgba(15,39,68,0.10)]"
                                        >
                                            <div class="h-1.5" :class="accentDirection(carte.nom).barre" />
                                            <div class="px-3 py-3">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em]" :class="accentDirection(carte.nom).texte">Direction</p>
                                                <p class="mt-1 text-sm font-semibold leading-snug text-[#0F2744]">{{ carte.nom }}</p>
                                                <p class="mt-1 text-xs leading-snug text-[#64748B]">{{ carte.responsable }}</p>
                                                <p class="mt-3 inline-flex rounded-full px-2.5 py-1 text-[11px] font-medium tabular-nums" :class="[accentDirection(carte.nom).fond, accentDirection(carte.nom).texte]">
                                                    {{ carte.departements }} département{{ carte.departements > 1 ? 's' : '' }}
                                                    <template v-if="carte.agences?.length"> · {{ carte.agences.length }} agence{{ carte.agences.length > 1 ? 's' : '' }}</template>
                                                </p>
                                            </div>
                                        </Link>
                                        <template v-if="enfantsDirection(carte).length">
                                            <div class="h-4 w-0.5 rounded-full" :class="accentDirection(carte.nom).barre" />
                                            <div class="relative h-0.5 w-full">
                                                <span
                                                    class="absolute top-0 left-[7px] right-1/2 h-0.5 rounded-full"
                                                    :class="accentDirection(carte.nom).barre"
                                                    aria-hidden="true"
                                                />
                                            </div>
                                            <ul class="relative flex w-full flex-col gap-2 pl-4">
                                                <li
                                                    v-for="(enfant, index) in enfantsDirection(carte)"
                                                    :key="enfant.cle"
                                                    class="relative"
                                                >
                                                    <span
                                                        v-if="index < enfantsDirection(carte).length - 1"
                                                        class="absolute -left-[9px] -bottom-2 w-0.5 rounded-full"
                                                        :class="[accentDirection(carte.nom).barre, index === 0 ? 'top-0' : '-top-2']"
                                                        aria-hidden="true"
                                                    />
                                                    <div class="relative">
                                                    <span
                                                        v-if="index === enfantsDirection(carte).length - 1"
                                                        class="absolute -left-[9px] bottom-1/2 w-0.5 rounded-full"
                                                        :class="[accentDirection(carte.nom).barre, index === 0 ? 'top-0' : '-top-2']"
                                                        aria-hidden="true"
                                                    />
                                                    <span
                                                        class="absolute top-1/2 -left-[9px] h-0.5 w-[9px] -translate-y-1/2 rounded-full"
                                                        :class="accentDirection(carte.nom).barre"
                                                        aria-hidden="true"
                                                    />
                                                    <Link
                                                        :href="enfant.href"
                                                        class="flex items-start gap-2 rounded-xl border border-[#E8EEF5] bg-white px-3 py-2 text-left shadow-[0_4px_12px_rgba(15,39,68,0.04)] transition hover:border-[#0F2744]/15 hover:shadow-[0_8px_18px_rgba(15,39,68,0.08)]"
                                                    >
                                                        <span class="min-w-0">
                                                            <span class="block text-xs font-semibold leading-snug text-[#0F2744]">{{ enfant.nom }}</span>
                                                            <span
                                                                v-if="enfant.detail && !enfant.detail.startsWith('Non renseign')"
                                                                class="mt-0.5 block text-[11px] leading-snug text-[#64748B]"
                                                            >{{ enfant.detail }}</span>
                                                        </span>
                                                    </Link>
                                                    </div>
                                                    <ul v-if="enfant.services?.length" class="relative mt-2 flex flex-col gap-2 pl-4">
                                                        <span
                                                            class="absolute -top-2 left-[7px] w-0.5 rounded-full"
                                                            :class="[accentDirection(carte.nom).barre, enfant.services.length === 1 ? 'bottom-1/2' : 'bottom-4']"
                                                            aria-hidden="true"
                                                        />
                                                        <li v-for="service in enfant.services" :key="service.id" class="relative">
                                                            <span
                                                                class="absolute top-1/2 -left-[9px] h-0.5 w-[9px] -translate-y-1/2 rounded-full"
                                                                :class="accentDirection(carte.nom).barre"
                                                                aria-hidden="true"
                                                            />
                                                            <Link
                                                                :href="service.href"
                                                                class="flex items-start gap-2 rounded-xl border border-[#E8EEF5] bg-[#F8FAFC] px-3 py-2 text-left transition hover:border-[#0F2744]/15 hover:bg-white"
                                                            >
                                                                <span class="min-w-0">
                                                                    <span class="block text-[10px] font-medium uppercase tracking-wide text-[#64748B]">Service</span>
                                                                    <span class="mt-0.5 block text-xs font-semibold leading-snug text-[#0F2744]">{{ service.nom }}</span>
                                                                    <span
                                                                        v-if="service.responsable && !service.responsable.startsWith('Non renseign')"
                                                                        class="mt-0.5 block text-[11px] leading-snug text-[#64748B]"
                                                                    >{{ service.responsable }}</span>
                                                                </span>
                                                            </Link>
                                                        </li>
                                                    </ul>
                                                </li>
                                            </ul>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <aside
                        v-if="directionGenerale.departements.length"
                        class="relative overflow-visible lg:col-start-1 lg:row-start-1"
                    >
                        <section class="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-[0_12px_28px_rgba(15,39,68,0.07)]">
                            <div class="bg-[#0F2744] px-3 py-2.5">
                                <h2 class="text-[10px] font-bold uppercase tracking-[0.16em] text-white">Départements rattachés</h2>
                            </div>
                            <ul class="divide-y divide-[#F1F5F9]">
                                <li v-for="departement in directionGenerale.departements" :key="departement.id">
                                    <Link :href="departement.href" class="block px-3 py-2.5 transition hover:bg-[#F8FAFC]">
                                        <span class="block text-xs font-semibold leading-snug text-[#0F2744]">{{ departement.nom }}</span>
                                        <span
                                            v-if="departement.responsable && !departement.responsable.startsWith('Non renseign')"
                                            class="mt-0.5 block text-[11px] leading-snug text-[#64748B]"
                                        >{{ departement.responsable }}</span>
                                    </Link>
                                    <ul v-if="departement.services?.length" class="border-t border-[#F1F5F9] bg-[#F8FAFC]">
                                        <li v-for="service in departement.services" :key="service.id">
                                            <Link :href="service.href" class="block px-3 py-2 pl-5 transition hover:bg-white">
                                                <span class="block text-[10px] font-medium uppercase tracking-wide text-[#64748B]">Service</span>
                                                <span class="mt-0.5 block text-xs font-semibold leading-snug text-[#0F2744]">{{ service.nom }}</span>
                                                <span
                                                    v-if="service.responsable && !service.responsable.startsWith('Non renseign')"
                                                    class="mt-0.5 block text-[11px] leading-snug text-[#64748B]"
                                                >{{ service.responsable }}</span>
                                            </Link>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </section>
                    </aside>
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
