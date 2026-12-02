<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TableauStructure from '@/components/TableauStructure.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import type { TableauStructureDonnees } from '@/types/structure';

const props = withDefaults(defineProps<{ tableau: TableauStructureDonnees; peutModifier?: boolean }>(), { peutModifier: false });

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Départements', href: '/departements' },
    { title: props.tableau.structure.nom, href: '#' },
];
</script>

<template>
    <Head :title="tableau.structure.nom" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <TableauStructure :tableau="tableau" :peut-modifier="peutModifier" />
    </AppLayout>
</template>
