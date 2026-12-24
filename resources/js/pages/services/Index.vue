<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import DataTable, { type Column } from '@/components/DataTable.vue';
import ListeConsultation, { type CarteConsultation } from '@/components/ListeConsultation.vue';
import { Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

import { useAppDialog } from '@/composables/useAppDialog';


const { confirmer: confirmerDialogue } = useAppDialog();

interface ServiceLigne {
    id: number;
    nom: string;
    description?: string | null;
    actif: boolean;
    departement?: { nom: string; direction?: string | null } | null;
    responsable?: { prenom: string; nom: string } | null;
}

const props = withDefaults(defineProps<{
    services: {
        data: ServiceLigne[];
        meta?: { current_page?: number; per_page?: number; total?: number };
        current_page?: number;
        per_page?: number;
        total?: number;
    };
    peutGerer?: boolean;
}>(), { peutGerer: false });

const currentPage = computed(() => props.services.current_page || props.services.meta?.current_page || 1);
const totalItems = computed(() => props.services.total || props.services.meta?.total || 0);
const perPage = computed(() => props.services.per_page || props.services.meta?.per_page || 15);

const visiter = (page: number, perPageValue = perPage.value) => {
    const params = new URLSearchParams(window.location.search);
    params.set('page', String(page));
    params.set('per_page', String(perPageValue));
    router.get(`/services?${params.toString()}`, {}, { preserveScroll: true, preserveState: true, only: ['services'] });
};

const columns = computed<Column[]>(() => props.peutGerer
    ? [
        { key: 'nom', title: 'Service' },
        { key: 'departement', title: 'Département' },
        { key: 'responsable', title: 'Responsable' },
        { key: 'actif', title: 'Statut' },
        { key: 'actions', title: '' },
    ]
    : [
        { key: 'nom', title: 'Service' },
        { key: 'departement', title: 'Département' },
        { key: 'responsable', title: 'Responsable' },
    ]);

const tableData = computed(() => {
    const lignes = props.services.data || props.services;
    return (Array.isArray(lignes) ? lignes : []).map((service) => ({
        id: service.id,
        nom: service.nom,
        departement: service.departement
            ? (service.departement.direction ? `${service.departement.direction} — ${service.departement.nom}` : service.departement.nom)
            : 'Non renseigné',
        responsable: service.responsable ? `${service.responsable.prenom} ${service.responsable.nom}` : 'Non renseigné',
        actif: service.actif,
    }));
});

const cartes = computed<CarteConsultation[]>(() => tableData.value.map((service) => ({
    id: service.id,
    href: `/services/${service.id}`,
    nom: service.nom,
    surtitre: service.departement,
    responsable: service.responsable,
})));

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Services', href: '/services' }];

const supprimer = async (id: number) => {
    if (await confirmerDialogue('Supprimer ce service ?')) {
        router.delete(`/services/${id}`);
    }
};
</script>

<template>
    <Head title="Services" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <ListeConsultation
            v-if="!peutGerer"
            titre="Services"
            introduction="Chaque service, son département et son responsable."
            libelle-total="services"
            :cartes="cartes"
            :page="currentPage"
            :par-page="perPage"
            :total="totalItems"
            @page="visiter"
            @par-page="(valeur) => visiter(1, valeur)"
        />
        <div v-else class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">Services</h1>
                <Link v-if="peutGerer" href="/services/create">
                    <Button>Nouveau service</Button>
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
                    <Link :href="`/services/${item.id}`" class="font-medium text-gray-900 hover:text-[#1D4ED8]">{{ item.nom }}</Link>
                </template>
                <template #item.actif="{ item }">
                    <span class="rounded-full px-3 py-1 text-xs font-medium" :class="item.actif ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700'">
                        {{ item.actif ? 'Actif' : 'Inactif' }}
                    </span>
                </template>
                <template #item.actions="{ item }">
                    <div class="flex items-center gap-1">
                        <Link :href="`/services/${item.id}`" class="rounded-md p-2 text-gray-600 hover:bg-gray-100" title="Voir"><Eye class="h-5 w-5" /></Link>
                        <template v-if="peutGerer">
                            <Link :href="`/services/${item.id}/edit`" class="rounded-md p-2 text-gray-600 hover:bg-gray-100" title="Modifier"><Pencil class="h-5 w-5" /></Link>
                            <button type="button" class="rounded-md p-2 text-red-600 hover:bg-red-50" title="Supprimer" @click="supprimer(item.id)"><Trash2 class="h-5 w-5" /></button>
                        </template>
                    </div>
                </template>
            </DataTable>
        </div>
    </AppLayout>
</template>
