<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Building2, Home, KeyRound, Network, Target, Users, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import IconeCollaborateurs from '@/components/icones/IconeCollaborateurs.vue';
import IconeMasseSalariale from '@/components/icones/IconeMasseSalariale.vue';
import IconePerformance from '@/components/icones/IconePerformance.vue';
import ApercuDirection from '@/components/ApercuDirection.vue';
import ListeCollaborateursStructure from '@/components/ListeCollaborateursStructure.vue';
import ListeDepartementsStructure from '@/components/ListeDepartementsStructure.vue';
import OrganigrammeStructure from '@/components/OrganigrammeStructure.vue';
import type { PointStructure as Point, TableauStructureDonnees } from '@/types/structure';

const props = withDefaults(defineProps<{ tableau: TableauStructureDonnees; peutModifier?: boolean }>(), { peutModifier: true });

const messageMasse = computed(() =>
    props.tableau.peut_voir_salaire
        ? 'Aucune rémunération enregistrée pour ces collaborateurs.'
        : 'Masse salariale réservée au responsable RH et aux administrateurs.',
);
const onglets = computed(() =>
    [
        { id: 'apercu', label: "Vue d'ensemble", icone: Home, visible: true },
        { id: 'organigramme', label: 'Organigramme', icone: Network, visible: true },
        { id: 'enfants', label: props.tableau.structure.libelle_enfants, icone: Building2, visible: props.tableau.enfants.length > 0 },
        { id: 'collaborateurs', label: props.tableau.structure.type === 'departement' ? 'Liste des collaborateurs' : 'Collaborateurs', icone: Users, visible: true },
        { id: 'masse', label: 'Masse salariale', icone: Wallet, visible: props.tableau.peut_voir_salaire && props.tableau.kpis.masse_annuelle !== null },
        { id: 'performance', label: 'Performance', icone: Target, visible: props.tableau.peut_voir_performance },
        { id: 'habilitations', label: 'Habilitations', icone: KeyRound, visible: true },
    ].filter((item) => item.visible),
);

const tonsStatut: Record<string, string> = {
    gris: 'bg-[#F1F5F9] text-[#475569]',
    orange: 'bg-[#FFFBEB] text-[#92400E]',
    bleu: 'bg-[#EFF6FF] text-[#1E40AF]',
    vert: 'bg-[#DCFCE7] text-[#166534]',
    rouge: 'bg-[#FEF2F2] text-[#991B1B]',
};
const couleurs = ['#2563EB', '#16A34A', '#7C3AED', '#F59E0B', '#0F172A', '#94A3B8'];
const couleurContrat = (libelle: string, index: number) =>
    ({ CDI: '#16A34A', CDD: '#7C3AED', Stage: '#F97316' } as Record<string, string>)[libelle] ?? couleurs[index % couleurs.length];
const onglet = ref('apercu');
const titreListe = computed(() => {
    const de = {
        direction: 'de la direction',
        departement: 'du département',
        service: 'du service',
        agence: "de l'agence",
    }[props.tableau.structure.type];

    return `Liste des collaborateurs ${de}`;
});
const colonneEnfants = computed(() => {
    const types = [...new Set(props.tableau.enfants.map((enfant) => enfant.type))];
    if (types.length === 1) {
        return types[0];
    }

    return types.includes('Agence') ? 'Structure' : (props.tableau.structure.type === 'departement' ? 'Service' : 'Département');
});

const donut = computed(() => {
    if (!props.tableau.repartition.length) {
        return '#E2E8F0';
    }

    let curseur = 0;
    const stops = props.tableau.repartition.map((part, index) => {
        const debut = curseur;
        curseur += part.part;

        return `${couleurContrat(part.libelle, index)} ${debut}% ${curseur}%`;
    });

    return `conic-gradient(${stops.join(', ')})`;
});

const changerAnnee = (event: Event) => {
    const valeur = (event.target as HTMLSelectElement).value;
    const params = Object.fromEntries(new URLSearchParams(window.location.search));
    router.get(window.location.pathname, { ...params, annee: valeur }, { preserveScroll: true, preserveState: true });
};

const formatMontant = (valeur: number) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(valeur));

const formatVariation = (valeur: number | null) => {
    if (valeur === null) {
        return null;
    }

    const signe = valeur > 0 ? '+' : '';
    const texte = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(valeur);

    return `${signe}${texte} % vs ${props.tableau.annee_precedente}`;
};

const formatDate = (valeur?: string | null) => {
    if (!valeur) {
        return '—';
    }

    const [annee, mois, jour] = valeur.slice(0, 10).split('-');

    return jour && mois && annee ? `${jour}/${mois}/${annee}` : valeur;
};

const hauteur = (valeur: number, serie: Point[]) => {
    const maximum = Math.max(...serie.map((point) => point.valeur), 0);
    if (valeur <= 0 || maximum <= 0) {
        return '0%';
    }

    return `${Math.max(8, Math.round((valeur / maximum) * 100))}%`;
};

</script>

<template>
        <div class="flex flex-col gap-5 bg-[#F8FAFC] p-4 md:p-6">
            <header class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-[#DC2626] text-white">
                        <IconeCollaborateurs class="h-8 w-10" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-1">
                            <h1 class="text-2xl font-bold tracking-tight text-[#0F172A]">{{ tableau.structure.nom }}</h1>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="tableau.structure.actif ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#475569]'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="tableau.structure.actif ? 'bg-[#16A34A]' : 'bg-[#94A3B8]'"></span>
                                {{ tableau.structure.actif ? 'Actif' : 'Inactif' }}
                            </span>
                        </div>
                        <p class="mt-1 max-w-xl text-sm italic text-[#475569]">
                            {{ tableau.structure.description || `${tableau.structure.libelle_type} ${tableau.structure.nom}` }}
                        </p>
                        <p v-if="tableau.structure.parent" class="mt-1 text-sm text-[#475569]">
                            <Link :href="tableau.structure.parent.href" class="font-medium text-[#1D4ED8] hover:underline">{{ tableau.structure.parent.nom }}</Link>
                        </p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                            <Link v-if="peutModifier" :href="tableau.structure.url_modifier" class="font-medium text-[#1D4ED8]">Modifier</Link>
                            <slot name="actions" />
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <article class="flex min-w-[190px] items-center gap-3 rounded-xl border border-[#E2E8F0] bg-white px-4 py-3 shadow-sm">
                        <IconeCollaborateurs class="h-9 w-11 shrink-0 text-[#2563EB]" />
                        <div class="min-w-0">
                            <p class="text-xl font-bold leading-tight text-[#0F172A]">{{ tableau.kpis.collaborateurs }}</p>
                            <p class="text-xs text-[#0F172A]">Collaborateurs</p>
                            <p v-if="formatVariation(tableau.kpis.collaborateurs_variation)" class="mt-0.5 flex items-center gap-1 text-xs font-medium" :class="(tableau.kpis.collaborateurs_variation ?? 0) < 0 ? 'text-[#B91C1C]' : 'text-[#15803D]'">
                                <ArrowDown v-if="(tableau.kpis.collaborateurs_variation ?? 0) < 0" class="h-3 w-3" />
                                <ArrowUp v-else class="h-3 w-3" />
                                {{ formatVariation(tableau.kpis.collaborateurs_variation) }}
                            </p>
                        </div>
                    </article>

                    <article class="flex min-w-[190px] items-center gap-3 rounded-xl border border-[#E2E8F0] bg-white px-4 py-3 shadow-sm">
                        <IconeMasseSalariale class="h-10 w-10 shrink-0 text-[#16A34A]" />
                        <div class="min-w-0">
                            <p class="text-xl font-bold leading-tight text-[#0F172A]">
                                {{ tableau.kpis.masse_annuelle === null ? '—' : formatMontant(tableau.kpis.masse_annuelle) }}
                            </p>
                            <p v-if="tableau.kpis.masse_annuelle !== null" class="text-xs font-semibold text-[#0F172A]">FCFA</p>
                            <p class="text-xs text-[#0F172A]">Masse salariale annuelle</p>
                            <p v-if="tableau.kpis.masse_annuelle === null" class="text-xs text-[#64748B]">{{ tableau.peut_voir_salaire ? 'Non renseignée' : 'Réservée aux RH' }}</p>
                            <Link v-if="tableau.peut_voir_salaire" href="/profils/remunerations/import" class="text-xs font-semibold text-[#1D4ED8] hover:underline">Importer les salaires</Link>
                            <p v-if="formatVariation(tableau.kpis.masse_variation)" class="mt-0.5 flex items-center gap-1 text-xs font-medium" :class="(tableau.kpis.masse_variation ?? 0) < 0 ? 'text-[#B91C1C]' : 'text-[#15803D]'">
                                <ArrowDown v-if="(tableau.kpis.masse_variation ?? 0) < 0" class="h-3 w-3" />
                                <ArrowUp v-else class="h-3 w-3" />
                                {{ formatVariation(tableau.kpis.masse_variation) }}
                            </p>
                        </div>
                    </article>

                    <article class="flex min-w-[190px] items-center gap-3 rounded-xl border border-[#E2E8F0] bg-white px-4 py-3 shadow-sm">
                        <IconePerformance class="h-10 w-10 shrink-0 text-[#DC2626]" />
                        <div class="min-w-0">
                            <p class="text-xl font-bold leading-tight text-[#0F172A]">{{ tableau.kpis.performance === null ? '—' : tableau.kpis.performance }}</p>
                            <p class="text-xs text-[#0F172A]">Performance</p>
                            <p class="text-xs text-[#64748B]">{{ tableau.kpis.performance === null ? (tableau.peut_voir_performance ? 'Non renseignée' : 'Réservée aux RH') : 'Note moyenne' }}</p>
                        </div>
                    </article>
                </div>
            </header>

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="item in onglets"
                        :key="item.id"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium shadow-sm"
                        :class="onglet === item.id ? 'border-[#DC2626] bg-[#DC2626] text-white' : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-[#F8FAFC]'"
                        @click="onglet = item.id"
                    >
                        <component :is="item.icone" class="h-4 w-4" />
                        {{ item.label }}
                    </button>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-[#475569]">
                    Année
                    <select class="h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm text-[#0F172A]" :value="tableau.annee" @change="changerAnnee">
                        <option v-for="annee in tableau.annees" :key="annee" :value="annee">{{ annee }}</option>
                    </select>
                </label>
            </div>

            <ApercuDirection v-show="onglet === 'apercu'" :tableau="tableau" @onglet="onglet = $event" />


            <section v-show="onglet === 'organigramme'" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="mb-5 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Organigramme</h2>
                <OrganigrammeStructure :structure-nom="tableau.structure.nom" :hierarchie="tableau.hierarchie" complet />
            </section>

            <ListeDepartementsStructure
                v-if="tableau.enfants.length"
                v-show="onglet === 'enfants'"
                :departements="tableau.enfants"
                :nom-fichier="tableau.structure.nom"
                :titre="`Liste des ${tableau.structure.libelle_enfants.toLowerCase()}`"
                :colonne="colonneEnfants"
            />

            <ListeCollaborateursStructure v-show="onglet === 'collaborateurs'" :membres="tableau.membres" :titre="titreListe" :nom-fichier="tableau.structure.nom" />

            <section v-show="onglet === 'masse'" class="grid gap-4 xl:grid-cols-5">
                <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-3">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#16A34A]"></span>Évolution de la masse salariale</h2>
                        <Link v-if="tableau.peut_voir_salaire" href="/profils/remunerations/import" class="text-sm font-semibold text-[#1D4ED8] hover:underline">Importer</Link>
                    </div>
                    <template v-if="tableau.kpis.masse_annuelle !== null">
                        <p class="text-3xl font-semibold text-[#0F172A]">{{ formatMontant(tableau.kpis.masse_annuelle) }} <span class="text-base font-medium text-[#64748B]">FCFA</span></p>
                        <p class="mt-1 text-sm text-[#64748B]">Somme des bruts mensuels renseignés, rapportée sur 12 mois. {{ tableau.kpis.masse_couverts }} collaborateur{{ tableau.kpis.masse_couverts > 1 ? 's' : '' }} sur {{ tableau.kpis.collaborateurs }}.</p>
                        <div class="mt-6 flex h-48 items-end gap-4 overflow-x-auto">
                            <div v-for="point in tableau.masse_par_annee" :key="point.annee" class="flex h-full w-12 shrink-0 flex-col items-center justify-end gap-2">
                                <div class="flex w-full flex-1 items-end">
                                    <div class="w-full rounded-t-md bg-[#16A34A]" :style="{ height: hauteur(point.valeur, tableau.masse_par_annee) }"></div>
                                </div>
                                <span class="text-xs text-[#64748B]">{{ point.annee }}</span>
                            </div>
                        </div>
                    </template>
                    <p v-else class="text-sm text-[#64748B]">{{ messageMasse }}</p>
                </div>
                <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-2">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Répartition</h2>
                    <div v-if="tableau.repartition.length" class="flex flex-col items-center gap-4 sm:flex-row">
                        <div class="relative h-36 w-36 shrink-0 rounded-full" :style="{ background: donut }">
                            <div class="absolute inset-5 rounded-full bg-white"></div>
                        </div>
                        <ul class="w-full space-y-2">
                            <li v-for="(part, index) in tableau.repartition" :key="part.libelle" class="flex items-center justify-between gap-3 text-sm">
                                <span class="flex items-center gap-2 text-[#334155]"><span class="h-2.5 w-2.5 rounded-full" :style="{ background: couleurContrat(part.libelle, index) }"></span>{{ part.libelle }}</span>
                                <span class="text-[#64748B]">{{ part.part }} %</span>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="text-sm text-[#64748B]">Aucune répartition disponible.</p>
                </div>
            </section>

            <section v-show="onglet === 'performance'" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#F59E0B]"></span>Performance</h2>
                    <Link v-if="tableau.peut_voir_salaire" href="/profils/performances/import" class="text-sm font-semibold text-[#1D4ED8] hover:underline">Importer</Link>
                </div>
                <div v-if="tableau.evaluations.length" class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="text-xs text-[#64748B]">
                            <tr class="border-b border-[#E2E8F0]">
                                <th class="py-2 pr-3 font-medium">Collaborateur</th>
                                <th class="py-2 pr-3 font-medium">Statut évaluation</th>
                                <th class="py-2 pr-3 font-medium">Note finale</th>
                                <th class="py-2 font-medium">Positionnement</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="evaluation in tableau.evaluations" :key="evaluation.id" class="border-b border-[#F1F5F9]">
                                <td class="py-3 pr-3"><Link :href="`/profils/${evaluation.profil_id}`" class="font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ evaluation.prenom }} {{ evaluation.nom }}</Link></td>
                                <td class="py-3 pr-3 text-[#475569]">{{ evaluation.statut || '—' }}</td>
                                <td class="py-3 pr-3 text-[#475569]">{{ evaluation.note || '—' }}</td>
                                <td class="py-3 text-[#475569]">{{ evaluation.positionnement || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else-if="tableau.peut_voir_performance" class="mt-4 text-sm text-[#64748B]">Aucune évaluation enregistrée pour ces collaborateurs.</p>
                <p v-else class="mt-4 text-sm text-[#64748B]">Les évaluations sont réservées au responsable RH et aux administrateurs.</p>
            </section>

            <section v-show="onglet === 'habilitations'" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Habilitations des collaborateurs</h2>
                    <span class="rounded-full bg-[#EFF6FF] px-2.5 py-0.5 text-xs font-semibold text-[#1D4ED8]">{{ tableau.habilitations.length }} demande{{ tableau.habilitations.length > 1 ? 's' : '' }}</span>
                </div>
                <p v-if="tableau.habilitations.length === 0" class="text-sm text-[#64748B]">Aucune demande d’habilitation pour les collaborateurs de {{ tableau.structure.nom }}.</p>
                <div v-else class="overflow-x-auto rounded-lg border border-[#E2E8F0]">
                    <table class="w-full min-w-[720px] text-left text-[13px]">
                        <thead class="bg-[#EEF2F7] text-xs font-semibold text-[#334155]">
                            <tr>
                                <th class="px-3 py-2.5">Bénéficiaire</th>
                                <th class="px-3 py-2.5">Applications</th>
                                <th class="px-3 py-2.5">Demandeur</th>
                                <th class="px-3 py-2.5">Date</th>
                                <th class="px-3 py-2.5">Statut</th>
                                <th class="px-3 py-2.5 text-right"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="habilitation in tableau.habilitations" :key="habilitation.id" class="border-t border-[#F1F5F9]">
                                <td class="px-3 py-2.5">
                                    <Link :href="`/profils/${habilitation.beneficiaire_id}`" class="font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ habilitation.beneficiaire }}</Link>
                                    <p v-if="habilitation.fonction" class="text-xs text-[#64748B]">{{ habilitation.fonction }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-wrap gap-1">
                                        <span v-for="application in habilitation.applications" :key="application" class="rounded-md bg-[#F1F5F9] px-2 py-0.5 text-xs text-[#334155]">{{ application }}</span>
                                        <span v-if="habilitation.applications.length === 0" class="text-[#94A3B8]">—</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-[#334155]">{{ habilitation.demandeur }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-[#334155]">{{ formatDate(habilitation.date) }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium" :class="tonsStatut[habilitation.ton] ?? tonsStatut.gris">{{ habilitation.statut }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <Link :href="habilitation.href" class="whitespace-nowrap text-xs font-medium text-[#1D4ED8]">Voir la demande</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
</template>
