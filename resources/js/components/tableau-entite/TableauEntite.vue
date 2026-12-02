<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Building2, ChevronLeft, ChevronRight, Download, History, Home, Landmark, Network, Search, Target, Users, Wallet } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import OrganigrammeEntite from './OrganigrammeEntite.vue';
import type { PointAnnee as Point, TableauEntite } from './types';

const props = defineProps<{ tableau: TableauEntite }>();

const videEnfants = computed(() =>
    props.tableau.entite.type === 'direction' ? 'Aucun département rattaché.' : 'Aucun service ni agence rattaché.',
);
const enfantsAvecEffectif = computed(() => props.tableau.enfants.filter((enfant) => enfant.effectif !== null));
const libelleRattachement = computed(() => (props.tableau.entite.type === 'direction' ? 'Département' : 'Service / Agence'));
const rattachement = (membre: TableauEntite['membres'][number]) =>
    props.tableau.entite.type === 'direction' ? membre.departement : membre.site;

const onglets = [
    { id: 'apercu', label: "Vue d'ensemble", icone: Home },
    { id: 'organigramme', label: 'Organigramme', icone: Network },
    { id: 'collaborateurs', label: 'Collaborateurs', icone: Users },
    { id: 'masse', label: 'Masse salariale', icone: Wallet },
    { id: 'performance', label: 'Performance', icone: Target },
    { id: 'historique', label: 'Historique', icone: History },
];

const couleurs = ['#2563EB', '#16A34A', '#7C3AED', '#F59E0B', '#0F172A', '#94A3B8'];
const onglet = ref('apercu');
const recherche = ref('');
const poste = ref('');
const statut = ref('');
const page = ref(1);
const parPage = 5;
const photosRatees = ref<Record<number, boolean>>({});

const postes = computed(() => [...new Set(props.tableau.membres.map((membre) => membre.fonction).filter((valeur): valeur is string => !!valeur))].sort());
const statuts = computed(() => [...new Set(props.tableau.membres.map((membre) => membre.statut).filter((valeur): valeur is string => !!valeur))].sort());

const membresFiltres = computed(() => {
    const terme = recherche.value.trim().toLowerCase();

    return props.tableau.membres.filter((membre) => {
        if (poste.value && membre.fonction !== poste.value) {
            return false;
        }
        if (statut.value && membre.statut !== statut.value) {
            return false;
        }
        if (!terme) {
            return true;
        }

        return [membre.prenom, membre.nom, membre.matricule, membre.fonction, membre.categorie, membre.departement, membre.site]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
            .includes(terme);
    });
});

const pages = computed(() => Math.max(1, Math.ceil(membresFiltres.value.length / parPage)));
const pageCourante = computed(() => {
    const debut = (page.value - 1) * parPage;

    return membresFiltres.value.slice(debut, debut + parPage);
});
const apercu = computed(() => props.tableau.membres.slice(0, 5));

watch([recherche, poste, statut, () => props.tableau.annee], () => {
    page.value = 1;
});

const donut = computed(() => {
    if (!props.tableau.repartition.length) {
        return '#E2E8F0';
    }

    let curseur = 0;
    const stops = props.tableau.repartition.map((part, index) => {
        const debut = curseur;
        curseur += part.part;

        return `${couleurs[index % couleurs.length]} ${debut}% ${curseur}%`;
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

const libelleStatut = (valeur?: string | null) => {
    if (!valeur) {
        return 'Non renseigné';
    }
    if (valeur.toLowerCase() === 'actif') {
        return 'Actif';
    }
    if (valeur.toLowerCase() === 'inactif') {
        return 'Inactif';
    }

    return valeur;
};

const initiales = (prenom?: string | null, nom?: string | null) => {
    const lettres = `${prenom ?? ''} ${nom ?? ''}`
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((mot) => mot.charAt(0))
        .join('')
        .toUpperCase();

    return lettres || '—';
};

const marquerPhoto = (id: number) => {
    photosRatees.value = { ...photosRatees.value, [id]: true };
};

const hauteur = (valeur: number, serie: Point[]) => {
    const maximum = Math.max(...serie.map((point) => point.valeur), 0);
    if (valeur <= 0 || maximum <= 0) {
        return '0%';
    }

    return `${Math.max(8, Math.round((valeur / maximum) * 100))}%`;
};

const exporter = () => {
    const entete = ['Matricule', 'Nom', 'Prénom', 'Poste', 'Catégorie', libelleRattachement.value, "Date d'entrée", 'Statut'];
    const lignes = membresFiltres.value.map((membre) => [
        membre.matricule,
        membre.nom,
        membre.prenom,
        membre.fonction,
        membre.categorie,
        rattachement(membre),
        formatDate(membre.date_entree),
        libelleStatut(membre.statut),
    ]);
    const csv = [entete, ...lignes]
        .map((ligne) => ligne.map((cellule) => `"${String(cellule ?? '').replaceAll('"', '""')}"`).join(';'))
        .join('\n');
    const url = URL.createObjectURL(new Blob([`\ufeff${csv}`], { type: 'text/csv;charset=utf-8' }));
    const lien = document.createElement('a');
    lien.href = url;
    lien.download = `collaborateurs-${props.tableau.entite.nom}.csv`;
    lien.click();
    URL.revokeObjectURL(url);
};

const debutAffichage = computed(() => (membresFiltres.value.length === 0 ? 0 : (page.value - 1) * parPage + 1));
const finAffichage = computed(() => Math.min(page.value * parPage, membresFiltres.value.length));
</script>

<template>
        <div class="flex flex-col gap-5 bg-[#F8FAFC] p-4 md:p-6">
            <slot name="avant" />
            <header class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div class="flex min-w-0 gap-4">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-[#2563EB] text-white">
                        <Landmark v-if="tableau.entite.type === 'direction'" class="h-7 w-7" />
                        <Building2 v-else class="h-7 w-7" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wide text-[#64748B]">
                            {{ tableau.entite.type_libelle }}
                            <template v-if="tableau.entite.parent">
                                ·
                                <Link v-if="tableau.entite.parent.href" :href="tableau.entite.parent.href" class="text-[#1D4ED8]">{{ tableau.entite.parent.nom }}</Link>
                                <span v-else>{{ tableau.entite.parent.nom }}</span>
                            </template>
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-semibold tracking-tight text-[#0F172A]">{{ tableau.entite.nom }}</h1>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="tableau.entite.actif ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#475569]'">
                                {{ tableau.entite.actif ? 'Actif' : 'Inactif' }}
                            </span>
                        </div>
                        <p v-if="tableau.entite.description" class="mt-1 max-w-xl text-sm text-[#64748B]">{{ tableau.entite.description }}</p>
                        <Link v-if="tableau.entite.modifier_href" :href="tableau.entite.modifier_href" class="mt-2 inline-block text-sm font-medium text-[#1D4ED8]">Modifier</Link>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <article class="min-w-[180px] rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-[#DBEAFE] text-[#1D4ED8]"><Users class="h-5 w-5" /></span>
                            <div>
                                <p class="text-xl font-semibold text-[#0F172A]">{{ tableau.kpis.collaborateurs }}</p>
                                <p class="text-xs text-[#64748B]">Collaborateurs</p>
                            </div>
                        </div>
                        <p v-if="formatVariation(tableau.kpis.collaborateurs_variation)" class="mt-2 text-xs font-medium" :class="(tableau.kpis.collaborateurs_variation ?? 0) < 0 ? 'text-[#B91C1C]' : 'text-[#15803D]'">
                            {{ formatVariation(tableau.kpis.collaborateurs_variation) }}
                        </p>
                    </article>

                    <article class="min-w-[180px] rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-[#DCFCE7] text-[#15803D]"><Wallet class="h-5 w-5" /></span>
                            <div>
                                <p class="text-xl font-semibold text-[#0F172A]">
                                    {{ tableau.kpis.masse_annuelle === null ? '—' : formatMontant(tableau.kpis.masse_annuelle) }}
                                </p>
                                <p class="text-xs text-[#64748B]">{{ tableau.kpis.masse_annuelle === null ? 'Masse salariale non renseignée' : 'FCFA · masse annuelle' }}</p>
                            </div>
                        </div>
                        <p v-if="formatVariation(tableau.kpis.masse_variation)" class="mt-2 text-xs font-medium" :class="(tableau.kpis.masse_variation ?? 0) < 0 ? 'text-[#B91C1C]' : 'text-[#15803D]'">
                            {{ formatVariation(tableau.kpis.masse_variation) }}
                        </p>
                    </article>

                    <article class="min-w-[180px] rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-[#FFEDD5] text-[#C2410C]"><Target class="h-5 w-5" /></span>
                            <div>
                                <p class="text-xl font-semibold text-[#0F172A]">{{ tableau.kpis.performance === null ? '—' : tableau.kpis.performance }}</p>
                                <p class="text-xs text-[#64748B]">{{ tableau.kpis.performance === null ? 'Performance non renseignée' : 'Note moyenne' }}</p>
                            </div>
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
                        class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium"
                        :class="onglet === item.id ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:bg-white'"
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

            <div v-show="onglet === 'apercu'" class="grid gap-4 xl:grid-cols-5">
                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-3">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Organigramme</h2>
                        <button type="button" class="text-sm font-medium text-[#1D4ED8]" @click="onglet = 'organigramme'">Voir le détail</button>
                    </div>
                    <OrganigrammeEntite :nom="tableau.entite.nom" :responsable="tableau.responsable" :enfants="tableau.enfants" :vide-texte="videEnfants" :peut-ouvrir-profils="tableau.peut_ouvrir_profils" />
                </section>

                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-2">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Indicateurs</h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div v-for="(indicateur, index) in tableau.indicateurs" :key="indicateur.libelle" class="flex flex-col items-center text-center">
                            <span class="grid h-20 w-20 place-items-center rounded-full border-8 text-lg font-semibold text-[#0F172A]" :style="{ borderColor: couleurs[index % couleurs.length] }">
                                {{ indicateur.valeur ?? '—' }}
                            </span>
                            <span class="mt-2 text-xs text-[#64748B]">{{ indicateur.libelle }}</span>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-3">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Collaborateurs</h2>
                        <button type="button" class="text-sm font-medium text-[#1D4ED8]" @click="onglet = 'collaborateurs'">{{ tableau.membres.length }} collaborateur{{ tableau.membres.length > 1 ? 's' : '' }}</button>
                    </div>
                    <p v-if="apercu.length === 0" class="text-sm text-[#64748B]">Aucun collaborateur rattaché à {{ tableau.entite.nom }}.</p>
                    <ul v-else class="divide-y divide-[#E2E8F0]">
                        <li v-for="membre in apercu" :key="membre.id" class="flex items-center justify-between gap-3 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <img v-if="membre.photo && !photosRatees[membre.id]" :src="`/profils/${membre.id}/documents/photo`" alt="" class="h-9 w-9 rounded-full object-cover" @error="marquerPhoto(membre.id)" />
                                <span v-else class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#F1F5F9] text-[11px] font-semibold text-[#334155]">{{ initiales(membre.prenom, membre.nom) }}</span>
                                <div class="min-w-0">
                                    <Link v-if="tableau.peut_ouvrir_profils" :href="`/profils/${membre.id}`" class="block truncate text-sm font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ membre.prenom }} {{ membre.nom }}</Link>
                                    <p v-else class="truncate text-sm font-medium text-[#0F172A]">{{ membre.prenom }} {{ membre.nom }}</p>
                                    <p class="truncate text-xs text-[#64748B]">{{ membre.matricule }}<template v-if="membre.fonction"> · {{ membre.fonction }}</template></p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium" :class="membre.statut?.toLowerCase() === 'actif' ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#475569]'">{{ libelleStatut(membre.statut) }}</span>
                        </li>
                    </ul>
                </section>

                <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-2">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#16A34A]"></span>Masse salariale</h2>
                    <template v-if="tableau.kpis.masse_annuelle !== null">
                        <p class="text-2xl font-semibold text-[#0F172A]">{{ formatMontant(tableau.kpis.masse_annuelle) }} <span class="text-sm font-medium text-[#64748B]">FCFA</span></p>
                        <p class="mt-1 text-xs text-[#64748B]">Brut mensuel renseigné × 12, pour {{ tableau.kpis.masse_couverts }} collaborateur{{ tableau.kpis.masse_couverts > 1 ? 's' : '' }} sur {{ tableau.kpis.collaborateurs }}.</p>
                        <button type="button" class="mt-3 text-sm font-medium text-[#1D4ED8]" @click="onglet = 'masse'">Voir le détail</button>
                    </template>
                    <p v-else-if="tableau.peut_voir_salaire" class="text-sm text-[#64748B]">Aucune rémunération enregistrée pour ces collaborateurs.</p>
                    <p v-else class="text-sm text-[#64748B]">Réservée au responsable RH et aux administrateurs.</p>

                    <h3 class="mb-3 mt-6 text-sm font-semibold text-[#0F172A]">Effectif par {{ libelleRattachement.toLowerCase() }}</h3>
                    <p v-if="enfantsAvecEffectif.length === 0" class="text-sm text-[#64748B]">{{ videEnfants }}</p>
                    <ul v-else class="space-y-3">
                        <li v-for="(enfant, index) in enfantsAvecEffectif" :key="enfant.id">
                            <div class="mb-1 flex justify-between text-xs text-[#475569]">
                                <span>{{ enfant.nom }}</span>
                                <span>{{ enfant.effectif }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-[#F1F5F9]">
                                <div class="h-full rounded-full" :style="{ width: hauteur(enfant.effectif ?? 0, enfantsAvecEffectif.map((item) => ({ annee: 0, valeur: item.effectif ?? 0 }))), background: couleurs[index % couleurs.length] }"></div>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>

            <section v-show="onglet === 'organigramme'" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="mb-5 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Organigramme</h2>
                <OrganigrammeEntite :nom="tableau.entite.nom" :responsable="tableau.responsable" :enfants="tableau.enfants" :vide-texte="videEnfants" :peut-ouvrir-profils="tableau.peut_ouvrir_profils" />
            </section>

            <section v-show="onglet === 'collaborateurs'" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Liste des collaborateurs</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="relative">
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                            <input v-model="recherche" type="search" placeholder="Rechercher" class="h-10 rounded-xl border border-[#E2E8F0] bg-white pl-9 pr-3 text-sm" />
                        </label>
                        <select v-model="poste" class="h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                            <option value="">Tous les postes</option>
                            <option v-for="valeur in postes" :key="valeur" :value="valeur">{{ valeur }}</option>
                        </select>
                        <select v-model="statut" class="h-10 rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">
                            <option value="">Tous les statuts</option>
                            <option v-for="valeur in statuts" :key="valeur" :value="valeur">{{ libelleStatut(valeur) }}</option>
                        </select>
                        <Button type="button" variant="outline" @click="exporter">
                            <Download class="mr-2 h-4 w-4" />
                            Exporter
                        </Button>
                    </div>
                </div>

                <p v-if="membresFiltres.length === 0" class="text-sm text-[#64748B]">Aucun collaborateur pour cette sélection.</p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="text-xs text-[#64748B]">
                            <tr class="border-b border-[#E2E8F0]">
                                <th class="py-2 pr-3 font-medium">Photo</th>
                                <th class="py-2 pr-3 font-medium">Matricule</th>
                                <th class="py-2 pr-3 font-medium">Nom & prénom</th>
                                <th class="py-2 pr-3 font-medium">Poste</th>
                                <th class="py-2 pr-3 font-medium">{{ libelleRattachement }}</th>
                                <th class="py-2 pr-3 font-medium">Catégorie</th>
                                <th class="py-2 pr-3 font-medium">Date d'entrée</th>
                                <th class="py-2 font-medium">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="membre in pageCourante" :key="membre.id" class="border-b border-[#F1F5F9]">
                                <td class="py-3 pr-3">
                                    <img v-if="membre.photo && !photosRatees[membre.id]" :src="`/profils/${membre.id}/documents/photo`" alt="" class="h-9 w-9 rounded-full object-cover" @error="marquerPhoto(membre.id)" />
                                    <span v-else class="grid h-9 w-9 place-items-center rounded-full bg-[#F1F5F9] text-[11px] font-semibold text-[#334155]">{{ initiales(membre.prenom, membre.nom) }}</span>
                                </td>
                                <td class="py-3 pr-3 text-[#475569]">{{ membre.matricule }}</td>
                                <td class="py-3 pr-3">
                                    <Link v-if="tableau.peut_ouvrir_profils" :href="`/profils/${membre.id}`" class="font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ membre.nom }} {{ membre.prenom }}</Link>
                                    <span v-else class="font-medium text-[#0F172A]">{{ membre.nom }} {{ membre.prenom }}</span>
                                </td>
                                <td class="py-3 pr-3 text-[#475569]">{{ membre.fonction || '—' }}</td>
                                <td class="py-3 pr-3 text-[#475569]">{{ rattachement(membre) || '—' }}</td>
                                <td class="py-3 pr-3 text-[#475569]">{{ membre.categorie || '—' }}</td>
                                <td class="py-3 pr-3 text-[#475569]">{{ formatDate(membre.date_entree) }}</td>
                                <td class="py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="membre.statut?.toLowerCase() === 'actif' ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#475569]'">{{ libelleStatut(membre.statut) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="membresFiltres.length > 0" class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-[#64748B]">
                    <p>Affichage de {{ debutAffichage }} à {{ finAffichage }} sur {{ membresFiltres.length }}</p>
                    <div class="flex items-center gap-1">
                        <button type="button" class="grid h-8 w-8 place-items-center rounded-lg border border-[#E2E8F0]" :disabled="page === 1" @click="page = Math.max(1, page - 1)"><ChevronLeft class="h-4 w-4" /></button>
                        <button v-for="numero in pages" :key="numero" type="button" class="grid h-8 min-w-8 place-items-center rounded-lg px-2" :class="numero === page ? 'bg-[#2563EB] text-white' : 'border border-[#E2E8F0]'" @click="page = numero">{{ numero }}</button>
                        <button type="button" class="grid h-8 w-8 place-items-center rounded-lg border border-[#E2E8F0]" :disabled="page === pages" @click="page = Math.min(pages, page + 1)"><ChevronRight class="h-4 w-4" /></button>
                    </div>
                </div>
            </section>

            <section v-show="onglet === 'masse'" class="grid gap-4 xl:grid-cols-5">
                <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-3">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#16A34A]"></span>Évolution de la masse salariale</h2>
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
                    <p v-else-if="tableau.peut_voir_salaire" class="text-sm text-[#64748B]">Aucune rémunération enregistrée pour ces collaborateurs.</p>
                    <p v-else class="text-sm text-[#64748B]">La masse salariale est réservée au responsable RH et aux administrateurs.</p>
                </div>
                <div class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm xl:col-span-2">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Répartition</h2>
                    <div v-if="tableau.repartition.length" class="flex flex-col items-center gap-4 sm:flex-row">
                        <div class="relative h-36 w-36 shrink-0 rounded-full" :style="{ background: donut }">
                            <div class="absolute inset-5 rounded-full bg-white"></div>
                        </div>
                        <ul class="w-full space-y-2">
                            <li v-for="(part, index) in tableau.repartition" :key="part.libelle" class="flex items-center justify-between gap-3 text-sm">
                                <span class="flex items-center gap-2 text-[#334155]"><span class="h-2.5 w-2.5 rounded-full" :style="{ background: couleurs[index % couleurs.length] }"></span>{{ part.libelle }}</span>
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
                <p v-else class="mt-4 text-sm text-[#64748B]">Aucune évaluation enregistrée pour ces collaborateurs.</p>
            </section>

            <section v-show="onglet === 'historique'" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Historique</h2>
                <p v-if="tableau.historique.length === 0" class="text-sm text-[#64748B]">Aucun événement enregistré.</p>
                <ol v-else class="space-y-4">
                    <li v-for="(evenement, index) in tableau.historique" :key="`${evenement.date}-${evenement.profil_id}-${index}`" class="flex gap-4">
                        <div class="flex flex-col items-center">
                            <span class="mt-1 h-2.5 w-2.5 rounded-full bg-[#2563EB]"></span>
                            <span v-if="index < tableau.historique.length - 1" class="w-px flex-1 bg-[#E2E8F0]"></span>
                        </div>
                        <div class="pb-2">
                            <p class="text-xs text-[#64748B]">{{ formatDate(evenement.date) }}</p>
                            <p class="text-sm font-medium text-[#0F172A]">{{ evenement.titre }}</p>
                            <Link v-if="tableau.peut_ouvrir_profils" :href="`/profils/${evenement.profil_id}`" class="text-sm text-[#1D4ED8]">{{ evenement.prenom }} {{ evenement.nom }}</Link>
                            <p v-else class="text-sm text-[#0F172A]">{{ evenement.prenom }} {{ evenement.nom }}</p>
                            <p v-if="evenement.detail" class="text-sm text-[#475569]">{{ evenement.detail }}</p>
                            <p v-if="evenement.montant !== null && evenement.montant !== undefined" class="text-sm text-[#475569]">{{ formatMontant(evenement.montant) }} FCFA brut mensuel</p>
                        </div>
                    </li>
                </ol>
            </section>

            <section v-show="onglet === 'apercu' && tableau.effectif_par_annee.length > 1" class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold text-[#0F172A]"><span class="h-4 w-1 rounded-full bg-[#2563EB]"></span>Évolution de l'effectif</h2>
                <div class="flex h-48 items-end gap-4 overflow-x-auto">
                    <div v-for="point in tableau.effectif_par_annee" :key="point.annee" class="flex h-full w-12 shrink-0 flex-col items-center justify-end gap-2">
                        <div class="flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-md bg-[#2563EB]" :style="{ height: hauteur(point.valeur, tableau.effectif_par_annee) }"></div>
                        </div>
                        <span class="text-xs text-[#64748B]">{{ point.annee }}</span>
                    </div>
                </div>
            </section>
        </div>
</template>
