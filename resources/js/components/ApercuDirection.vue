<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, ArrowUp, BarChart3, Building2, LineChart, Network, PieChart, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ListeCollaborateursStructure from '@/components/ListeCollaborateursStructure.vue';
import ListeDepartementsStructure from '@/components/ListeDepartementsStructure.vue';
import type { NoeudHierarchie, TableauStructureDonnees } from '@/types/structure';

const props = defineProps<{ tableau: TableauStructureDonnees }>();
const emit = defineEmits<{ onglet: [cle: string] }>();

const couleurs = ['#2563EB', '#16A34A', '#F97316', '#7C3AED', '#DC2626', '#0EA5E9', '#94A3B8'];
const couleurContrat = (libelle: string, index: number) =>
    ({ CDI: '#16A34A', CDD: '#7C3AED', Stage: '#F97316' } as Record<string, string>)[libelle] ?? couleurs[index % couleurs.length];
const photosRatees = ref<Record<number, boolean>>({});

const racine = computed(() => props.tableau.hierarchie.racine);
const directs = computed<NoeudHierarchie[]>(() => racine.value?.enfants ?? []);

const initiales = (prenom?: string | null, nom?: string | null) =>
    `${prenom ?? ''} ${nom ?? ''}`
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((mot) => mot.charAt(0))
        .join('')
        .toUpperCase() || '—';

const marquerPhoto = (id: number) => {
    photosRatees.value = { ...photosRatees.value, [id]: true };
};

const formatCompact = (valeur: number) => {
    if (valeur >= 1_000_000) {
        return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(valeur / 1_000_000)}M`;
    }
    if (valeur >= 1_000) {
        return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(valeur / 1_000)}k`;
    }

    return new Intl.NumberFormat('fr-FR').format(valeur);
};
const formatMontant = (valeur: number) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(valeur));
const formatVariation = (valeur: number | null) => {
    if (valeur === null) {
        return null;
    }
    const signe = valeur > 0 ? '+' : '';

    return `${signe}${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(valeur)} % vs ${props.tableau.annee_precedente}`;
};

const libelleGenre = (nombre: number, genre: 'femme' | 'homme') => `${nombre} ${genre}${nombre > 1 ? 's' : ''}`;

const anneau = (valeur: number | null) => {
    const circonference = 2 * Math.PI * 34;
    const part = Math.max(0, Math.min(100, valeur ?? 0)) / 100;

    return { circonference, trait: circonference * part };
};

const seriesEffectif = [
    { cle: 'valeur', libelle: 'Effectif fin de mois', couleur: '#2563EB', remplir: true },
    { cle: 'cdi', libelle: 'CDI', couleur: '#16A34A', remplir: false },
    { cle: 'cdd', libelle: 'CDD', couleur: '#7C3AED', remplir: false },
    { cle: 'stage', libelle: 'Stage', couleur: '#F97316', remplir: false },
] as const;

const courbe = computed(() => {
    const points = props.tableau.effectif_mensuel;
    const valeurs = points.flatMap((point) => seriesEffectif.map((serie) => point[serie.cle] ?? 0));
    const max = Math.max(...valeurs, 1);
    const min = valeurs.length ? Math.min(...valeurs) : 0;
    const haut = max + Math.max(1, Math.ceil((max - min) * 0.15));
    const bas = Math.max(0, min - Math.max(1, Math.ceil((max - min) * 0.15)));
    const graduations = [haut, Math.round((haut + bas) / 2), bas];
    const abscisse = (index: number) => (points.length === 1 ? 50 : 4 + (index / (points.length - 1)) * 92);
    const ordonnee = (valeur: number) => 92 - ((valeur - bas) / (haut - bas || 1)) * 84;
    const series = seriesEffectif.map((serie) => {
        const marques = points.map((point, index) => ({
            libelle: point.libelle,
            valeur: point[serie.cle] ?? 0,
            x: abscisse(index),
            y: ordonnee(point[serie.cle] ?? 0),
        }));

        return {
            ...serie,
            marques,
            trace: marques.map((marque) => `${marque.x},${marque.y}`).join(' '),
            aire: serie.remplir && marques.length
                ? `${marques[0].x},100 ${marques.map((marque) => `${marque.x},${marque.y}`).join(' ')} ${marques[marques.length - 1].x},100`
                : '',
            dernier: marques.at(-1),
        };
    });

    return { series, graduations };
});

const barresMasse = computed(() => {
    const serie = props.tableau.masse_par_annee.slice(-5);
    const max = Math.max(...serie.map((point) => point.valeur), 1);

    return serie.map((point) => ({ ...point, hauteur: point.valeur > 0 ? Math.max(6, (point.valeur / max) * 100) : 0 }));
});

const donut = computed(() => {
    const circonference = 2 * Math.PI * 38;
    let curseur = 0;

    return props.tableau.repartition.map((part, index) => {
        const longueur = (part.part / 100) * circonference;
        const segment = { ...part, couleur: couleurContrat(part.libelle, index), longueur, reste: circonference - longueur, decalage: -curseur };
        curseur += longueur;

        return segment;
    });
});

const deLaStructure = computed(() => {
    switch (props.tableau.structure.type) {
        case 'departement':
            return 'du département';
        case 'service':
            return 'du service';
        case 'agence':
            return "de l'agence";
        default:
            return 'de la direction';
    }
});
const colonneEnfants = computed(() => {
    const types = [...new Set(props.tableau.enfants.map((enfant) => enfant.type))];
    if (types.length === 1) {
        return types[0];
    }

    return types.includes('Agence') ? 'Structure' : (props.tableau.structure.type === 'departement' ? 'Service' : 'Département');
});
const titreEnfants = computed(() => `Liste des ${props.tableau.structure.libelle_enfants.toLowerCase()}`);

const departements = computed(() => {
    const total = props.tableau.kpis.collaborateurs;

    return props.tableau.enfants
        .filter((enfant) => enfant.effectif !== null && enfant.effectif > 0)
        .map((enfant, index) => ({
            ...enfant,
            part: total > 0 ? Math.round(((enfant.effectif ?? 0) / total) * 100) : 0,
            couleur: couleurs[index % couleurs.length],
        }));
});
const aUneMasse = computed(() => props.tableau.kpis.masse_annuelle !== null);
const cartesBas = computed(() => [aUneMasse.value, donut.value.length > 0, departements.value.length > 0].filter(Boolean).length);

const carte = 'rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm';
const titre = 'flex items-center gap-2 text-[15px] font-bold text-[#0F172A]';
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="grid items-stretch gap-4 xl:grid-cols-2">
            <section v-if="racine" :class="[carte, 'h-full']">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 :class="titre"><Network class="h-5 w-5 text-[#DC2626]" />Organigramme {{ deLaStructure }}</h2>
                    <button type="button" class="inline-flex items-center gap-1 text-sm font-semibold text-[#DC2626] hover:underline" @click="emit('onglet', 'organigramme')">
                        Voir détail <ArrowRight class="h-4 w-4" />
                    </button>
                </div>

                <div class="overflow-x-auto pb-1">
                    <div class="flex min-w-max flex-col items-center">
                        <article class="flex w-80 items-center gap-3 rounded-xl border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-3">
                            <img
                                v-if="racine.photo && !photosRatees[racine.id]"
                                :src="`/profils/${racine.id}/documents/photo`"
                                alt=""
                                class="h-12 w-12 shrink-0 rounded-full object-cover ring-2 ring-white"
                                @error="marquerPhoto(racine.id)"
                            />
                            <span v-else class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-sm font-semibold text-[#1D4ED8]">{{ initiales(racine.prenom, racine.nom) }}</span>
                            <div class="min-w-0 text-center">
                                <p class="text-[13px] font-bold leading-4 text-[#0F172A]">{{ racine.fonction || 'Responsable' }}</p>
                                <Link :href="`/profils/${racine.id}`" class="mt-0.5 block text-[13px] text-[#334155] hover:text-[#1D4ED8]">{{ racine.prenom }} {{ racine.nom }}</Link>
                            </div>
                        </article>

                        <template v-if="directs.length">
                            <div class="h-5 w-px bg-[#94A3B8]"></div>
                            <div class="flex">
                                <div v-for="(noeud, index) in directs.slice(0, 6)" :key="noeud.id" class="relative flex flex-col items-center px-1.5">
                                    <span
                                        v-if="Math.min(directs.length, 6) > 1"
                                        class="absolute top-0 h-px bg-[#94A3B8]"
                                        :class="index === 0 ? 'left-1/2 right-0' : index === Math.min(directs.length, 6) - 1 ? 'left-0 right-1/2' : 'left-0 right-0'"
                                    ></span>
                                    <div class="h-5 w-px bg-[#94A3B8]"></div>
                                    <article class="flex w-36 flex-col items-center rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-3 text-center">
                                        <img
                                            v-if="noeud.photo && !photosRatees[noeud.id]"
                                            :src="`/profils/${noeud.id}/documents/photo`"
                                            alt=""
                                            class="h-12 w-12 rounded-full object-cover ring-2 ring-white"
                                            @error="marquerPhoto(noeud.id)"
                                        />
                                        <span v-else class="grid h-12 w-12 place-items-center rounded-full bg-white text-xs font-semibold text-[#334155] ring-1 ring-[#E2E8F0]">{{ initiales(noeud.prenom, noeud.nom) }}</span>
                                        <p class="mt-2 line-clamp-2 text-xs font-bold leading-4 text-[#0F172A]">{{ noeud.fonction || 'Fonction non renseignée' }}</p>
                                        <Link :href="`/profils/${noeud.id}`" class="mt-0.5 line-clamp-1 text-xs text-[#334155] hover:text-[#1D4ED8]">{{ noeud.prenom }} {{ noeud.nom }}</Link>
                                        <p class="mt-1 text-[11px] text-[#64748B]">({{ noeud.equipe }} pers.)</p>
                                    </article>
                                </div>
                            </div>
                            <button v-if="directs.length > 6" type="button" class="mt-3 text-xs font-semibold text-[#DC2626]" @click="emit('onglet', 'organigramme')">
                                + {{ directs.length - 6 }} autre{{ directs.length - 6 > 1 ? 's' : '' }} dans l’organigramme
                            </button>
                        </template>
                    </div>
                </div>
            </section>

            <section :class="[carte, 'h-full', racine ? '' : 'xl:col-span-2']">
                <h2 :class="[titre, 'mb-4']"><BarChart3 class="h-5 w-5 text-[#DC2626]" />Répartition staff</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div v-for="indicateur in tableau.indicateurs_cles" :key="indicateur.cle" class="flex flex-col items-center text-center">
                        <svg viewBox="0 0 80 80" class="h-20 w-20" role="img" :aria-label="`${indicateur.libelle} : ${indicateur.valeur}, ${libelleGenre(indicateur.femmes, 'femme')}, ${libelleGenre(indicateur.hommes, 'homme')}`">
                            <circle cx="40" cy="40" r="34" fill="none" stroke="#F1F5F9" stroke-width="7" />
                            <circle
                                cx="40"
                                cy="40"
                                r="34"
                                fill="none"
                                :stroke="indicateur.couleur"
                                stroke-width="7"
                                stroke-linecap="round"
                                :stroke-dasharray="`${anneau(indicateur.part).trait} ${anneau(indicateur.part).circonference}`"
                                transform="rotate(-90 40 40)"
                            />
                            <text x="40" y="45" text-anchor="middle" class="fill-[#0F172A] text-[15px] font-bold">{{ indicateur.valeur }}</text>
                        </svg>
                        <p class="mt-2 text-xs leading-4 text-[#334155]">{{ indicateur.libelle }}</p>
                        <p class="mt-1 text-[11px] leading-4 text-[#64748B]">{{ libelleGenre(indicateur.femmes, 'femme') }}</p>
                        <p class="text-[11px] leading-4 text-[#64748B]">{{ libelleGenre(indicateur.hommes, 'homme') }}</p>
                    </div>
                </div>
            </section>
        </div>

        <div class="grid items-stretch gap-4 xl:grid-cols-2">
            <ListeDepartementsStructure
                v-if="tableau.enfants.length"
                class="h-full"
                :departements="tableau.enfants"
                :nom-fichier="tableau.structure.nom"
                :titre="titreEnfants"
                :colonne="colonneEnfants"
            />

            <section :class="[carte, 'h-full', tableau.enfants.length ? '' : 'xl:col-span-2']">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 :class="titre"><LineChart class="h-5 w-5 text-[#DC2626]" />Évolution de l’effectif</h2>
                    <div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1">
                        <span v-for="serie in courbe.series" :key="serie.cle" class="flex items-center gap-1.5 text-xs text-[#475569]">
                            <span class="h-0.5 w-4 rounded" :style="{ background: serie.couleur }"></span>{{ serie.libelle }}
                        </span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <div class="flex w-8 shrink-0 flex-col justify-between py-1 text-right text-[11px] text-[#64748B]">
                        <span v-for="(graduation, index) in courbe.graduations" :key="`${graduation}-${index}`">{{ graduation }}</span>
                    </div>
                    <div class="relative h-40 flex-1">
                        <div class="pointer-events-none absolute inset-x-0 top-[8%] border-t border-dashed border-[#E2E8F0]"></div>
                        <div class="pointer-events-none absolute inset-x-0 top-1/2 border-t border-dashed border-[#E2E8F0]"></div>
                        <div class="pointer-events-none absolute inset-x-0 top-[92%] border-t border-dashed border-[#E2E8F0]"></div>
                        <svg class="absolute inset-0 h-full w-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                            <template v-for="serie in courbe.series" :key="serie.cle">
                                <polygon v-if="serie.aire" :points="serie.aire" :fill="serie.couleur" fill-opacity="0.1" />
                                <polyline :points="serie.trace" fill="none" :stroke="serie.couleur" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                            </template>
                        </svg>
                        <template v-for="serie in courbe.series" :key="`points-${serie.cle}`">
                            <span
                                v-for="marque in serie.marques"
                                :key="`${serie.cle}-${marque.libelle}`"
                                class="absolute size-2 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white"
                                :style="{ left: `${marque.x}%`, top: `${marque.y}%`, background: serie.couleur }"
                                :title="`${marque.libelle} · ${serie.libelle} : ${marque.valeur}`"
                            />
                        </template>
                        <span
                            v-if="courbe.series[0]?.dernier"
                            class="absolute -translate-x-1/2 -translate-y-[160%] rounded-md px-1.5 py-0.5 text-[11px] font-semibold text-white"
                            :style="{ left: `${courbe.series[0].dernier.x}%`, top: `${courbe.series[0].dernier.y}%`, background: courbe.series[0].couleur }"
                        >{{ courbe.series[0].dernier.valeur }}</span>
                    </div>
                </div>
                <div class="mt-1 flex pl-10 text-[11px] text-[#64748B]">
                    <span v-for="marque in courbe.series[0]?.marques ?? []" :key="`m-${marque.libelle}`" class="flex-1 text-center">{{ marque.libelle }}</span>
                </div>
            </section>
        </div>

        <div v-if="cartesBas" class="grid items-stretch gap-4 xl:grid-cols-2">
            <section v-if="aUneMasse" :class="[carte, 'h-full', cartesBas === 1 || cartesBas === 3 ? 'xl:col-span-2' : '']">
                <h2 :class="[titre, 'mb-4']"><Wallet class="h-5 w-5 text-[#DC2626]" />Masse salariale {{ deLaStructure }}</h2>
                <div class="grid gap-4 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center">
                    <div class="sm:border-r sm:border-[#F1F5F9] sm:pr-5">
                        <p class="text-2xl font-bold text-[#0F172A]">{{ formatMontant(tableau.kpis.masse_annuelle) }}</p>
                        <p class="text-sm font-semibold text-[#0F172A]">FCFA</p>
                        <p
                            v-if="formatVariation(tableau.kpis.masse_variation)"
                            class="mt-1 flex items-center gap-1 text-xs font-medium"
                            :class="(tableau.kpis.masse_variation ?? 0) < 0 ? 'text-[#B91C1C]' : 'text-[#15803D]'"
                        >
                            <ArrowDown v-if="(tableau.kpis.masse_variation ?? 0) < 0" class="h-3 w-3" />
                            <ArrowUp v-else class="h-3 w-3" />
                            {{ formatVariation(tableau.kpis.masse_variation) }}
                        </p>
                        <p class="mt-1 text-[11px] text-[#64748B]">{{ tableau.kpis.masse_couverts }} salaire{{ tableau.kpis.masse_couverts > 1 ? 's' : '' }} saisi{{ tableau.kpis.masse_couverts > 1 ? 's' : '' }} sur {{ tableau.kpis.collaborateurs }}</p>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-semibold text-[#334155]">Évolution de la masse salariale</p>
                        <div class="flex h-32 items-end gap-3">
                            <div v-for="barre in barresMasse" :key="barre.annee" class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                                <span class="text-[10px] font-medium text-[#334155]">{{ barre.valeur > 0 ? formatCompact(barre.valeur) : '' }}</span>
                                <div class="flex w-full flex-1 items-end justify-center">
                                    <div class="w-full max-w-10 rounded-t bg-[#DC2626]" :style="{ height: `${barre.hauteur}%` }"></div>
                                </div>
                                <span class="text-[11px] text-[#64748B]">{{ barre.annee }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="donut.length" :class="[carte, 'h-full', cartesBas === 1 ? 'xl:col-span-2' : '']">
                    <h2 :class="[titre, 'mb-4']"><PieChart class="h-5 w-5 text-[#DC2626]" />Répartition de la masse salariale</h2>
                    <div class="flex items-center gap-4">
                        <div class="relative h-28 w-28 shrink-0">
                            <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                                <circle cx="50" cy="50" r="38" fill="none" stroke="#F1F5F9" stroke-width="14" />
                                <circle
                                    v-for="segment in donut"
                                    :key="segment.libelle"
                                    cx="50"
                                    cy="50"
                                    r="38"
                                    fill="none"
                                    :stroke="segment.couleur"
                                    stroke-width="14"
                                    :stroke-dasharray="`${segment.longueur} ${segment.reste}`"
                                    :stroke-dashoffset="segment.decalage"
                                />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-sm font-bold text-[#0F172A]">{{ formatCompact(tableau.kpis.masse_annuelle ?? 0) }}</span>
                                <span class="text-[10px] text-[#64748B]">FCFA</span>
                            </div>
                        </div>
                        <ul class="min-w-0 flex-1 space-y-1.5 text-xs">
                            <li v-for="segment in donut" :key="segment.libelle" class="flex items-center justify-between gap-2">
                                <span class="flex min-w-0 items-center gap-1.5 text-[#334155]"><span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ background: segment.couleur }"></span><span class="truncate">{{ segment.libelle }}</span></span>
                                <span class="font-semibold text-[#0F172A]">{{ Math.round(segment.part) }}%</span>
                            </li>
                        </ul>
                    </div>
            </section>

            <section v-if="departements.length" :class="[carte, 'h-full', cartesBas === 1 ? 'xl:col-span-2' : '']">
                    <h2 :class="[titre, 'mb-4']"><Building2 class="h-5 w-5 text-[#DC2626]" />Effectif par {{ tableau.structure.libelle_enfants.toLowerCase() }}</h2>
                    <ul class="space-y-3">
                        <li v-for="departement in departements" :key="departement.id">
                            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                <Link :href="departement.href" class="truncate font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ departement.nom }}</Link>
                                <span class="font-semibold text-[#0F172A]">{{ departement.part }}%</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-[#F1F5F9]">
                                <div class="h-full rounded-full" :style="{ width: `${departement.part}%`, background: departement.couleur }"></div>
                            </div>
                        </li>
                    </ul>
            </section>
        </div>

        <ListeCollaborateursStructure
            v-if="tableau.structure.type === 'departement' && tableau.membres.length"
            :membres="tableau.membres"
            titre="Liste des collaborateurs"
            :nom-fichier="tableau.structure.nom"
        />
    </div>
</template>
