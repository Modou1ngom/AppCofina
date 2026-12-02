<script setup lang="ts">
import IconeCollaborateurs from '@/components/icones/IconeCollaborateurs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight, Building2, CalendarDays, CheckCircle2, ChevronRight, History, Home, KeyRound, Landmark, Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Variation {
    sens: 'hausse' | 'baisse' | 'stable';
    texte: string;
}

interface Kpi {
    cle: string;
    libelle: string;
    disponible: boolean;
    valeur: string;
    variation: Variation | null;
    sparkline: number[] | null;
    aide?: string | null;
}

interface Ligne {
    libelle: string;
    valeur: number;
    href?: string | null;
}

interface Segment {
    libelle: string;
    valeur: number;
    part: number;
    couleur: string;
    href?: string;
}

interface Personne {
    id: number;
    initiales: string;
    nom: string;
    detail: string;
    date: string;
    href: string;
}

interface DepartementArbre {
    id: number;
    nom: string;
    effectif: number;
    responsable: string | null;
    href: string | null;
}

interface DirectionArbre extends DepartementArbre {
    departements: DepartementArbre[];
}

interface RattacheDg {
    id: number;
    nom: string;
    fonction: string | null;
    href: string | null;
}

interface DirectionGenerale {
    nom: string;
    responsable: string | null;
    href: string | null;
    effectif_direct: number;
    rattaches: RattacheDg[];
    departements: DepartementArbre[];
}

interface Alerte {
    cle: string;
    libelle: string;
    compte: number;
    ton: 'rouge' | 'orange' | 'bleu';
    href: string;
    toujours?: boolean;
}

interface Props {
    tableau: {
        titre: string;
        prenom: string;
        date: string;
        mois: number;
        annee: number;
        mois_options: { valeur: number; libelle: string }[];
        annees: number[];
        rienATraiter: boolean;
        alertes: Alerte[];
        kpis: Kpi[];
        graphiques: {
            directions: {
                titre: string;
                lignes: Ligne[];
                vide: boolean;
                note?: string | null;
                arbre: DirectionArbre[];
                direction_generale: DirectionGenerale;
                departements_sans_direction: DepartementArbre[];
            };
            contrats: { titre: string; total: number; segments: Segment[]; vide: boolean };
            evolution: { titre: string; points: Ligne[]; vide: boolean };
            sites: { titre: string; lignes: Ligne[]; vide: boolean };
            ages: { titre: string; lignes: Ligne[]; vide: boolean };
            anciennete: { titre: string; moyenne: string | null; total: number; segments: Segment[]; vide: boolean };
            nationalites: {
                titre: string;
                total: number;
                href: string;
                lignes: { libelle: string; valeur: number; drapeau: string | null; href: string }[];
                vide: boolean;
            };
            front_back: {
                titre: string;
                lignes: {
                    libelle: string;
                    front: number;
                    back: number;
                    total: number;
                    href: string;
                    href_front: string;
                    href_back: string;
                }[];
                front: number;
                back: number;
                total: number;
                part_front: number;
                part_back: number;
                href: string;
                href_front: string;
                href_back: string;
                vide: boolean;
            };
            categories: {
                titre: string;
                lignes: {
                    libelle: string;
                    f: number;
                    h: number;
                    total: number;
                    part: number;
                    href: string;
                    href_f: string;
                    href_h: string;
                }[];
                femmes: number;
                hommes: number;
                total: number;
                href: string;
                href_f: string;
                href_h: string;
                vide: boolean;
            };
            contrats_genre: {
                titre: string;
                lignes: {
                    libelle: string;
                    f: number;
                    h: number;
                    total: number;
                    part: number;
                    href: string;
                    href_f: string;
                    href_h: string;
                }[];
                femmes: number;
                hommes: number;
                total: number;
                href: string;
                href_f: string;
                href_h: string;
                vide: boolean;
            };
        };
        masse: { total: number | null; couverts: number; effectif: number };
        genres: { libelle: string; valeur: number; href: string }[];
        effectifs_globaux: {
            total: number;
            contrats: { libelle: string; cle: string; valeur: number; part: number; couleur: string; href: string }[];
            genres: { f: number; h: number; part_f: number; part_h: number; href_f: string; href_h: string };
            age_moyen: number | null;
            anciennete_moyenne: number | null;
        };
        activite: {
            cle: string;
            titre: string;
            voirTout: string;
            vide: { texte: string; action: string; href: string };
            lignes: Personne[];
        }[];
        habilitations: {
            visible: boolean;
            href: string;
            items: { id: number; beneficiaire: string; demandeur: string; statut: string; date: string | null; href: string }[];
        };
    };
    structurePersonnelle?: { type: string; nom: string } | null;
}

const props = defineProps<Props>();
const chargement = ref(false);
const onglet = ref('apercu');

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tableau de bord', href: dashboard().url }];

const salutation = computed(() => {
    const prenom = props.tableau.prenom?.trim();

    return prenom ? `Bonjour ${prenom}, voici votre vue du ${props.tableau.date}` : `Bonjour, voici votre vue du ${props.tableau.date}`;
});

const onglets = computed(() =>
    [
        { id: 'apercu', label: "Vue d'ensemble", icone: Home, visible: true },
        { id: 'directions', label: 'Directions', icone: Landmark, visible: true },
        { id: 'mouvements', label: 'Mouvements', icone: History, visible: true },
        { id: 'habilitations', label: 'Habilitations', icone: KeyRound, visible: props.tableau.habilitations.visible },
    ].filter((item) => item.visible),
);

const frontBack = computed(() => props.tableau.graphiques.front_back);
const categories = computed(() => props.tableau.graphiques.categories);
const contratsGenre = computed(() => props.tableau.graphiques.contrats_genre);
const effectifsGlobaux = computed(() => props.tableau.effectifs_globaux);
const alertesActives = computed(() => props.tableau.alertes.filter((alerte) => alerte.toujours || alerte.compte > 0));

const tons: Record<string, { wrap: string; pastille: string; chiffre: string }> = {
    rouge: {
        wrap: 'border-[#FECACA]/40 bg-gradient-to-r from-[#FEF2F2] to-white',
        pastille: 'bg-[#DC2626]',
        chiffre: 'text-[#991B1B]',
    },
    orange: {
        wrap: 'border-[#FDE68A]/50 bg-gradient-to-r from-[#FFFBEB] to-white',
        pastille: 'bg-[#D97706]',
        chiffre: 'text-[#92400E]',
    },
    bleu: {
        wrap: 'border-[#BFDBFE]/50 bg-gradient-to-r from-[#EFF6FF] to-white',
        pastille: 'bg-[#2563EB]',
        chiffre: 'text-[#1E40AF]',
    },
};

const changerFiltre = (cle: 'mois' | 'annee', valeur: string) => {
    chargement.value = true;
    router.get(
        dashboard().url,
        {
            ...(props.structurePersonnelle ? { vue: 'rh' } : {}),
            mois: cle === 'mois' ? valeur : props.tableau.mois,
            annee: cle === 'annee' ? valeur : props.tableau.annee,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onFinish: () => {
                chargement.value = false;
            },
        },
    );
};

const donutAnciennete = computed(() => {
    const rayon = 46;
    const tour = 2 * Math.PI * rayon;
    const ecart = 4;
    let curseur = 0;

    return props.tableau.graphiques.anciennete.segments
        .filter((segment) => segment.valeur > 0)
        .map((segment) => {
            const longueur = Math.max((segment.part / 100) * tour - ecart, 0);
            const trace = { ...segment, rayon, longueur, reste: tour - longueur, decalage: -curseur };
            curseur += longueur + ecart;

            return trace;
        });
});

const maximum = (lignes: { valeur: number }[]) => Math.max(...lignes.map((ligne) => ligne.valeur), 1);

const directionsVisibles = computed(() => props.tableau.graphiques.directions.lignes.filter((ligne) => ligne.valeur > 0));
const maxNationalite = computed(() => maximum(props.tableau.graphiques.nationalites.lignes));

const directementRattaches = (direction: DirectionArbre) =>
    Math.max(0, direction.effectif - direction.departements.reduce((total, departement) => total + departement.effectif, 0));

const carte = 'rounded-2xl border border-[#E8EEF5] bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_8px_24px_rgba(15,23,42,0.04)]';
const titreSection = 'mb-5 flex items-center gap-2.5 text-[13px] font-semibold tracking-wide text-[#0F172A]';
const badgeNumero = 'grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[#DC2626] text-[11px] font-bold text-white';
</script>

<template>
    <Head title="Tableau de bord RH" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative flex flex-col gap-6 overflow-hidden bg-[#F4F7FB] p-4 md:p-6">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-56 bg-[radial-gradient(ellipse_at_top,_rgba(220,38,38,0.08),_transparent_55%),linear-gradient(180deg,#EEF3F9_0%,#F4F7FB_100%)]" />

            <header class="relative flex min-w-0 flex-col gap-4 xl:flex-row xl:items-center xl:justify-between xl:gap-6">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-[#DC2626] text-white shadow-[0_10px_30px_rgba(220,38,38,0.28)]">
                        <IconeCollaborateurs class="h-7 w-9" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#94A3B8]">Ressources humaines</p>
                        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0F172A]">{{ tableau.titre }}</h1>
                        <p class="mt-1 text-sm text-[#64748B]">{{ salutation }}</p>
                        <Link v-if="structurePersonnelle" :href="dashboard().url" class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-[#1D4ED8]">
                            Tableau de bord {{ structurePersonnelle.type === 'Direction' ? 'de la direction' : 'du département' }} {{ structurePersonnelle.nom }}
                            <ArrowRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                <section v-show="onglet === 'apercu'" :class="[carte, 'min-w-0 flex-1 !p-3.5 xl:max-w-[min(100%,58rem)]']">
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[7.75rem_minmax(0,1.4fr)_minmax(0,1.05fr)_6.75rem_7rem] xl:items-center xl:gap-0">
                        <div class="flex items-center gap-2.5 xl:border-r xl:border-[#E8EEF5] xl:pr-3.5">
                            <IconeCollaborateurs class="h-7 w-9 shrink-0 text-[#2563EB]" />
                            <div>
                                <p class="text-2xl font-bold tabular-nums leading-none text-[#0F172A]">{{ effectifsGlobaux.total }}</p>
                                <p class="mt-1 text-[12px] text-[#64748B]">Effectif global</p>
                            </div>
                        </div>

                        <div class="xl:border-r xl:border-[#E8EEF5] xl:px-3.5">
                            <div class="grid gap-2" :style="{ gridTemplateColumns: `repeat(${Math.max(effectifsGlobaux.contrats.length, 1)}, minmax(0, 1fr))` }">
                                <Link
                                    v-for="contrat in effectifsGlobaux.contrats"
                                    :key="contrat.cle"
                                    :href="contrat.href"
                                    class="min-w-0 rounded-lg px-0.5 py-0.5 transition hover:bg-[#F8FAFC]"
                                >
                                    <p class="text-lg font-bold tabular-nums leading-none text-[#0F172A]">{{ contrat.valeur }}</p>
                                    <p class="mt-1 truncate text-[11px] text-[#64748B]">{{ contrat.libelle }}</p>
                                </Link>
                            </div>
                            <div class="mt-2 flex h-1.5 overflow-hidden rounded-full bg-[#EEF2F7]">
                                <div
                                    v-for="contrat in effectifsGlobaux.contrats"
                                    :key="`bar-${contrat.cle}`"
                                    class="h-full first:rounded-l-full last:rounded-r-full"
                                    :style="{ width: `${contrat.part}%`, background: contrat.couleur }"
                                />
                            </div>
                            <div
                                class="mt-1.5 grid gap-2 text-center text-[11px] font-semibold tabular-nums text-[#64748B]"
                                :style="{ gridTemplateColumns: `repeat(${Math.max(effectifsGlobaux.contrats.length, 1)}, minmax(0, 1fr))` }"
                            >
                                <span v-for="contrat in effectifsGlobaux.contrats" :key="`pct-${contrat.cle}`">{{ contrat.part }}%</span>
                            </div>
                        </div>

                        <div class="xl:border-r xl:border-[#E8EEF5] xl:px-3.5">
                            <div class="grid grid-cols-2 gap-3">
                                <Link :href="effectifsGlobaux.genres.href_f" class="flex min-w-0 items-center gap-2 rounded-lg px-0.5 py-0.5 transition hover:bg-[#F8FAFC]">
                                    <svg viewBox="0 0 24 24" class="h-6 w-6 shrink-0 text-[#EC4899]" fill="currentColor" aria-hidden="true">
                                        <circle cx="12" cy="4.2" r="2.5" />
                                        <path d="M7.2 9.4c1.1-.7 2.5-1.1 4.8-1.1s3.7.4 4.8 1.1c.6.4.9 1 .9 1.7 0 .3-.1.5-.2.7L14.8 20.2c-.15.4-.55.7-1 .7h-3.6c-.45 0-.85-.3-1-.7L6.5 11.8c-.1-.2-.2-.4-.2-.7 0-.7.3-1.3.9-1.7Z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="text-lg font-bold tabular-nums leading-none text-[#0F172A]">{{ effectifsGlobaux.genres.f }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-[#64748B]">Femmes</p>
                                    </div>
                                </Link>
                                <Link :href="effectifsGlobaux.genres.href_h" class="flex min-w-0 items-center gap-2 rounded-lg px-0.5 py-0.5 transition hover:bg-[#F8FAFC]">
                                    <svg viewBox="0 0 24 24" class="h-6 w-6 shrink-0 text-[#3B82F6]" fill="currentColor" aria-hidden="true">
                                        <circle cx="12" cy="4.2" r="2.5" />
                                        <path d="M9 9.2h6c.8 0 1.4.6 1.4 1.4V14h-1.7v6.5h-5.4V14H7.6v-3.4c0-.8.6-1.4 1.4-1.4Z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="text-lg font-bold tabular-nums leading-none text-[#0F172A]">{{ effectifsGlobaux.genres.h }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-[#64748B]">Hommes</p>
                                    </div>
                                </Link>
                            </div>
                            <div class="mt-2 flex gap-2">
                                <div class="min-w-0" :style="{ flexGrow: Math.max(effectifsGlobaux.genres.part_f, 1), flexBasis: 0 }">
                                    <div class="h-1.5 rounded-full bg-[#EC4899]" />
                                    <p class="mt-1 text-center text-[12px] font-bold tabular-nums text-[#0F172A]">{{ effectifsGlobaux.genres.part_f }}%</p>
                                </div>
                                <div class="min-w-0" :style="{ flexGrow: Math.max(effectifsGlobaux.genres.part_h, 1), flexBasis: 0 }">
                                    <div class="h-1.5 rounded-full bg-[#3B82F6]" />
                                    <p class="mt-1 text-center text-[12px] font-bold tabular-nums text-[#0F172A]">{{ effectifsGlobaux.genres.part_h }}%</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 xl:border-r xl:border-[#E8EEF5] xl:px-3.5">
                            <CalendarDays class="h-5 w-5 shrink-0 text-[#1D4ED8]" stroke-width="1.75" />
                            <div>
                                <p class="text-2xl font-bold tabular-nums leading-none text-[#0F172A]">{{ effectifsGlobaux.age_moyen ?? '—' }}</p>
                                <p class="mt-1 text-[12px] text-[#64748B]">Âge moyen</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 xl:pl-3.5">
                            <Star class="h-5 w-5 shrink-0 fill-[#F59E0B] text-[#F59E0B]" />
                            <div>
                                <p class="text-2xl font-bold tabular-nums leading-none text-[#0F172A]">{{ effectifsGlobaux.anciennete_moyenne ?? '—' }}</p>
                                <p class="mt-1 text-[12px] text-[#64748B]">Ancienneté moyenne</p>
                            </div>
                        </div>
                    </div>
                </section>
            </header>

            <div class="relative flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <nav class="flex flex-wrap gap-1 border-b border-[#E2E8F0]">
                    <button
                        v-for="item in onglets"
                        :key="item.id"
                        type="button"
                        class="inline-flex items-center gap-2 border-b-2 px-3.5 py-2.5 text-sm font-medium transition"
                        :class="onglet === item.id ? 'border-[#DC2626] text-[#DC2626]' : 'border-transparent text-[#64748B] hover:text-[#0F172A]'"
                        @click="onglet = item.id"
                    >
                        <component :is="item.icone" class="h-4 w-4" />
                        {{ item.label }}
                    </button>
                </nav>
                <div class="flex flex-wrap items-end gap-4 text-sm text-[#0F2744]">
                    <label class="inline-flex flex-col gap-1.5">
                        <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold">
                            <CalendarDays class="h-4 w-4 text-[#2563EB]" />
                            Mois
                        </span>
                        <select
                            class="h-10 min-w-[10rem] rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm font-medium text-[#0F172A] shadow-sm"
                            :value="tableau.mois"
                            @change="changerFiltre('mois', ($event.target as HTMLSelectElement).value)"
                        >
                            <option v-for="option in tableau.mois_options" :key="option.valeur" :value="option.valeur">{{ option.libelle }}</option>
                        </select>
                    </label>
                    <label class="inline-flex flex-col gap-1.5">
                        <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold">
                            <CalendarDays class="h-4 w-4 text-[#2563EB]" />
                            Année
                        </span>
                        <select
                            class="h-10 min-w-[7.5rem] rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm font-medium text-[#0F172A] shadow-sm"
                            :value="tableau.annee"
                            @change="changerFiltre('annee', ($event.target as HTMLSelectElement).value)"
                        >
                            <option v-for="annee in tableau.annees" :key="annee" :value="annee">{{ annee }}</option>
                        </select>
                    </label>
                </div>
            </div>

            <div v-show="onglet === 'apercu'" class="relative flex flex-col gap-4" :class="{ 'opacity-60': chargement }">
                <section :class="carte">
                    <h2 :class="titreSection"><span :class="badgeNumero">1</span>À traiter</h2>
                    <p v-if="alertesActives.length === 0" class="flex items-center gap-2 rounded-xl bg-[#F0FDF4] px-3 py-3 text-sm text-[#15803D]">
                        <CheckCircle2 class="h-4 w-4" />
                        Rien à traiter pour le moment.
                    </p>
                    <div v-else class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-4">
                        <Link
                            v-for="alerte in alertesActives"
                            :key="alerte.cle"
                            :href="alerte.href"
                            class="group flex items-center gap-3 rounded-xl border px-3 py-2.5 transition hover:-translate-y-0.5 hover:shadow-md"
                            :class="tons[alerte.ton].wrap"
                        >
                            <span class="h-9 w-1 shrink-0 rounded-full" :class="tons[alerte.ton].pastille" />
                            <div class="min-w-0 flex-1">
                                <p class="text-[12px] font-medium leading-snug text-[#0F172A]">{{ alerte.libelle }}</p>
                                <p class="mt-0.5 text-xl font-semibold tabular-nums tracking-tight" :class="tons[alerte.ton].chiffre">{{ alerte.compte }}</p>
                            </div>
                            <ArrowRight class="h-4 w-4 shrink-0 opacity-50 transition group-hover:translate-x-0.5" :class="tons[alerte.ton].chiffre" />
                        </Link>
                    </div>
                </section>

                <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,0.95fr)] xl:items-stretch">
                    <section :class="[carte, 'flex h-full min-w-0 flex-col !p-4']">
                        <h2 :class="[titreSection, '!mb-3 min-h-10 shrink-0 items-start text-[12px] leading-snug']">
                            <span :class="badgeNumero">2</span>
                            <span>{{ categories.titre }}</span>
                        </h2>
                        <p v-if="categories.vide" class="text-sm text-[#64748B]">Aucune catégorie renseignée.</p>
                        <div v-else class="min-h-0 flex-1 overflow-x-auto rounded-xl border border-[#E2E8F0]">
                            <table class="w-full min-w-[22rem] table-fixed text-[12px]">
                                <thead class="bg-[#0F2744] text-white">
                                    <tr>
                                        <th class="w-[32%] px-2 py-2 text-left text-[10px] font-semibold uppercase tracking-wide">Catégorie</th>
                                        <th class="w-[17%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Femmes</th>
                                        <th class="w-[17%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Hommes</th>
                                        <th class="w-[14%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Total</th>
                                        <th class="w-[20%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">% total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(ligne, index) in categories.lignes"
                                        :key="ligne.libelle"
                                        class="border-t border-[#F1F5F9]"
                                        :class="index % 2 === 1 ? 'bg-[#F8FAFC]' : 'bg-white'"
                                    >
                                        <td class="truncate px-2 py-1.5 font-medium text-[#0F172A]">
                                            <Link :href="ligne.href" class="hover:text-[#1D4ED8] hover:underline">{{ ligne.libelle }}</Link>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums">
                                            <Link v-if="ligne.f > 0" :href="ligne.href_f" class="text-[#334155] hover:text-[#1D4ED8] hover:underline">{{ ligne.f }}</Link>
                                            <span v-else class="text-[#94A3B8]">0</span>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums">
                                            <Link v-if="ligne.h > 0" :href="ligne.href_h" class="text-[#334155] hover:text-[#1D4ED8] hover:underline">{{ ligne.h }}</Link>
                                            <span v-else class="text-[#94A3B8]">0</span>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums">
                                            <Link v-if="ligne.total > 0" :href="ligne.href" class="font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">{{ ligne.total }}</Link>
                                            <span v-else class="font-semibold text-[#94A3B8]">0</span>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums text-[#64748B]">{{ ligne.part }}%</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-[#0F2744] text-white">
                                        <td class="px-2 py-2 font-semibold">
                                            <Link :href="categories.href" class="hover:underline">Total</Link>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">
                                            <Link v-if="categories.femmes > 0" :href="categories.href_f" class="hover:underline">{{ categories.femmes }}</Link>
                                            <span v-else>0</span>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">
                                            <Link v-if="categories.hommes > 0" :href="categories.href_h" class="hover:underline">{{ categories.hommes }}</Link>
                                            <span v-else>0</span>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">
                                            <Link v-if="categories.total > 0" :href="categories.href" class="hover:underline">{{ categories.total }}</Link>
                                            <span v-else>0</span>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">100%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section :class="[carte, 'flex h-full min-w-0 flex-col !p-4']">
                        <h2 :class="[titreSection, '!mb-3 min-h-10 shrink-0 items-start text-[12px] leading-snug']">
                            <span :class="badgeNumero">3</span>
                            <span>{{ contratsGenre.titre }}</span>
                        </h2>
                        <p v-if="contratsGenre.vide" class="text-sm text-[#64748B]">Aucun contrat renseigné.</p>
                        <div v-else class="min-h-0 flex-1 overflow-x-auto rounded-xl border border-[#E2E8F0]">
                            <table class="w-full min-w-[22rem] table-fixed text-[12px]">
                                <thead class="bg-[#0F2744] text-white">
                                    <tr>
                                        <th class="w-[32%] px-2 py-2 text-left text-[10px] font-semibold uppercase tracking-wide">Contrat</th>
                                        <th class="w-[17%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Femmes</th>
                                        <th class="w-[17%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Hommes</th>
                                        <th class="w-[14%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Total</th>
                                        <th class="w-[20%] px-1.5 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">% total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(ligne, index) in contratsGenre.lignes"
                                        :key="ligne.libelle"
                                        class="border-t border-[#F1F5F9]"
                                        :class="index % 2 === 1 ? 'bg-[#F8FAFC]' : 'bg-white'"
                                    >
                                        <td class="truncate px-2 py-1.5 font-medium text-[#0F172A]">
                                            <Link :href="ligne.href" class="hover:text-[#1D4ED8] hover:underline">{{ ligne.libelle }}</Link>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums">
                                            <Link v-if="ligne.f > 0" :href="ligne.href_f" class="text-[#334155] hover:text-[#1D4ED8] hover:underline">{{ ligne.f }}</Link>
                                            <span v-else class="text-[#94A3B8]">0</span>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums">
                                            <Link v-if="ligne.h > 0" :href="ligne.href_h" class="text-[#334155] hover:text-[#1D4ED8] hover:underline">{{ ligne.h }}</Link>
                                            <span v-else class="text-[#94A3B8]">0</span>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums">
                                            <Link v-if="ligne.total > 0" :href="ligne.href" class="font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">{{ ligne.total }}</Link>
                                            <span v-else class="font-semibold text-[#94A3B8]">0</span>
                                        </td>
                                        <td class="px-1.5 py-1.5 text-center tabular-nums text-[#64748B]">{{ ligne.part }}%</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-[#0F2744] text-white">
                                        <td class="px-2 py-2 font-semibold">
                                            <Link :href="contratsGenre.href" class="hover:underline">Total</Link>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">
                                            <Link v-if="contratsGenre.femmes > 0" :href="contratsGenre.href_f" class="hover:underline">{{ contratsGenre.femmes }}</Link>
                                            <span v-else>0</span>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">
                                            <Link v-if="contratsGenre.hommes > 0" :href="contratsGenre.href_h" class="hover:underline">{{ contratsGenre.hommes }}</Link>
                                            <span v-else>0</span>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">
                                            <Link v-if="contratsGenre.total > 0" :href="contratsGenre.href" class="hover:underline">{{ contratsGenre.total }}</Link>
                                            <span v-else>0</span>
                                        </td>
                                        <td class="px-1.5 py-2 text-center font-semibold tabular-nums">100%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section :class="[carte, 'flex h-full min-w-0 flex-col !p-4']">
                        <h2 :class="[titreSection, '!mb-3 min-h-10 shrink-0 items-start text-[12px] leading-snug']">
                            <span :class="badgeNumero">4</span>
                            <span>{{ frontBack.titre }}</span>
                        </h2>
                        <p v-if="frontBack.vide" class="text-sm text-[#64748B]">Aucun Front / Back Office renseigné.</p>
                        <template v-else>
                            <div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
                                <table class="min-w-full text-[12px]">
                                    <thead class="bg-[#0F2744] text-white">
                                        <tr>
                                            <th class="px-2 py-2 text-left text-[10px] font-semibold uppercase tracking-wide">Population</th>
                                            <th class="px-2 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Front Office</th>
                                            <th class="px-2 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Back Office</th>
                                            <th class="px-2 py-2 text-center text-[10px] font-semibold uppercase tracking-wide">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="ligne in frontBack.lignes" :key="ligne.libelle" class="border-t border-[#F1F5F9] even:bg-[#F8FAFC]">
                                            <td class="px-2 py-1.5 font-medium text-[#0F172A]">
                                                <Link :href="ligne.href" class="hover:text-[#1D4ED8] hover:underline">{{ ligne.libelle }}</Link>
                                            </td>
                                            <td class="px-2 py-1.5 text-center tabular-nums">
                                                <Link v-if="ligne.front > 0" :href="ligne.href_front" class="font-medium text-[#334155] hover:text-[#1D4ED8] hover:underline">{{ ligne.front }}</Link>
                                                <span v-else class="text-[#94A3B8]">0</span>
                                            </td>
                                            <td class="px-2 py-1.5 text-center tabular-nums">
                                                <Link v-if="ligne.back > 0" :href="ligne.href_back" class="font-medium text-[#334155] hover:text-[#1D4ED8] hover:underline">{{ ligne.back }}</Link>
                                                <span v-else class="text-[#94A3B8]">0</span>
                                            </td>
                                            <td class="px-2 py-1.5 text-center tabular-nums">
                                                <Link v-if="ligne.total > 0" :href="ligne.href" class="font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">{{ ligne.total }}</Link>
                                                <span v-else class="font-semibold text-[#94A3B8]">0</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-[#0F2744] text-white">
                                            <td class="px-2 py-2 font-semibold">
                                                <Link :href="frontBack.href" class="hover:underline">Total</Link>
                                            </td>
                                            <td class="px-2 py-2 text-center font-semibold tabular-nums">
                                                <Link v-if="frontBack.front > 0" :href="frontBack.href_front" class="hover:underline">{{ frontBack.front }}</Link>
                                                <span v-else>0</span>
                                            </td>
                                            <td class="px-2 py-2 text-center font-semibold tabular-nums">
                                                <Link v-if="frontBack.back > 0" :href="frontBack.href_back" class="hover:underline">{{ frontBack.back }}</Link>
                                                <span v-else>0</span>
                                            </td>
                                            <td class="px-2 py-2 text-center font-semibold tabular-nums">
                                                <Link v-if="frontBack.total > 0" :href="frontBack.href" class="hover:underline">{{ frontBack.total }}</Link>
                                                <span v-else>0</span>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="mt-auto pt-3">
                                <p class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold text-[#0F2744]">
                                    <Home class="h-3.5 w-3.5" />
                                    Ratio Front Back
                                </p>
                                <div class="flex h-8 overflow-hidden rounded-full">
                                    <div
                                        class="flex items-center justify-center bg-[#0F2744] text-[11px] font-bold text-white"
                                        :style="{ width: `${frontBack.part_front}%` }"
                                    >
                                        <span v-if="frontBack.part_front >= 12">{{ frontBack.part_front }}%</span>
                                    </div>
                                    <div
                                        class="flex items-center justify-center bg-[#DC2626] text-[11px] font-bold text-white"
                                        :style="{ width: `${frontBack.part_back}%` }"
                                    >
                                        <span v-if="frontBack.part_back >= 12">{{ frontBack.part_back }}%</span>
                                    </div>
                                </div>
                                <div class="mt-1 flex justify-between text-[10px] font-medium text-[#475569]">
                                    <span>Front Office</span>
                                    <span>Back Office</span>
                                </div>
                            </div>
                        </template>
                    </section>
                </div>

                <div class="grid gap-4 xl:grid-cols-5">
                    <section class="flex min-h-[220px] flex-col rounded-2xl border border-[#E8EEF5] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] xl:col-span-2">
                        <h2 class="mb-2 flex shrink-0 items-center gap-2 text-[12px] font-semibold tracking-wide text-[#0F172A]">
                            <span :class="badgeNumero">5</span>{{ tableau.graphiques.ages.titre }}
                        </h2>
                        <p v-if="tableau.graphiques.ages.vide" class="text-sm text-[#64748B]">Aucun âge renseigné pour les CDI et CDD.</p>
                        <div v-else class="relative min-h-0 flex-1">
                            <div class="pointer-events-none absolute inset-x-0 top-5 bottom-6 flex flex-col justify-between">
                                <div class="border-t border-dashed border-[#E2E8F0]" />
                                <div class="border-t border-dashed border-[#E2E8F0]" />
                                <div class="border-t border-[#E2E8F0]" />
                            </div>
                            <div class="relative flex h-full items-end gap-1.5 px-0.5">
                                <div
                                    v-for="ligne in tableau.graphiques.ages.lignes"
                                    :key="ligne.libelle"
                                    class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1"
                                >
                                    <span class="text-[11px] font-semibold tabular-nums text-[#0F172A]">{{ ligne.valeur }}</span>
                                    <div class="flex w-full flex-1 items-end">
                                        <div
                                            class="mx-auto w-full max-w-10 rounded-t-lg bg-gradient-to-t from-[#1D4ED8] to-[#60A5FA]"
                                            :style="{ height: `${Math.max((ligne.valeur / maximum(tableau.graphiques.ages.lignes)) * 100, ligne.valeur > 0 ? 4 : 0)}%` }"
                                            :title="`${ligne.libelle} : ${ligne.valeur}`"
                                        />
                                    </div>
                                    <span class="shrink-0 text-center text-[10px] leading-tight text-[#64748B]">{{ ligne.libelle }}</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="flex min-h-[220px] flex-col rounded-2xl border border-[#E8EEF5] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] xl:col-span-1">
                        <h2 class="mb-2 flex shrink-0 items-center gap-2 text-[12px] font-semibold tracking-wide text-[#0F172A]">
                            <span :class="badgeNumero">6</span>{{ tableau.graphiques.anciennete.titre }}
                        </h2>
                        <p v-if="tableau.graphiques.anciennete.vide" class="text-sm text-[#64748B]">Aucune date d’entrée renseignée.</p>
                        <div v-else class="flex min-h-0 flex-1 flex-col items-center justify-center gap-3">
                            <div class="relative aspect-square w-full max-w-[9.5rem]">
                                <svg viewBox="0 0 120 120" class="size-full" role="img" :aria-label="`Ancienneté moyenne : ${tableau.graphiques.anciennete.moyenne ?? 'non disponible'}`">
                                    <circle cx="60" cy="60" r="46" fill="none" stroke="#EEF2F7" stroke-width="12" />
                                    <g transform="rotate(-90 60 60)">
                                        <circle
                                            v-for="segment in donutAnciennete"
                                            :key="segment.libelle"
                                            cx="60"
                                            cy="60"
                                            :r="segment.rayon"
                                            fill="none"
                                            :stroke="segment.couleur"
                                            stroke-width="12"
                                            stroke-linecap="round"
                                            :stroke-dasharray="`${segment.longueur} ${segment.reste}`"
                                            :stroke-dashoffset="segment.decalage"
                                        />
                                    </g>
                                </svg>
                                <div class="absolute inset-0 grid place-items-center text-center">
                                    <div>
                                        <p class="text-base font-semibold leading-none text-[#0F172A]">{{ tableau.graphiques.anciennete.moyenne ?? '—' }}</p>
                                        <p class="mt-0.5 text-[9px] font-semibold uppercase tracking-wide text-[#94A3B8]">Moy.</p>
                                    </div>
                                </div>
                            </div>
                            <ul class="w-full space-y-1">
                                <li v-for="segment in tableau.graphiques.anciennete.segments" :key="segment.libelle" class="flex items-center justify-between gap-2 text-[12px]">
                                    <span class="flex min-w-0 items-center gap-1.5 text-[#334155]">
                                        <span class="h-2 w-2 shrink-0 rounded-full" :style="{ background: segment.couleur }"></span>
                                        <span class="truncate">{{ segment.libelle }}</span>
                                    </span>
                                    <span class="tabular-nums font-medium text-[#0F172A]">{{ segment.part.toString().replace('.', ',') }}%</span>
                                </li>
                            </ul>
                        </div>
                    </section>

                    <section class="flex min-h-[220px] flex-col rounded-2xl border border-[#E8EEF5] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] xl:col-span-2">
                        <h2 class="mb-2 flex shrink-0 items-center gap-2 text-[12px] font-semibold tracking-wide text-[#0F172A]">
                            <span :class="badgeNumero">7</span>{{ tableau.graphiques.nationalites.titre }}
                        </h2>
                        <p v-if="tableau.graphiques.nationalites.vide" class="text-sm text-[#64748B]">Aucune nationalité renseignée pour les CDI et CDD.</p>
                        <template v-else>
                            <ul class="min-h-0 flex-1 divide-y divide-[#F1F5F9]">
                                <li v-for="ligne in tableau.graphiques.nationalites.lignes" :key="ligne.libelle">
                                    <Link
                                        :href="ligne.href"
                                        class="flex items-center gap-2 py-1.5 text-[13px] transition hover:bg-[#F8FAFC]"
                                    >
                                        <span class="text-sm leading-none" aria-hidden="true">{{ ligne.drapeau ?? '🏳️' }}</span>
                                        <span class="min-w-0 flex-1 truncate font-medium text-[#0F172A] group-hover:text-[#1D4ED8]">{{ ligne.libelle }}</span>
                                        <div class="hidden h-1.5 w-16 overflow-hidden rounded-full bg-[#EEF2F7] sm:block">
                                            <div class="h-full rounded-full bg-[#1E3A5F]" :style="{ width: `${(ligne.valeur / maxNationalite) * 100}%` }" />
                                        </div>
                                        <span class="w-8 text-right tabular-nums font-semibold text-[#0F172A] hover:text-[#1D4ED8] hover:underline">{{ ligne.valeur }}</span>
                                    </Link>
                                </li>
                            </ul>
                            <Link
                                :href="tableau.graphiques.nationalites.href"
                                class="mt-auto flex items-center justify-between rounded-lg bg-[#0F172A] px-3 py-2 text-[12px] font-semibold text-white transition hover:bg-[#1D4ED8]"
                            >
                                <span>Total</span>
                                <span class="tabular-nums">{{ tableau.graphiques.nationalites.total }}</span>
                            </Link>
                        </template>
                    </section>
                </div>

                <section :class="carte">
                    <h2 :class="titreSection"><span :class="badgeNumero">8</span>{{ tableau.graphiques.directions.titre }}</h2>
                    <p v-if="directionsVisibles.length === 0" class="text-sm text-[#64748B]">Aucun effectif sur ce périmètre.</p>
                    <ul v-else class="space-y-3.5">
                        <li v-for="ligne in directionsVisibles" :key="ligne.libelle">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-[13px]">
                                <Link v-if="ligne.href" :href="ligne.href" class="truncate font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ ligne.libelle }}</Link>
                                <span v-else class="truncate" :class="ligne.libelle === 'Sans direction' ? 'italic text-[#64748B]' : 'font-medium text-[#0F172A]'">{{ ligne.libelle }}</span>
                                <span class="tabular-nums font-semibold text-[#334155]">{{ ligne.valeur }}</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-[#EEF2F7]">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="ligne.libelle === 'Sans direction' ? 'bg-[#CBD5E1]' : 'bg-gradient-to-r from-[#3B82F6] to-[#1D4ED8]'"
                                    :style="{ width: `${(ligne.valeur / maximum(directionsVisibles)) * 100}%` }"
                                />
                            </div>
                        </li>
                    </ul>
                    <p v-if="tableau.graphiques.directions.note" class="mt-4 rounded-xl bg-[#F8FAFC] px-3 py-2 text-[12px] text-[#64748B]">{{ tableau.graphiques.directions.note }}</p>
                </section>
            </div>

            <div v-show="onglet === 'directions'" class="flex flex-col gap-4" :class="{ 'opacity-60': chargement }">
                <section :class="[carte, 'overflow-hidden !border-[#BFDBFE] !bg-gradient-to-b from-[#EFF6FF] to-white']">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#DBEAFE] pb-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#DC2626] text-white"><Landmark class="h-6 w-6" /></span>
                            <div class="min-w-0">
                                <component
                                    :is="tableau.graphiques.directions.direction_generale.href ? Link : 'h2'"
                                    :href="tableau.graphiques.directions.direction_generale.href ?? undefined"
                                    class="text-xl font-bold tracking-tight text-[#0F172A] hover:text-[#1D4ED8]"
                                >
                                    {{ tableau.graphiques.directions.direction_generale.nom }}
                                </component>
                                <p class="mt-1 text-sm text-[#64748B]">
                                    {{
                                        tableau.graphiques.directions.direction_generale.responsable
                                            ? `Responsable : ${tableau.graphiques.directions.direction_generale.responsable}`
                                            : 'Responsable non renseigné'
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 text-right ring-1 ring-[#DBEAFE]">
                            <p class="text-xl font-bold leading-none text-[#0F172A]">{{ tableau.graphiques.directions.direction_generale.effectif_direct }}</p>
                            <p class="mt-1 text-[11px] font-medium text-[#64748B]">Rattachés directs</p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <h3 class="mb-3 text-sm font-semibold text-[#0F172A]">Directions rattachées</h3>
                        <div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
                            <article v-for="direction in tableau.graphiques.directions.arbre" :key="direction.id" class="flex flex-col rounded-2xl border border-[#E8EEF5] bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <component :is="direction.href ? Link : 'p'" :href="direction.href ?? undefined" class="truncate text-base font-semibold text-[#0F172A] hover:text-[#1D4ED8]">
                                            {{ direction.nom }}
                                        </component>
                                        <p class="truncate text-xs text-[#64748B]">{{ direction.responsable ? `Responsable : ${direction.responsable}` : 'Responsable non renseigné' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-xl font-bold text-[#0F172A]">{{ direction.effectif }}</p>
                                        <p class="text-[11px] text-[#64748B]">collaborateurs</p>
                                    </div>
                                </div>

                                <ul class="mt-4 flex-1 divide-y divide-[#F1F5F9] border-t border-[#F1F5F9]">
                                    <li v-if="directementRattaches(direction) > 0" class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                        <span class="italic text-[#64748B]">Rattachés directement à la direction</span>
                                        <span class="tabular-nums text-[#334155]">{{ directementRattaches(direction) }}</span>
                                    </li>
                                    <li v-for="departement in direction.departements" :key="departement.id">
                                        <component
                                            :is="departement.href ? Link : 'div'"
                                            :href="departement.href ?? undefined"
                                            class="flex items-center justify-between gap-3 py-2.5 text-sm hover:bg-[#F8FAFC]"
                                        >
                                            <span class="flex min-w-0 items-center gap-2">
                                                <Building2 class="h-4 w-4 shrink-0 text-[#94A3B8]" />
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-[#0F172A]">{{ departement.nom }}</span>
                                                    <span class="block truncate text-xs text-[#64748B]">{{ departement.responsable ?? 'Responsable non renseigné' }}</span>
                                                </span>
                                            </span>
                                            <span class="flex items-center gap-1 tabular-nums text-[#334155]">
                                                {{ departement.effectif }}
                                                <ChevronRight v-if="departement.href" class="h-4 w-4 text-[#94A3B8]" />
                                            </span>
                                        </component>
                                    </li>
                                    <li v-if="direction.departements.length === 0" class="py-2.5 text-sm text-[#64748B]">Aucun département rattaché.</li>
                                </ul>

                                <Link v-if="direction.href" :href="direction.href" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-[#1D4ED8]">
                                    Ouvrir le tableau de bord
                                    <ArrowRight class="h-4 w-4" />
                                </Link>
                            </article>
                        </div>
                    </div>

                    <div class="mt-5">
                        <h3 class="mb-3 text-sm font-semibold text-[#0F172A]">Départements rattachés directement</h3>
                        <p
                            v-if="tableau.graphiques.directions.direction_generale.departements.length === 0"
                            class="rounded-xl border border-dashed border-[#BFDBFE] bg-white/70 px-4 py-6 text-center text-sm text-[#64748B]"
                        >
                            Aucun département rattaché directement à la Direction Générale.
                        </p>
                        <ul v-else class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            <li
                                v-for="departement in tableau.graphiques.directions.direction_generale.departements"
                                :key="departement.id"
                            >
                                <component
                                    :is="departement.href ? Link : 'div'"
                                    :href="departement.href ?? undefined"
                                    class="flex items-center justify-between gap-3 rounded-xl border border-[#DBEAFE] bg-white px-3 py-2.5 text-sm hover:bg-[#F8FAFC]"
                                >
                                    <span class="flex min-w-0 items-center gap-2">
                                        <Building2 class="h-4 w-4 shrink-0 text-[#0F766E]" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-[#0F172A]">{{ departement.nom }}</span>
                                            <span class="block truncate text-xs text-[#64748B]">{{ departement.responsable ?? 'Responsable non renseigné' }}</span>
                                        </span>
                                    </span>
                                    <span class="flex items-center gap-1 tabular-nums text-[#334155]">
                                        {{ departement.effectif }}
                                        <ChevronRight v-if="departement.href" class="h-4 w-4 text-[#94A3B8]" />
                                    </span>
                                </component>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-5">
                        <h3 class="mb-3 text-sm font-semibold text-[#0F172A]">Personnes directement rattachées</h3>
                        <p v-if="tableau.graphiques.directions.direction_generale.rattaches.length === 0" class="rounded-xl border border-dashed border-[#BFDBFE] bg-white/70 px-4 py-6 text-center text-sm text-[#64748B]">
                            Aucun collaborateur directement rattaché à la Direction Générale.
                        </p>
                        <ul v-else class="overflow-hidden rounded-2xl border border-[#DBEAFE] bg-white">
                            <li
                                v-for="personne in tableau.graphiques.directions.direction_generale.rattaches"
                                :key="personne.id"
                                class="border-b border-[#F1F5F9] last:border-b-0"
                            >
                                <component
                                    :is="personne.href ? Link : 'div'"
                                    :href="personne.href ?? undefined"
                                    class="flex items-center justify-between gap-3 px-4 py-3 text-sm hover:bg-[#F8FAFC]"
                                >
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-[#0F172A]">{{ personne.nom }}</span>
                                        <span class="block truncate text-xs text-[#64748B]">{{ personne.fonction || 'Fonction non renseignée' }}</span>
                                    </span>
                                    <ChevronRight v-if="personne.href" class="h-4 w-4 shrink-0 text-[#94A3B8]" />
                                </component>
                            </li>
                        </ul>
                    </div>
                </section>
            </div>

            <div v-show="onglet === 'mouvements'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" :class="{ 'opacity-60': chargement }">
                <section v-for="liste in tableau.activite" :key="liste.cle" :class="[carte, 'flex flex-col']">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>{{ liste.titre }}</h2>
                        <Link :href="liste.voirTout" class="shrink-0 text-[13px] font-medium text-[#1D4ED8]">Voir tout</Link>
                    </div>
                    <div v-if="liste.lignes.length === 0" class="flex flex-1 flex-col items-start justify-center gap-3 py-6">
                        <p class="text-sm text-[#64748B]">{{ liste.vide.texte }}</p>
                        <Link :href="liste.vide.href" class="inline-flex h-10 items-center rounded-lg bg-[#2563EB] px-3 text-sm font-medium text-white">{{ liste.vide.action }}</Link>
                    </div>
                    <ul v-else class="divide-y divide-[#F1F5F9]">
                        <li v-for="personne in liste.lignes" :key="personne.id">
                            <Link :href="personne.href" class="flex items-center gap-3 py-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#F1F5F9] text-[11px] font-semibold text-[#334155]">{{ personne.initiales }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-[#0F172A]">{{ personne.nom }}</span>
                                    <span class="block truncate text-xs text-[#64748B]">{{ personne.detail }}</span>
                                </span>
                                <span class="shrink-0 text-xs text-[#64748B]">{{ personne.date }}</span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </div>

            <section v-if="tableau.habilitations.visible" v-show="onglet === 'habilitations'" :class="carte">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Habilitations récentes</h2>
                    <Link :href="tableau.habilitations.href" class="inline-flex items-center gap-1 text-[13px] font-medium text-[#1D4ED8]">
                        Voir tout
                        <ArrowUpRight class="size-4" aria-hidden="true" />
                    </Link>
                </div>
                <p v-if="tableau.habilitations.items.length === 0" class="text-sm text-[#64748B]">Aucune habilitation récente.</p>
                <ul v-else class="divide-y divide-[#F1F5F9]">
                    <li v-for="item in tableau.habilitations.items" :key="item.id">
                        <Link :href="item.href" class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <span>
                                <span class="block text-sm font-medium text-[#0F172A]">{{ item.beneficiaire }}</span>
                                <span class="block text-xs text-[#64748B]">Par {{ item.demandeur }}</span>
                            </span>
                            <span class="text-xs text-[#64748B]">{{ item.statut }} · {{ item.date }}</span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
