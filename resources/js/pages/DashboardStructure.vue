<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import TableauStructure from '@/components/TableauStructure.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import type { TableauStructureDonnees } from '@/types/structure';

defineProps<{
    tableau: TableauStructureDonnees;
    structures: { cle: string; type: string; id: number; nom: string }[];
    structureCourante: string;
    peutVoirTableauRh: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tableau de bord', href: dashboard().url }];

const changerStructure = (event: Event) => {
    router.get(dashboard().url, { structure: (event.target as HTMLSelectElement).value }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <TableauStructure :tableau="tableau" :peut-modifier="peutVoirTableauRh">
            <template #actions>
                <label v-if="structures.length > 1" class="inline-flex items-center gap-2 text-[#475569]">
                    Structure
                    <select class="h-8 rounded-lg border border-[#E2E8F0] bg-white px-2 text-sm text-[#0F172A]" :value="structureCourante" @change="changerStructure">
                        <option v-for="structure in structures" :key="structure.cle" :value="structure.cle">{{ structure.type }} · {{ structure.nom }}</option>
                    </select>
                </label>
                <Link v-if="peutVoirTableauRh" :href="`${dashboard().url}?vue=rh`" class="font-medium text-[#1D4ED8]">Tableau de bord RH</Link>
            </template>
        </TableauStructure>
    </AppLayout>
</template>
