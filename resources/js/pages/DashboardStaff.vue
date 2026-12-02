<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Building2, Calendar, FileCheck, Hash, IdCard, MapPin } from 'lucide-vue-next';
import { computed } from 'vue';

interface Fiche {
    id: number;
    href: string;
    prenom: string;
    nom: string;
    fonction: string;
    matricule: string | null;
    entite: string;
    direction: string;
    departement: string | null;
    site: string;
    contrat: string;
    entree: string;
    anciennete: string;
    statut: string;
    photo: boolean;
}

interface HabilitationRecente {
    id: number;
    href: string;
    type: string;
    statut: string;
    beneficiaire: string;
    demandeur: string;
    date: string | null;
}

interface Action {
    libelle: string;
    compte: number;
    href: string;
}

const props = defineProps<{
    tableau: {
        titre: string;
        fiche: Fiche | null;
        habilitations: {
            total: number;
            en_cours: number;
            terminees: number;
        };
        recentes: HabilitationRecente[];
        actions: Action[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tableau de bord', href: dashboard().url },
];

const classeStatut = computed(() => {
    const statut = props.tableau.fiche?.statut;
    if (statut === 'En poste') {
        return 'bg-emerald-50 text-emerald-800';
    }
    if (statut === 'Suspendu' || statut === 'En attente de pointage') {
        return 'bg-amber-50 text-amber-900';
    }
    return 'bg-slate-100 text-slate-800';
});

const initiales = computed(() => {
    const fiche = props.tableau.fiche;
    if (!fiche) {
        return '';
    }
    return `${fiche.prenom?.[0] ?? ''}${fiche.nom?.[0] ?? ''}`.toUpperCase();
});

const faits = computed(() => {
    const fiche = props.tableau.fiche;
    if (!fiche) {
        return [];
    }
    return [
        { icone: Hash, label: 'Matricule', valeur: fiche.matricule || 'Non renseigné' },
        { icone: Building2, label: 'Entité', valeur: fiche.entite },
        { icone: Building2, label: 'Direction', valeur: fiche.direction },
        { icone: MapPin, label: 'Site', valeur: fiche.site },
        { icone: FileCheck, label: 'Contrat', valeur: fiche.contrat },
        { icone: Calendar, label: 'Entrée', valeur: fiche.entree },
    ];
});
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-full bg-[var(--fiche-bg)] px-4 py-6 sm:px-6 sm:py-8">
            <div class="mx-auto flex max-w-6xl flex-col gap-5">
                <header>
                    <h1 class="text-2xl font-bold tracking-tight text-[var(--fiche-ink)]">{{ tableau.titre }}</h1>
                    <p class="mt-1 text-sm text-[var(--fiche-muted)]">
                        {{ tableau.fiche ? `Bonjour ${tableau.fiche.prenom}` : 'Votre espace collaborateur' }}
                    </p>
                </header>

                <section v-if="tableau.fiche" class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-5 shadow-[var(--fiche-shadow)]">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                        <img
                            v-if="tableau.fiche.photo"
                            :src="`/profils/${tableau.fiche.id}/documents/photo`"
                            :alt="`Photo de ${tableau.fiche.prenom} ${tableau.fiche.nom}`"
                            class="h-28 w-36 shrink-0 rounded-xl bg-slate-100 object-contain"
                        />
                        <div v-else class="flex h-28 w-36 shrink-0 items-center justify-center rounded-xl bg-slate-200 text-2xl font-bold text-slate-700" :aria-label="`Initiales de ${tableau.fiche.prenom} ${tableau.fiche.nom}`">
                            {{ initiales }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-xl font-bold text-[var(--fiche-ink)]">{{ tableau.fiche.prenom }} {{ tableau.fiche.nom }}</h2>
                                    <p class="mt-1 text-sm text-[var(--fiche-muted)]">{{ tableau.fiche.fonction }}</p>
                                </div>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold" :class="classeStatut">{{ tableau.fiche.statut }}</span>
                            </div>
                            <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                <div v-for="fait in faits" :key="fait.label" class="min-w-0">
                                    <dt class="flex items-center gap-1.5 text-[13px] text-[var(--fiche-muted)]">
                                        <component :is="fait.icone" class="h-3.5 w-3.5 text-[var(--fiche-accent)]" />
                                        {{ fait.label }}
                                    </dt>
                                    <dd class="mt-0.5 truncate text-sm font-semibold text-[var(--fiche-ink)]">{{ fait.valeur }}</dd>
                                </div>
                            </dl>
                            <p v-if="tableau.fiche.departement" class="mt-3 text-sm text-slate-700">Département · {{ tableau.fiche.departement }}</p>
                            <p class="mt-1 text-sm text-slate-700">Ancienneté · {{ tableau.fiche.anciennete }}</p>
                            <Link
                                :href="tableau.fiche.href"
                                class="mt-4 inline-flex h-10 items-center gap-2 rounded-lg bg-[var(--fiche-accent)] px-3 text-sm font-semibold text-white hover:bg-blue-700"
                            >
                                <IdCard class="h-4 w-4" />
                                Voir ma fiche
                            </Link>
                        </div>
                    </div>
                </section>

                <section v-else class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-6 shadow-[var(--fiche-shadow)]">
                    <h2 class="text-base font-bold text-[var(--fiche-ink)]">Aucune fiche reliée</h2>
                    <p class="mt-2 text-sm text-[var(--fiche-muted)]">Ce compte n’est pas associé à une fiche collaborateur.</p>
                </section>

                <section v-if="tableau.actions.length" class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-5 shadow-[var(--fiche-shadow)]">
                    <h2 class="text-base font-bold text-[var(--fiche-ink)]">À traiter</h2>
                    <ul class="mt-3 divide-y divide-[var(--fiche-border)]">
                        <li v-for="action in tableau.actions" :key="action.libelle">
                            <Link :href="action.href" class="flex items-center justify-between gap-3 py-3 text-sm font-medium text-[var(--fiche-ink)] hover:text-[var(--fiche-accent)]">
                                <span>{{ action.libelle }}</span>
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-[var(--fiche-accent)]">{{ action.compte }}</span>
                            </Link>
                        </li>
                    </ul>
                </section>

                <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <article class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-5 shadow-[var(--fiche-shadow)]">
                        <p class="text-[13px] font-medium text-[var(--fiche-muted)]">Mes habilitations</p>
                        <p class="mt-2 text-3xl font-bold text-[var(--fiche-ink)]">{{ tableau.habilitations.total }}</p>
                    </article>
                    <article class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-5 shadow-[var(--fiche-shadow)]">
                        <p class="text-[13px] font-medium text-[var(--fiche-muted)]">En cours</p>
                        <p class="mt-2 text-3xl font-bold text-[var(--fiche-ink)]">{{ tableau.habilitations.en_cours }}</p>
                    </article>
                    <article class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-5 shadow-[var(--fiche-shadow)]">
                        <p class="text-[13px] font-medium text-[var(--fiche-muted)]">Terminées</p>
                        <p class="mt-2 text-3xl font-bold text-[var(--fiche-ink)]">{{ tableau.habilitations.terminees }}</p>
                    </article>
                </section>

                <section class="rounded-[var(--fiche-radius)] border border-[var(--fiche-border)] bg-white p-5 shadow-[var(--fiche-shadow)]">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-[var(--fiche-ink)]">Habilitations récentes</h2>
                        <Link href="/habilitations" class="text-sm font-semibold text-[var(--fiche-accent)] hover:underline">Voir toutes</Link>
                    </div>
                    <ul v-if="tableau.recentes.length" class="mt-3 divide-y divide-[var(--fiche-border)]">
                        <li v-for="ligne in tableau.recentes" :key="ligne.id">
                            <Link :href="ligne.href" class="flex items-center justify-between gap-3 py-3">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-[var(--fiche-ink)]">{{ ligne.type }} · {{ ligne.beneficiaire }}</span>
                                    <span class="mt-0.5 block text-[13px] text-[var(--fiche-muted)]">{{ ligne.date || 'Date non renseignée' }} · {{ ligne.demandeur }}</span>
                                </span>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ ligne.statut }}</span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-[var(--fiche-muted)]">Aucune habilitation vous concernant.</p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
