<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { 
    FileCheck, 
    Users, 
    Clock, 
    CheckCircle, 
    AlertCircle,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface Habilitation {
    id: number;
    status: string;
    request_type: string;
    requester: {
        nom: string;
        prenom: string;
    };
    beneficiary: {
        nom: string;
        prenom: string;
    };
    created_at: string;
}

interface ActionEnAttente {
    type: string;
    label: string;
    count: number;
    url: string;
}

interface Props {
    statsHabilitations: {
        total: number;
        draft: number;
        pending_n1: number;
        pending_n2: number;
        pending_control: number;
        approved: number;
        in_progress: number;
        completed: number;
        rejected: number;
    };
    statsProfils: {
        total: number;
        actifs: number;
        inactifs: number;
    };
    statsApplications: {
        total: number;
    };
    recentHabilitations: Habilitation[];
    actionsEnAttente: ActionEnAttente[];
    repartitionParType: {
        Creation: number;
        Modification: number;
        Desactivation: number;
        Suppression: number;
    };
    habilitationsParMois: Record<string, number>;
    userRole?: string;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: dashboard().url,
    },
];

const getStatutBadge = (status: string) => {
    const badges: Record<string, { class: string; label: string }> = {
        draft: { class: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200', label: 'Brouillon' },
        pending_n1: { class: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200', label: 'En attente N+1' },
        pending_n2: { class: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200', label: 'En attente N+2' },
        pending_control: { class: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200', label: 'En attente Contrôle' },
        approved: { class: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200', label: 'Approuvée' },
        in_progress: { class: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200', label: 'En cours' },
        completed: { class: 'bg-green-200 text-green-900 dark:bg-green-800 dark:text-green-100', label: 'Terminée' },
        rejected: { class: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200', label: 'Rejetée' },
    };
    return badges[status] || { class: 'bg-gray-100 text-gray-800', label: status };
};

const getTypeLabel = (type: string) => {
    const labels: Record<string, string> = {
        Creation: 'Création',
        Modification: 'Modification',
        Desactivation: 'Désactivation',
        Suppression: 'Suppression',
    };
    return labels[type] || type;
};

const totalEnCours = computed(() => {
    return props.statsHabilitations.pending_n1 + 
           props.statsHabilitations.pending_n2 + 
           props.statsHabilitations.pending_control + 
           props.statsHabilitations.approved + 
           props.statsHabilitations.in_progress;
});

const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', { 
        day: '2-digit', 
        month: 'short', 
        year: 'numeric' 
    });
};

const dashboardTitle = computed(() => 'Tableau de bord');

const dashboardSousTitre = computed(() => {
    const role = props.userRole || 'metier';
    const titres: Record<string, string> = {
        rh: 'Ressources humaines',
        controle: 'Contrôle permanent',
        executeur_it: 'Exécution IT',
        conformite: 'Conformité',
        finance: 'Finance',
        dga: 'Direction générale adjointe',
        md: 'Direction générale',
        logistique: 'Logistique',
        facilities: 'Facilities',
    };
    return titres[role] || 'Habilitations de votre périmètre';
});
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="tableau-rh flex flex-col gap-[var(--tb-space)] p-4 sm:p-6">
            <header>
                <h1 class="text-2xl font-semibold tracking-tight text-[var(--tb-ink)]">{{ dashboardTitle }}</h1>
                <p class="mt-1 text-sm leading-5 text-[var(--tb-muted)]">{{ dashboardSousTitre }}</p>
            </header>

            <section v-if="actionsEnAttente && actionsEnAttente.length > 0" aria-labelledby="a-traiter">
                <h2 id="a-traiter" class="mb-3 text-base font-semibold text-[var(--tb-ink)]">À traiter</h2>
                <div class="grid grid-cols-1 gap-[var(--tb-gap)] sm:grid-cols-2 xl:grid-cols-4">
                    <Link
                        v-for="action in actionsEnAttente"
                        :key="action.type"
                        :href="action.url"
                        class="flex h-full min-h-28 flex-col justify-between rounded-[var(--tb-radius)] border border-[#fed7aa] bg-[var(--tb-card)] p-4 shadow-[var(--tb-shadow)] transition hover:-translate-y-0.5"
                    >
                        <span class="flex items-center justify-between gap-3">
                            <AlertCircle class="size-5 shrink-0 text-[var(--tb-orange)]" aria-hidden="true" />
                            <span class="text-2xl font-semibold tabular-nums text-[var(--tb-orange)]">{{ action.count }}</span>
                        </span>
                        <span class="mt-3 text-[13px] leading-5 text-[var(--tb-ink)]">{{ action.label }}</span>
                    </Link>
                </div>
            </section>

            <section aria-labelledby="indicateurs">
                <h2 id="indicateurs" class="mb-3 text-base font-semibold text-[var(--tb-ink)]">Indicateurs</h2>
                <div class="grid grid-cols-1 gap-[var(--tb-gap)] md:grid-cols-2 xl:grid-cols-4">
                    <article class="flex min-h-36 flex-col justify-between rounded-[var(--tb-radius)] border border-[var(--tb-border)] bg-[var(--tb-card)] p-4 shadow-[var(--tb-shadow)]">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[13px] leading-5 text-[var(--tb-muted)]">Total habilitations</p>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--tb-accent-soft)] text-[var(--tb-accent)]">
                                <FileCheck class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-semibold tabular-nums text-[var(--tb-ink)]">{{ statsHabilitations.total }}</p>
                    </article>
                    <article class="flex min-h-36 flex-col justify-between rounded-[var(--tb-radius)] border border-[var(--tb-border)] bg-[var(--tb-card)] p-4 shadow-[var(--tb-shadow)]">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[13px] leading-5 text-[var(--tb-muted)]">En cours</p>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-orange-100 text-[var(--tb-orange)]">
                                <Clock class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-semibold tabular-nums text-[var(--tb-ink)]">{{ totalEnCours }}</p>
                    </article>
                    <article class="flex min-h-36 flex-col justify-between rounded-[var(--tb-radius)] border border-[var(--tb-border)] bg-[var(--tb-card)] p-4 shadow-[var(--tb-shadow)]">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[13px] leading-5 text-[var(--tb-muted)]">Terminées</p>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[var(--tb-green)]">
                                <CheckCircle class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-semibold tabular-nums text-[var(--tb-ink)]">{{ statsHabilitations.completed }}</p>
                    </article>
                    <article class="flex min-h-36 flex-col justify-between rounded-[var(--tb-radius)] border border-[var(--tb-border)] bg-[var(--tb-card)] p-4 shadow-[var(--tb-shadow)]">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[13px] leading-5 text-[var(--tb-muted)]">Profils actifs</p>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--tb-accent-soft)] text-[var(--tb-accent)]">
                                <Users class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl font-semibold tabular-nums text-[var(--tb-ink)]">{{ statsProfils.actifs }}</p>
                    </article>
                </div>
            </section>

            <section aria-labelledby="habilitations" class="rounded-[var(--tb-radius)] border border-[var(--tb-border)] bg-[var(--tb-card)] p-4 shadow-[var(--tb-shadow)]">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 id="habilitations" class="text-base font-semibold text-[var(--tb-ink)]">Habilitations récentes</h2>
                    <Link href="/habilitations" class="text-[13px] font-medium text-[#1D4ED8] underline-offset-2 hover:underline">
                        Voir toutes
                    </Link>
                </div>
                <p v-if="!recentHabilitations || recentHabilitations.length === 0" class="text-[13px] leading-5 text-[var(--tb-muted)]">
                    Aucune habilitation récente.
                </p>
                <ul v-else class="divide-y divide-[var(--tb-border)]">
                    <li v-for="habilitation in recentHabilitations.slice(0, 5)" :key="habilitation.id">
                        <Link :href="`/habilitations/${habilitation.id}`" class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <span>
                                <span class="block text-sm font-medium text-[var(--tb-ink)]">
                                    {{ habilitation.beneficiary.prenom }} {{ habilitation.beneficiary.nom }}
                                </span>
                                <span class="block text-[13px] leading-5 text-[var(--tb-muted)]">
                                    Par {{ habilitation.requester.prenom }} {{ habilitation.requester.nom }}
                                </span>
                            </span>
                            <span class="rounded-full px-3 py-1 text-[13px] font-medium" :class="getStatutBadge(habilitation.status).class">
                                {{ getStatutBadge(habilitation.status).label }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
