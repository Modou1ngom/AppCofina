<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import TableauStructure from '@/components/TableauStructure.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import type { TableauStructureDonnees } from '@/types/structure';

defineProps<{
    tableau: TableauStructureDonnees;
    peutVoirTableauRh: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tableau de bord', href: dashboard().url }];
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <TableauStructure :tableau="tableau" :peut-modifier="peutVoirTableauRh">
            <template #actions>
                <Link v-if="peutVoirTableauRh" :href="`${dashboard().url}?vue=rh`" class="font-medium text-[#1D4ED8]">Tableau de bord RH</Link>
            </template>
        </TableauStructure>
    </AppLayout>
</template>
