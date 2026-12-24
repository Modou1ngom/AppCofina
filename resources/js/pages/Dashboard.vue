<script setup lang="ts">
import IconeCollaborateurs from '@/components/icones/IconeCollaborateurs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    ArrowUpRight,
    CheckCircle2,
    ChevronRight,
    Clock3,
    FileCheck,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface Habilitation {
    id: number;
    status: string;
    request_type: string;
    requester: { nom: string; prenom: string };
    beneficiary: { nom: string; prenom: string };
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
    statsProfils: { total: number; actifs: number; inactifs: number };
    statsApplications: { total: number };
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
    { title: 'Tableau de bord', href: dashboard().url },
];

const carte = 'rounded-2xl border border-[#E8EEF5] bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04),0_8px_24px_rgba(15,23,42,0.04)]';

const getStatutBadge = (status: string) => {
    const badges: Record<string, { class: string; label: string }> = {
        draft: { class: 'bg-[#F1F5F9] text-[#475569]', label: 'Brouillon' },
        pending_n1: { class: 'bg-[#EFF6FF] text-[#1D4ED8]', label: 'En attente N+1' },
        pending_n2: { class: 'bg-[#FFF7ED] text-[#C2410C]', label: 'En attente N+2' },
        pending_control: { class: 'bg-[#FFFBEB] text-[#B45309]', label: 'En attente Contrôle' },
        approved: { class: 'bg-[#ECFDF5] text-[#047857]', label: 'Approuvée' },
        in_progress: { class: 'bg-[#FFF1F2] text-[#BE123C]', label: 'En cours' },
        completed: { class: 'bg-[#D1FAE5] text-[#065F46]', label: 'Terminée' },
        rejected: { class: 'bg-[#FEE2E2] text-[#B91C1C]', label: 'Rejetée' },
    };
    return badges[status] || { class: 'bg-[#F1F5F9] text-[#475569]', label: status };
};

const totalEnCours = computed(() =>
    props.statsHabilitations.pending_n1
    + props.statsHabilitations.pending_n2
    + props.statsHabilitations.pending_control
    + props.statsHabilitations.approved
    + props.statsHabilitations.in_progress,
);

const formatDate = (dateString: string) =>
    new Date(dateString).toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });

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
        admin: 'Administration',
        it: 'Espace IT',
    };
    return titres[role] || 'Habilitations de votre périmètre';
});

const kpis = computed(() => [
    { label: 'Habilitations', valeur: props.statsHabilitations.total, icone: FileCheck, accent: '#DC2626', soft: '#FEF2F2' },
    { label: 'En cours', valeur: totalEnCours.value, icone: Clock3, accent: '#D97706', soft: '#FFFBEB' },
    { label: 'Terminées', valeur: props.statsHabilitations.completed, icone: CheckCircle2, accent: '#059669', soft: '#ECFDF5' },
    { label: 'Profils actifs', valeur: props.statsProfils.actifs, icone: Users, accent: '#2563EB', soft: '#EFF6FF' },
]);

const types = computed(() => {
    const entries = [
        { cle: 'Creation', label: 'Création', valeur: props.repartitionParType.Creation, couleur: '#DC2626' },
        { cle: 'Modification', label: 'Modification', valeur: props.repartitionParType.Modification, couleur: '#2563EB' },
        { cle: 'Desactivation', label: 'Désactivation', valeur: props.repartitionParType.Desactivation, couleur: '#D97706' },
        { cle: 'Suppression', label: 'Suppression', valeur: props.repartitionParType.Suppression, couleur: '#64748B' },
    ];
    const total = Math.max(entries.reduce((s, e) => s + e.valeur, 0), 1);
    return entries.map((e) => ({ ...e, part: Math.round((e.valeur / total) * 100) }));
});

const evolution = computed(() => {
    const raw = props.habilitationsParMois ?? {};
    const points: { cle: string; label: string; valeur: number }[] = [];
    const now = new Date();
    for (let i = 5; i >= 0; i -= 1) {
        const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
        const cle = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        points.push({
            cle,
            label: d.toLocaleDateString('fr-FR', { month: 'short' }).replace('.', ''),
            valeur: Number(raw[cle] ?? 0),
        });
    }
    const max = Math.max(...points.map((p) => p.valeur), 1);
    const total = points.reduce((s, p) => s + p.valeur, 0);
    return {
        total,
        vide: total === 0,
        points: points.map((p) => ({
            ...p,
            hauteur: total === 0 ? 12 : Math.max(10, Math.round((p.valeur / max) * 100)),
        })),
    };
});
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative flex flex-col gap-5 overflow-hidden bg-[#F4F7FB] p-4 md:gap-6 md:p-6">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-56 bg-[radial-gradient(ellipse_at_top,_rgba(220,38,38,0.08),_transparent_55%),linear-gradient(180deg,#EEF3F9_0%,#F4F7FB_100%)]" />

            <header class="relative flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-[#DC2626] text-white shadow-[0_10px_30px_rgba(220,38,38,0.28)]">
                        <IconeCollaborateurs class="h-7 w-9" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold tracking-[0.18em] text-[#94A3B8] uppercase">
                            Cofina · {{ dashboardSousTitre }}
                        </p>
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0F172A]">Tableau de bord</h1>
                    </div>
                </div>
                <Link
                    href="/habilitations"
                    class="inline-flex h-11 shrink-0 items-center gap-2 rounded-xl bg-[#0F172A] px-4 text-sm font-semibold text-white transition hover:bg-[#1E293B]"
                >
                    Voir les habilitations
                    <ArrowUpRight class="h-4 w-4" />
                </Link>
            </header>

            <section class="relative grid grid-cols-2 gap-3 xl:grid-cols-4">
                <article
                    v-for="kpi in kpis"
                    :key="kpi.label"
                    :class="[carte, 'relative overflow-hidden p-4']"
                >
                    <span
                        class="absolute top-0 right-0 h-20 w-20 translate-x-6 -translate-y-6 rounded-full opacity-60"
                        :style="{ background: kpi.soft }"
                        aria-hidden="true"
                    />
                    <div class="relative flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[13px] text-[#64748B]">{{ kpi.label }}</p>
                            <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-[#0F172A]">{{ kpi.valeur }}</p>
                        </div>
                        <span
                            class="grid h-10 w-10 place-items-center rounded-xl"
                            :style="{ background: kpi.soft, color: kpi.accent }"
                        >
                            <component :is="kpi.icone" class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            </section>

            <section v-if="actionsEnAttente?.length" :class="[carte, 'overflow-hidden']">
                <div class="flex items-center gap-2.5 border-b border-[#FEF3C7] bg-gradient-to-r from-[#FFFBEB] to-white px-5 py-3.5">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-[#FEF3C7] text-[#D97706]">
                        <AlertTriangle class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-[#0F172A]">À traiter</h2>
                        <p class="text-[12px] text-[#92400E]">Actions qui demandent votre attention</p>
                    </div>
                </div>
                <div class="grid gap-px bg-[#FEF3C7]/50 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="action in actionsEnAttente"
                        :key="action.type"
                        :href="action.url"
                        class="group flex items-center gap-3 bg-white px-5 py-4 transition hover:bg-[#FFFBEB]"
                    >
                        <span class="text-2xl font-bold tabular-nums text-[#D97706]">{{ action.count }}</span>
                        <span class="min-w-0 flex-1 text-sm font-medium text-[#0F172A]">{{ action.label }}</span>
                        <ArrowRight class="h-4 w-4 text-[#CBD5E1] transition group-hover:translate-x-0.5 group-hover:text-[#D97706]" />
                    </Link>
                </div>
            </section>

            <div class="relative grid gap-5 xl:grid-cols-12">
                <section :class="[carte, 'overflow-hidden xl:col-span-7']">
                    <div class="flex items-center justify-between gap-3 border-b border-[#E8EEF5] px-5 py-4">
                        <div>
                            <h2 class="text-sm font-semibold text-[#0F172A]">Habilitations récentes</h2>
                            <p class="text-[12px] text-[#64748B]">Dernières demandes de votre périmètre</p>
                        </div>
                        <Link href="/habilitations" class="inline-flex items-center gap-1 text-[13px] font-semibold text-[#DC2626] hover:underline">
                            Voir toutes
                            <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="!recentHabilitations?.length" class="flex flex-col items-center justify-center px-5 py-14 text-center">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-[#F8FAFC] text-[#94A3B8]">
                            <FileCheck class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-[#0F172A]">Aucune habilitation récente</p>
                        <p class="mt-1 max-w-xs text-[13px] text-[#64748B]">Les nouvelles demandes de votre périmètre apparaîtront ici.</p>
                    </div>
                    <ul v-else class="divide-y divide-[#F1F5F9]">
                        <li v-for="h in recentHabilitations.slice(0, 8)" :key="h.id">
                            <Link
                                :href="`/habilitations/${h.id}`"
                                class="group flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-[#F8FAFC]"
                            >
                                <span class="flex min-w-0 items-center gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#FEF2F2] text-[12px] font-bold text-[#DC2626]">
                                        {{ h.beneficiary.prenom?.[0] }}{{ h.beneficiary.nom?.[0] }}
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold text-[#0F172A] group-hover:text-[#DC2626]">
                                            {{ h.beneficiary.prenom }} {{ h.beneficiary.nom }}
                                        </span>
                                        <span class="block truncate text-[12px] text-[#64748B]">
                                            {{ h.requester.prenom }} {{ h.requester.nom }} · {{ formatDate(h.created_at) }}
                                        </span>
                                    </span>
                                </span>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="getStatutBadge(h.status).class">
                                    {{ getStatutBadge(h.status).label }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </section>

                <div class="flex flex-col gap-5 xl:col-span-5">
                    <section :class="[carte, 'p-5']">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-semibold text-[#0F172A]">Évolution</h2>
                                <p class="text-[12px] text-[#64748B]">Demandes créées sur 6 mois</p>
                            </div>
                            <span class="rounded-full bg-[#F8FAFC] px-2.5 py-1 text-[12px] font-semibold tabular-nums text-[#0F172A]">
                                {{ evolution.total }}
                            </span>
                        </div>

                        <div v-if="evolution.vide" class="mt-6 rounded-xl border border-dashed border-[#E2E8F0] bg-[#F8FAFC] px-4 py-8 text-center">
                            <p class="text-sm font-medium text-[#334155]">Pas encore d’activité sur la période</p>
                            <p class="mt-1 text-[12px] text-[#64748B]">Le graphique se remplira dès les premières demandes.</p>
                        </div>
                        <div v-else class="mt-6 flex h-40 items-end gap-2.5">
                            <div
                                v-for="point in evolution.points"
                                :key="point.cle"
                                class="flex min-w-0 flex-1 flex-col items-center gap-1.5"
                            >
                                <span class="text-[11px] font-semibold tabular-nums text-[#64748B]">{{ point.valeur }}</span>
                                <div class="flex h-28 w-full items-end justify-center">
                                    <div
                                        class="w-full max-w-9 rounded-t-lg bg-gradient-to-t from-[#DC2626] to-[#FB7185]"
                                        :style="{ height: `${point.hauteur}%` }"
                                    />
                                </div>
                                <span class="text-[11px] font-medium capitalize text-[#94A3B8]">{{ point.label }}</span>
                            </div>
                        </div>
                    </section>

                    <section :class="[carte, 'flex-1 p-5']">
                        <h2 class="text-sm font-semibold text-[#0F172A]">Répartition par type</h2>
                        <p class="text-[12px] text-[#64748B]">Nature des demandes</p>

                        <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-[#F1F5F9]">
                            <template v-if="types.some((t) => t.valeur > 0)">
                                <div
                                    v-for="type in types.filter((t) => t.valeur > 0)"
                                    :key="type.cle"
                                    class="h-full first:rounded-l-full last:rounded-r-full"
                                    :style="{ width: `${Math.max(type.part, 4)}%`, background: type.couleur }"
                                />
                            </template>
                        </div>

                        <ul class="mt-4 space-y-2">
                            <li
                                v-for="type in types"
                                :key="type.cle"
                                class="flex items-center justify-between gap-3 rounded-xl px-2.5 py-2 hover:bg-[#F8FAFC]"
                            >
                                <span class="flex items-center gap-2.5 text-sm text-[#334155]">
                                    <span class="h-2.5 w-2.5 rounded-full" :style="{ background: type.couleur }" />
                                    {{ type.label }}
                                </span>
                                <span class="text-sm font-semibold tabular-nums text-[#0F172A]">
                                    {{ type.valeur }}
                                    <span class="ml-1 text-[12px] font-medium text-[#94A3B8]">{{ type.part }}%</span>
                                </span>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
h1 {
    font-size: 1.5rem !important;
    line-height: 2rem !important;
    font-weight: 600 !important;
    color: #0f172a !important;
}
</style>
