<script setup lang="ts">
import { computed, ref } from 'vue';

interface LigneGenre {
    libelle: string;
    f: number;
    h: number;
    total: number;
    part?: number;
}

interface Segment {
    libelle: string;
    valeur: number;
    part: number;
}

interface Props {
    donnees: {
        total: number;
        contrats: Segment[];
        genres: { f: number; h: number; part_f: number; part_h: number };
        age_moyen: number | null;
        anciennete_moyenne: number | null;
        categories: LigneGenre[];
        contrats_genre: LigneGenre[];
        front_back: {
            lignes: { libelle: string; front: number; back: number }[];
            front: number;
            back: number;
            part_front: number;
            part_back: number;
        };
        domaines: LigneGenre[];
        tranches_age: {
            titre: string;
            total: number;
            lignes: { libelle: string; valeur: number }[];
        };
        anciennete: {
            moyenne: number | null;
            total: number;
            segments: Segment[];
        };
        nationalites: {
            titre: string;
            lignes: { libelle: string; valeur: number }[];
        };
        force_commerciale: {
            total: number;
            lignes: LigneGenre[];
            genres: { f: number; h: number };
        };
        metiers: {
            total: number;
            genres: { f: number; h: number };
            lignes: LigneGenre[];
        };
    };
}

const props = defineProps<Props>();
const metierFiltre = ref('tous');

const metiersFiltres = computed(() => {
    if (metierFiltre.value === 'tous') {
        return props.donnees.metiers.lignes;
    }

    return props.donnees.metiers.lignes.filter((ligne) => ligne.libelle === metierFiltre.value);
});

const metierSelectionne = computed(() => {
    if (metierFiltre.value === 'tous') {
        return {
            total: props.donnees.metiers.total,
            f: props.donnees.metiers.genres.f,
            h: props.donnees.metiers.genres.h,
        };
    }

    const ligne = props.donnees.metiers.lignes.find((item) => item.libelle === metierFiltre.value);

    return {
        total: ligne?.total ?? 0,
        f: ligne?.f ?? 0,
        h: ligne?.h ?? 0,
    };
});

const maxAge = computed(() => Math.max(...props.donnees.tranches_age.lignes.map((l) => l.valeur), 1));

const couleursAnciennete = ['#0D9488', '#2563EB', '#DC2626'];

const donutAnciennete = computed(() => {
    const tour = 2 * Math.PI * 54;
    let curseur = 0;

    return props.donnees.anciennete.segments.map((segment, index) => {
        const longueur = (segment.part / 100) * tour;
        const trace = {
            ...segment,
            couleur: couleursAnciennete[index % couleursAnciennete.length],
            longueur,
            reste: tour - longueur,
            decalage: -curseur,
        };
        curseur += longueur;

        return trace;
    });
});

const carte = 'rounded-xl border border-[#E2E8F0] bg-white shadow-sm overflow-hidden';
const enteteTableau = 'bg-[#0F766E] text-white text-left text-xs font-semibold uppercase tracking-wide';
</script>

<template>
    <div class="space-y-4">
        <section class="overflow-hidden rounded-xl bg-[#7F1D1D] text-white shadow-sm">
            <div class="grid gap-4 p-5 lg:grid-cols-[auto_1fr_auto] lg:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/70">Effectifs globaux</p>
                    <p class="mt-1 text-5xl font-bold tabular-nums">{{ donnees.total }}</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article
                        v-for="contrat in donnees.contrats"
                        :key="contrat.libelle"
                        class="rounded-lg bg-white/10 px-3 py-2 backdrop-blur-sm"
                    >
                        <p class="text-xs uppercase tracking-wide text-white/70">{{ contrat.libelle }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums">{{ contrat.valeur }}</p>
                        <p class="text-sm text-white/80">{{ contrat.part }} %</p>
                    </article>
                </div>

                <div class="flex flex-wrap gap-4 lg:flex-col lg:items-end">
                    <div class="text-right">
                        <p class="text-sm">
                            <span class="font-semibold">{{ donnees.genres.f }}</span> Femmes
                            <span class="text-white/70">({{ donnees.genres.part_f }} %)</span>
                        </p>
                        <p class="text-sm">
                            <span class="font-semibold">{{ donnees.genres.h }}</span> Hommes
                            <span class="text-white/70">({{ donnees.genres.part_h }} %)</span>
                        </p>
                    </div>
                    <div class="text-right text-sm text-white/90">
                        <p>
                            Âge moyen :
                            <span class="font-semibold">{{ donnees.age_moyen === null ? '—' : `${donnees.age_moyen} ans` }}</span>
                        </p>
                        <p>
                            Ancienneté moyenne :
                            <span class="font-semibold">{{ donnees.anciennete_moyenne === null ? '—' : `${donnees.anciennete_moyenne} ans` }}</span>
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid gap-4 xl:grid-cols-2">
            <section :class="carte">
                <header class="border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Effectif par catégorie et par sexe</h2>
                </header>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead :class="enteteTableau">
                            <tr>
                                <th class="px-4 py-2.5">Catégorie</th>
                                <th class="px-4 py-2.5 text-center">F</th>
                                <th class="px-4 py-2.5 text-center">H</th>
                                <th class="px-4 py-2.5 text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ligne in donnees.categories" :key="ligne.libelle" class="border-t border-[#F1F5F9]">
                                <td class="px-4 py-2.5 font-medium text-[#0F172A]">{{ ligne.libelle }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.f }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.h }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold tabular-nums text-[#0F172A]">{{ ligne.total }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-[#E2E8F0] bg-[#F8FAFC] font-semibold">
                                <td class="px-4 py-2.5">Total</td>
                                <td class="px-4 py-2.5 text-center tabular-nums">{{ donnees.genres.f }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums">{{ donnees.genres.h }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums">{{ donnees.total }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section :class="carte">
                <header class="border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Effectif par type de contrat et par sexe</h2>
                </header>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead :class="enteteTableau">
                            <tr>
                                <th class="px-4 py-2.5">Type de contrat</th>
                                <th class="px-4 py-2.5 text-center">F</th>
                                <th class="px-4 py-2.5 text-center">H</th>
                                <th class="px-4 py-2.5 text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ligne in donnees.contrats_genre" :key="ligne.libelle" class="border-t border-[#F1F5F9]">
                                <td class="px-4 py-2.5 font-medium text-[#0F172A]">{{ ligne.libelle }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.f }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.h }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold tabular-nums text-[#0F172A]">{{ ligne.total }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <section :class="carte">
                <header class="border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Répartition Front Office / Back Office</h2>
                </header>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead :class="enteteTableau">
                            <tr>
                                <th class="px-4 py-2.5"></th>
                                <th class="px-4 py-2.5 text-center">Front Office</th>
                                <th class="px-4 py-2.5 text-center">Back Office</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ligne in donnees.front_back.lignes" :key="ligne.libelle" class="border-t border-[#F1F5F9]">
                                <td class="px-4 py-2.5 font-medium text-[#0F172A]">{{ ligne.libelle }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.front }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.back }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-[#E2E8F0] bg-[#F8FAFC] font-semibold">
                                <td class="px-4 py-2.5">Total</td>
                                <td class="px-4 py-2.5 text-center tabular-nums">
                                    {{ donnees.front_back.front }}
                                    <span class="ml-1 text-xs font-normal text-[#64748B]">({{ donnees.front_back.part_front }} %)</span>
                                </td>
                                <td class="px-4 py-2.5 text-center tabular-nums">
                                    {{ donnees.front_back.back }}
                                    <span class="ml-1 text-xs font-normal text-[#64748B]">({{ donnees.front_back.part_back }} %)</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section :class="carte">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Force commerciale (Front Office)</h2>
                    <p class="text-sm text-[#64748B]">
                        Total
                        <span class="font-semibold text-[#0F172A]">{{ donnees.force_commerciale.total }}</span>
                        · F {{ donnees.force_commerciale.genres.f }} / H {{ donnees.force_commerciale.genres.h }}
                    </p>
                </header>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead :class="enteteTableau">
                            <tr>
                                <th class="px-4 py-2.5">Contrat</th>
                                <th class="px-4 py-2.5 text-center">F</th>
                                <th class="px-4 py-2.5 text-center">H</th>
                                <th class="px-4 py-2.5 text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ligne in donnees.force_commerciale.lignes" :key="ligne.libelle" class="border-t border-[#F1F5F9]">
                                <td class="px-4 py-2.5 font-medium text-[#0F172A]">{{ ligne.libelle }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.f }}</td>
                                <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.h }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold tabular-nums text-[#0F172A]">{{ ligne.total }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section :class="carte">
            <header class="border-b border-[#E2E8F0] px-4 py-3">
                <h2 class="text-sm font-semibold text-[#0F172A]">Effectifs par domaine et par sexe</h2>
            </header>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead :class="enteteTableau">
                        <tr>
                            <th class="px-4 py-2.5">Domaine</th>
                            <th class="px-4 py-2.5 text-center">F</th>
                            <th class="px-4 py-2.5 text-center">H</th>
                            <th class="px-4 py-2.5 text-center">Total</th>
                            <th class="px-4 py-2.5 text-center">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ligne in donnees.domaines" :key="ligne.libelle" class="border-t border-[#F1F5F9]">
                            <td class="px-4 py-2.5 font-medium text-[#0F172A]">{{ ligne.libelle }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.f }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.h }}</td>
                            <td class="px-4 py-2.5 text-center font-semibold tabular-nums text-[#0F172A]">{{ ligne.total }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums text-[#64748B]">{{ ligne.part ?? 0 }} %</td>
                        </tr>
                        <tr v-if="donnees.domaines.length === 0">
                            <td colspan="5" class="px-4 py-6 text-center text-[#64748B]">Aucun domaine renseigné.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-4 xl:grid-cols-3">
            <section :class="[carte, 'xl:col-span-1']">
                <header class="border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">{{ donnees.tranches_age.titre }}</h2>
                    <p class="mt-1 text-xs text-[#64748B]">{{ donnees.tranches_age.total }} collaborateurs</p>
                </header>
                <div class="space-y-3 p-4">
                    <div v-for="ligne in donnees.tranches_age.lignes" :key="ligne.libelle">
                        <div class="mb-1 flex items-center justify-between text-xs">
                            <span class="font-medium text-[#334155]">{{ ligne.libelle }}</span>
                            <span class="tabular-nums text-[#64748B]">{{ ligne.valeur }}</span>
                        </div>
                        <div class="h-6 rounded bg-[#EFF6FF]">
                            <div
                                class="flex h-6 items-center justify-end rounded bg-[#2563EB] px-2 text-[11px] font-semibold text-white"
                                :style="{ width: `${Math.max((ligne.valeur / maxAge) * 100, ligne.valeur > 0 ? 8 : 0)}%` }"
                            >
                                <span v-if="ligne.valeur > 0">{{ ligne.valeur }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section :class="carte">
                <header class="border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">Ancienneté</h2>
                    <p class="mt-1 text-xs text-[#64748B]">
                        Moyenne
                        <span class="font-semibold text-[#0F172A]">
                            {{ donnees.anciennete.moyenne === null ? '—' : `${donnees.anciennete.moyenne} ans` }}
                        </span>
                    </p>
                </header>
                <div class="flex flex-col items-center gap-4 p-4 sm:flex-row">
                    <svg viewBox="0 0 140 140" class="size-36 shrink-0" role="img" aria-label="Répartition de l'ancienneté">
                        <g transform="rotate(-90 70 70)">
                            <circle
                                v-for="segment in donutAnciennete"
                                :key="segment.libelle"
                                cx="70"
                                cy="70"
                                r="54"
                                fill="none"
                                :stroke="segment.couleur"
                                stroke-width="18"
                                :stroke-dasharray="`${segment.longueur} ${segment.reste}`"
                                :stroke-dashoffset="segment.decalage"
                            />
                        </g>
                        <text x="70" y="68" text-anchor="middle" class="fill-[#0F172A] text-[22px] font-bold">
                            {{ donnees.anciennete.moyenne ?? '—' }}
                        </text>
                        <text x="70" y="86" text-anchor="middle" class="fill-[#64748B] text-[11px]">ans</text>
                    </svg>
                    <ul class="w-full space-y-2 text-sm">
                        <li v-for="segment in donutAnciennete" :key="segment.libelle" class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-2 text-[#334155]">
                                <span class="h-2.5 w-2.5 rounded-full" :style="{ background: segment.couleur }" />
                                {{ segment.libelle }}
                            </span>
                            <span class="tabular-nums text-[#64748B]">{{ segment.part }} %</span>
                        </li>
                    </ul>
                </div>
            </section>

            <section :class="carte">
                <header class="border-b border-[#E2E8F0] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[#0F172A]">{{ donnees.nationalites.titre }}</h2>
                </header>
                <ul class="divide-y divide-[#F1F5F9]">
                    <li
                        v-for="ligne in donnees.nationalites.lignes"
                        :key="ligne.libelle"
                        class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm"
                    >
                        <span class="font-medium text-[#0F172A]">{{ ligne.libelle }}</span>
                        <span class="tabular-nums text-[#64748B]">{{ ligne.valeur }}</span>
                    </li>
                    <li v-if="donnees.nationalites.lignes.length === 0" class="px-4 py-6 text-center text-sm text-[#64748B]">
                        Aucune nationalité renseignée.
                    </li>
                </ul>
            </section>
        </div>

        <section :class="carte">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-[#0F172A]">Effectifs par métiers</h2>
                    <p class="mt-1 text-xs text-[#64748B]">
                        Total {{ metierSelectionne.total }}
                        · F {{ metierSelectionne.f }} / H {{ metierSelectionne.h }}
                    </p>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-[#475569]">
                    Métier
                    <select
                        v-model="metierFiltre"
                        class="h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm text-[#0F172A]"
                    >
                        <option value="tous">Tous les métiers</option>
                        <option v-for="ligne in donnees.metiers.lignes" :key="ligne.libelle" :value="ligne.libelle">
                            {{ ligne.libelle }}
                        </option>
                    </select>
                </label>
            </header>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead :class="enteteTableau">
                        <tr>
                            <th class="px-4 py-2.5">Métier</th>
                            <th class="px-4 py-2.5 text-center">F</th>
                            <th class="px-4 py-2.5 text-center">H</th>
                            <th class="px-4 py-2.5 text-center">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="ligne in metiersFiltres" :key="ligne.libelle" class="border-t border-[#F1F5F9]">
                            <td class="px-4 py-2.5 font-medium text-[#0F172A]">{{ ligne.libelle }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.f }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums text-[#334155]">{{ ligne.h }}</td>
                            <td class="px-4 py-2.5 text-center font-semibold tabular-nums text-[#0F172A]">{{ ligne.total }}</td>
                        </tr>
                        <tr v-if="metiersFiltres.length === 0">
                            <td colspan="4" class="px-4 py-6 text-center text-[#64748B]">Aucun métier renseigné.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
