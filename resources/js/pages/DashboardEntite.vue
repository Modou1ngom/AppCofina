<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight } from 'lucide-vue-next';
import TableauEntite from '@/components/tableau-entite/TableauEntite.vue';
import type { TableauEntite as Tableau } from '@/components/tableau-entite/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';

defineProps<{ tableau: Tableau; lienTableauRh: boolean }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tableau de bord', href: dashboard().url }];
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <TableauEntite :tableau="tableau">
            <template v-if="lienTableauRh" #avant>
                <div class="flex justify-end">
                    <Link :href="`${dashboard().url}?vue=rh`" class="inline-flex items-center gap-1 text-sm font-medium text-[#1D4ED8]">
                        Tableau de bord RH
                        <ArrowUpRight class="h-4 w-4" />
                    </Link>
                </div>
            </template>
        </TableauEntite>
    </AppLayout>
</template>
