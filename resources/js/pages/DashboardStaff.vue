<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BriefcaseBusiness,
    FileCheck,
    FileText,
    IdCard,
    Plane,
    Wallet,
} from 'lucide-vue-next';
import { computed, type Component } from 'vue';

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

interface Raccourci {
    cle: string;
    titre: string;
    sous_titre: string;
    href: string;
    badge?: number | null;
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
        documents?: {
            total: number;
            en_attente: number;
            valides: number;
            refuses: number;
            href: string | null;
        };
        recentes: HabilitationRecente[];
        actions: Action[];
        raccourcis?: Raccourci[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tableau de bord', href: dashboard().url },
];

const iconesRaccourci: Record<string, Component> = {
    fiche: IdCard,
    documents: FileText,
    habilitations: FileCheck,
    avances: Wallet,
    missions: Plane,
};

const initiales = computed(() => {
    const fiche = props.tableau.fiche;
    if (!fiche) {
        return '';
    }
    return `${fiche.prenom?.[0] ?? ''}${fiche.nom?.[0] ?? ''}`.toUpperCase();
});

const metaHero = computed(() => {
    const fiche = props.tableau.fiche;
    if (!fiche) {
        return [];
    }
    return [
        { label: 'Matricule', valeur: fiche.matricule || '—' },
        { label: 'Contrat', valeur: fiche.contrat },
        { label: 'Entrée', valeur: fiche.entree },
        { label: 'Ancienneté', valeur: fiche.anciennete },
        { label: 'Département', valeur: fiche.departement || fiche.direction },
        { label: 'Site', valeur: fiche.site },
    ].filter((ligne) => ligne.valeur && ligne.valeur !== '—' && ligne.valeur !== 'Non renseignée' && ligne.valeur !== 'Non renseigné');
});

const raccourcis = computed(() => props.tableau.raccourcis ?? []);

const aDesHabilitations = computed(
    () => props.tableau.habilitations.total > 0 || props.tableau.recentes.length > 0,
);

const documents = computed(() => props.tableau.documents ?? null);

const resumeHabilitations = computed(() => {
    const h = props.tableau.habilitations;
    if (h.total === 0) {
        return 'Aucune demande pour le moment';
    }
    return `${h.total} au total · ${h.en_cours} en cours · ${h.terminees} terminées`;
});
</script>

<template>
    <Head title="Tableau de bord" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="dash-staff">
            <section class="dash-staff__stage">
                <div class="dash-staff__veil" aria-hidden="true" />
                <div class="dash-staff__orb dash-staff__orb--a" aria-hidden="true" />
                <div class="dash-staff__orb dash-staff__orb--b" aria-hidden="true" />

                <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:py-14">
                    <div v-if="tableau.fiche" class="dash-staff__copy min-w-0">
                        <p class="dash-staff__brand">Cofina · Espace collaborateur</p>
                        <h1 class="dash-staff__hello">
                            Bonjour<br />
                            <span>{{ tableau.fiche.prenom }}</span>
                        </h1>
                        <p class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-[15px] text-white/78">
                            <BriefcaseBusiness class="h-4 w-4 text-[#FDA4AF]" />
                            <span class="font-medium text-white">{{ tableau.fiche.fonction }}</span>
                            <span class="text-white/35">/</span>
                            <span>{{ tableau.fiche.site }}</span>
                            <span class="text-white/35">/</span>
                            <span>{{ tableau.fiche.entite }}</span>
                        </p>

                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            <span class="dash-staff__pill dash-staff__pill--ok">{{ tableau.fiche.statut }}</span>
                            <span v-if="documents && documents.en_attente > 0" class="dash-staff__pill dash-staff__pill--warn">
                                {{ documents.en_attente }} document{{ documents.en_attente > 1 ? 's' : '' }} en attente RH
                            </span>
                            <span v-if="tableau.actions.length" class="dash-staff__pill dash-staff__pill--info">
                                {{ tableau.actions.reduce((n, a) => n + a.compte, 0) }} à valider
                            </span>
                        </div>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <Link :href="tableau.fiche.href" class="dash-staff__cta-primary group">
                                Voir ma fiche
                                <ArrowRight class="h-4 w-4 transition group-hover:translate-x-0.5" />
                            </Link>
                            <Link
                                v-if="documents?.href"
                                :href="documents.href"
                                class="dash-staff__cta-ghost"
                            >
                                Déclarer un document
                            </Link>
                        </div>

                        <dl v-if="metaHero.length" class="dash-staff__meta mt-10">
                            <div v-for="ligne in metaHero" :key="ligne.label" class="dash-staff__meta-item">
                                <dt>{{ ligne.label }}</dt>
                                <dd>{{ ligne.valeur }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div v-else class="dash-staff__copy">
                        <p class="dash-staff__brand">Cofina · Espace collaborateur</p>
                        <h1 class="dash-staff__hello">Bonjour</h1>
                        <p class="mt-4 text-white/75">Aucune fiche collaborateur n’est liée à ce compte.</p>
                    </div>

                    <div v-if="tableau.fiche" class="dash-staff__identity justify-self-center lg:justify-self-end">
                        <div class="dash-staff__frame">
                            <img
                                v-if="tableau.fiche.photo"
                                :src="`/profils/${tableau.fiche.id}/documents/photo`"
                                :alt="`Photo de ${tableau.fiche.prenom} ${tableau.fiche.nom}`"
                                class="dash-staff__photo"
                            />
                            <div v-else class="dash-staff__photo dash-staff__photo--initiales" :aria-label="`Initiales de ${tableau.fiche.prenom} ${tableau.fiche.nom}`">
                                {{ initiales }}
                            </div>
                            <div class="dash-staff__identity-caption">
                                <p class="truncate text-lg font-semibold text-white">{{ tableau.fiche.prenom }} {{ tableau.fiche.nom }}</p>
                                <p class="truncate text-sm text-white/70">{{ tableau.fiche.fonction }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="relative z-[1] mx-auto -mt-8 max-w-6xl px-4 pb-12 sm:-mt-10 sm:px-6 sm:pb-16">
                <section v-if="tableau.actions.length" class="dash-staff__sheet mb-5 overflow-hidden">
                    <div class="border-b border-[#ECE7E4] px-5 py-4 sm:px-6">
                        <h2 class="text-sm font-semibold tracking-wide text-[#1C1917] uppercase">À traiter maintenant</h2>
                    </div>
                    <ul>
                        <li v-for="action in tableau.actions" :key="action.libelle" class="border-b border-[#F5F2F0] last:border-0">
                            <Link :href="action.href" class="group flex items-center justify-between gap-3 px-5 py-4 sm:px-6">
                                <span class="text-sm font-medium text-[#1C1917] group-hover:text-[#9F1239]">{{ action.libelle }}</span>
                                <span class="inline-flex items-center gap-2">
                                    <span class="rounded-full bg-[#9F1239] px-2.5 py-0.5 text-xs font-bold text-white">{{ action.compte }}</span>
                                    <ArrowRight class="h-4 w-4 text-[#A8A29E] transition group-hover:translate-x-0.5 group-hover:text-[#9F1239]" />
                                </span>
                            </Link>
                        </li>
                    </ul>
                </section>

                <section v-if="raccourcis.length" class="dash-staff__sheet p-3 sm:p-4">
                    <h2 class="sr-only">Raccourcis</h2>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <Link
                            v-for="item in raccourcis"
                            :key="item.cle"
                            :href="item.href"
                            class="dash-staff__tile group"
                        >
                            <span class="dash-staff__tile-icon">
                                <component :is="iconesRaccourci[item.cle] || FileCheck" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span class="block text-sm font-semibold text-[#1C1917] group-hover:text-[#9F1239]">{{ item.titre }}</span>
                                    <span
                                        v-if="item.badge"
                                        class="rounded-full bg-[#9F1239] px-1.5 py-0.5 text-[10px] font-bold text-white"
                                    >
                                        {{ item.badge }}
                                    </span>
                                </span>
                                <span class="mt-0.5 block truncate text-[13px] text-[#78716C]">{{ item.sous_titre }}</span>
                            </span>
                            <ArrowRight class="h-4 w-4 shrink-0 text-[#D6D3D1] transition group-hover:translate-x-0.5 group-hover:text-[#9F1239]" />
                        </Link>
                    </div>
                </section>

                <section v-if="aDesHabilitations" class="dash-staff__sheet mt-5 overflow-hidden">
                    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[#ECE7E4] px-5 py-4 sm:px-6">
                        <div>
                            <h2 class="text-base font-semibold text-[#1C1917]">Habilitations récentes</h2>
                            <p class="mt-0.5 text-sm text-[#78716C]">{{ resumeHabilitations }}</p>
                        </div>
                        <Link href="/habilitations" class="text-sm font-semibold text-[#9F1239] hover:underline">Voir toutes</Link>
                    </div>
                    <ul class="divide-y divide-[#F5F2F0] px-5 sm:px-6">
                        <li v-for="ligne in tableau.recentes" :key="ligne.id">
                            <Link :href="ligne.href" class="group flex items-center justify-between gap-3 py-3.5">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-[#1C1917] group-hover:text-[#9F1239]">
                                        {{ ligne.type }} · {{ ligne.beneficiaire }}
                                    </span>
                                    <span class="mt-0.5 block text-[13px] text-[#78716C]">
                                        {{ ligne.date || 'Date non renseignée' }} · {{ ligne.demandeur }}
                                    </span>
                                </span>
                                <span class="shrink-0 rounded-full bg-[#F5F5F4] px-2.5 py-1 text-xs font-semibold text-[#44403C]">
                                    {{ ligne.statut }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.dash-staff {
    min-height: 100%;
    background:
        radial-gradient(900px 320px at 80% 0%, rgb(159 18 57 / 0.08), transparent 55%),
        linear-gradient(180deg, #f7f4f2 0%, #f3efeC 45%, #fafaf9 100%);
    color: #1c1917;
}

.dash-staff__stage {
    position: relative;
    overflow: hidden;
    background:
        linear-gradient(160deg, #3f0a1a 0%, #9f1239 42%, #7f1d1d 78%, #450a0a 100%);
    animation: dash-in 0.65s ease-out both;
}

.dash-staff__veil {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(90deg, rgb(28 25 23 / 0.35), transparent 55%),
        url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
}

.dash-staff__orb {
    position: absolute;
    border-radius: 9999px;
    filter: blur(40px);
    pointer-events: none;
}

.dash-staff__orb--a {
    width: 280px;
    height: 280px;
    top: -80px;
    right: 12%;
    background: rgb(253 164 175 / 0.28);
    animation: dash-float 7s ease-in-out infinite;
}

.dash-staff__orb--b {
    width: 220px;
    height: 220px;
    bottom: -90px;
    left: 8%;
    background: rgb(127 29 29 / 0.45);
    animation: dash-float 9s ease-in-out infinite reverse;
}

.dash-staff__brand {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: rgb(255 255 255 / 0.62);
}

.dash-staff__hello {
    margin-top: 0.85rem;
    font-family: 'Iowan Old Style', 'Palatino Linotype', Palatino, Georgia, serif;
    font-size: clamp(2.6rem, 6vw, 4.25rem);
    font-weight: 600;
    line-height: 0.98;
    letter-spacing: -0.03em;
    color: #fff;
    animation: dash-rise 0.75s ease-out 0.05s both;
}

.dash-staff__hello span {
    color: #fecdd3;
}

.dash-staff__pill {
    display: inline-flex;
    align-items: center;
    border-radius: 9999px;
    padding: 0.3rem 0.75rem;
    font-size: 12px;
    font-weight: 600;
    backdrop-filter: blur(8px);
}

.dash-staff__pill--ok {
    background: rgb(16 185 129 / 0.18);
    color: #d1fae5;
    box-shadow: inset 0 0 0 1px rgb(52 211 153 / 0.28);
}

.dash-staff__pill--warn {
    background: rgb(245 158 11 / 0.18);
    color: #fde68a;
    box-shadow: inset 0 0 0 1px rgb(251 191 36 / 0.28);
}

.dash-staff__pill--info {
    background: rgb(255 255 255 / 0.12);
    color: #fff;
    box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.2);
}

.dash-staff__cta-primary {
    display: inline-flex;
    height: 2.75rem;
    align-items: center;
    gap: 0.5rem;
    border-radius: 9999px;
    background: #fff;
    padding: 0 1.25rem;
    font-size: 0.875rem;
    font-weight: 700;
    color: #9f1239;
    transition: transform 0.2s ease, background 0.2s ease;
}

.dash-staff__cta-primary:hover {
    background: #fff1f2;
    transform: translateY(-1px);
}

.dash-staff__cta-ghost {
    display: inline-flex;
    height: 2.75rem;
    align-items: center;
    border-radius: 9999px;
    border: 1px solid rgb(255 255 255 / 0.28);
    background: rgb(255 255 255 / 0.06);
    padding: 0 1.2rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: #fff;
    backdrop-filter: blur(8px);
    transition: background 0.2s ease;
}

.dash-staff__cta-ghost:hover {
    background: rgb(255 255 255 / 0.12);
}

.dash-staff__meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem 1.25rem;
    border-top: 1px solid rgb(255 255 255 / 0.14);
    padding-top: 1.25rem;
}

@media (min-width: 640px) {
    .dash-staff__meta {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

.dash-staff__meta-item dt {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: rgb(255 255 255 / 0.5);
}

.dash-staff__meta-item dd {
    margin-top: 0.2rem;
    font-size: 0.95rem;
    font-weight: 600;
    color: #fff;
}

.dash-staff__identity {
    animation: dash-rise 0.8s ease-out 0.12s both;
}

.dash-staff__frame {
    position: relative;
    width: min(100%, 20rem);
    overflow: hidden;
    border-radius: 1.75rem;
    box-shadow:
        0 0 0 1px rgb(255 255 255 / 0.18),
        0 28px 60px rgb(28 25 23 / 0.35);
    background: linear-gradient(160deg, #be123c, #7f1d1d);
}

.dash-staff__photo {
    display: block;
    aspect-ratio: 4 / 5;
    width: 100%;
    object-fit: cover;
}

.dash-staff__photo--initiales {
    display: grid;
    place-items: center;
    font-family: 'Iowan Old Style', Palatino, Georgia, serif;
    font-size: 4.5rem;
    font-weight: 600;
    letter-spacing: -0.04em;
    color: #fff;
}

.dash-staff__identity-caption {
    position: absolute;
    inset: auto 0 0 0;
    padding: 3.5rem 1.15rem 1.15rem;
    background: linear-gradient(180deg, transparent, rgb(28 25 23 / 0.78));
}

.dash-staff__sheet {
    border: 1px solid #ece7e4;
    border-radius: 1.35rem;
    background: rgb(255 255 255 / 0.92);
    box-shadow:
        0 1px 2px rgb(28 25 23 / 0.04),
        0 18px 40px rgb(28 25 23 / 0.05);
    backdrop-filter: blur(10px);
    animation: dash-rise 0.65s ease-out 0.18s both;
}

.dash-staff__tile {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    border-radius: 1rem;
    padding: 0.95rem 1rem;
    transition: background 0.2s ease, transform 0.2s ease;
}

.dash-staff__tile:hover {
    background: #fff7f8;
    transform: translateY(-1px);
}

.dash-staff__tile-icon {
    display: grid;
    height: 2.5rem;
    width: 2.5rem;
    place-items: center;
    border-radius: 0.9rem;
    background: #fff1f2;
    color: #9f1239;
}

@keyframes dash-in {
    from {
        opacity: 0.7;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@keyframes dash-rise {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@keyframes dash-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(12px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .dash-staff__stage,
    .dash-staff__hello,
    .dash-staff__identity,
    .dash-staff__sheet,
    .dash-staff__orb,
    .dash-staff__tile,
    .dash-staff__cta-primary {
        animation: none !important;
        transition: none !important;
    }
}
</style>
