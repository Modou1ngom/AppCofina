<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, Download, Eye, MoreVertical, Search, Users } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import type { MembreStructure } from '@/types/structure';

const props = defineProps<{
    membres: MembreStructure[];
    titre: string;
    nomFichier: string;
}>();

const parPage = 5;
const recherche = ref('');
const poste = ref('');
const statut = ref('');
const page = ref(1);
const photosRatees = ref<Record<number, boolean>>({});

const postes = computed(() => [...new Set(props.membres.map((membre) => membre.fonction).filter((valeur): valeur is string => !!valeur))].sort());
const statuts = computed(() => [...new Set(props.membres.map((membre) => membre.statut).filter((valeur): valeur is string => !!valeur))].sort());

const filtres = computed(() => {
    const terme = recherche.value.trim().toLowerCase();

    return props.membres.filter((membre) => {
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

const totalPages = computed(() => Math.max(1, Math.ceil(filtres.value.length / parPage)));
const lignes = computed(() => filtres.value.slice((page.value - 1) * parPage, page.value * parPage));
const debut = computed(() => (filtres.value.length === 0 ? 0 : (page.value - 1) * parPage + 1));
const fin = computed(() => Math.min(page.value * parPage, filtres.value.length));
const numeros = computed(() => {
    const premier = Math.max(1, Math.min(page.value - 2, totalPages.value - 4));
    const dernier = Math.min(totalPages.value, premier + 4);

    return Array.from({ length: dernier - premier + 1 }, (_, index) => premier + index);
});

watch([recherche, poste, statut, () => props.membres], () => {
    page.value = 1;
});

const allerA = (numero: number) => {
    page.value = Math.min(totalPages.value, Math.max(1, numero));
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

const formatDate = (valeur?: string | null) => {
    if (!valeur) {
        return '—';
    }
    const [annee, mois, jour] = valeur.slice(0, 10).split('-');

    return jour && mois && annee ? `${jour}/${mois}/${annee}` : valeur;
};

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

const exporter = () => {
    const entete = ['Matricule', 'Nom', 'Prénom', 'Poste', 'Catégorie', 'Département', 'Service / Agence', "Date d'entrée", 'Statut'];
    const contenu = filtres.value.map((membre) => [
        membre.matricule,
        membre.nom,
        membre.prenom,
        membre.fonction,
        membre.categorie,
        membre.departement,
        membre.site,
        formatDate(membre.date_entree),
        libelleStatut(membre.statut),
    ]);
    const csv = [entete, ...contenu]
        .map((ligne) => ligne.map((cellule) => `"${String(cellule ?? '').replaceAll('"', '""')}"`).join(';'))
        .join('\n');
    const url = URL.createObjectURL(new Blob([`\ufeff${csv}`], { type: 'text/csv;charset=utf-8' }));
    const lien = document.createElement('a');
    lien.href = url;
    lien.download = `collaborateurs-${props.nomFichier}.csv`;
    lien.click();
    URL.revokeObjectURL(url);
};

const champ = 'h-10 rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm text-[#0F172A] outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15';
const boutonPage = 'grid h-8 min-w-8 place-items-center rounded-md border px-2 text-sm disabled:cursor-not-allowed disabled:opacity-40';
const boutonNeutre = 'border-[#E2E8F0] bg-white text-[#334155] hover:bg-[#F8FAFC]';
const boutonActif = 'border-[#DC2626] bg-[#DC2626] font-semibold text-white';
</script>

<template>
    <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="flex items-center gap-2 text-base font-semibold text-[#0F172A]">
                <Users class="h-5 w-5 text-[#DC2626]" />
                {{ titre }}
            </h2>
            <span class="rounded-full bg-[#FEE2E2] px-2.5 py-0.5 text-xs font-semibold text-[#DC2626]">
                {{ membres.length }} collaborateur{{ membres.length > 1 ? 's' : '' }}
            </span>
        </div>

        <div class="mb-4 flex flex-wrap items-center gap-2">
            <label class="relative min-w-[160px] flex-1">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                <input v-model="recherche" type="search" placeholder="Rechercher un collaborateur..." :class="[champ, 'w-full pl-9']" />
            </label>
            <select v-model="poste" :class="[champ, 'w-32 truncate']" aria-label="Poste">
                <option value="">Tous les postes</option>
                <option v-for="valeur in postes" :key="valeur" :value="valeur">{{ valeur }}</option>
            </select>
            <select v-model="statut" :class="[champ, 'w-32 truncate']" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <option v-for="valeur in statuts" :key="valeur" :value="valeur">{{ libelleStatut(valeur) }}</option>
            </select>
            <button type="button" class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC]" @click="exporter">
                <Download class="h-4 w-4 text-[#DC2626]" />
                Exporter
            </button>
        </div>

        <div class="overflow-x-auto rounded-lg border border-[#E2E8F0]">
            <table class="w-full min-w-[720px] text-left text-[13px]">
                <thead class="bg-[#EEF2F7] text-xs font-semibold text-[#334155]">
                    <tr>
                        <th class="whitespace-nowrap px-3 py-2.5">Photo</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Matricule</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Nom &amp; Prénom</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Poste</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Catégorie</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Date d'entrée</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Statut</th>
                        <th class="px-3 py-2.5 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="lignes.length === 0">
                        <td colspan="8" class="px-3 py-6 text-center text-sm text-[#64748B]">Aucun collaborateur pour cette sélection.</td>
                    </tr>
                    <tr v-for="membre in lignes" :key="membre.id" class="border-t border-[#F1F5F9]">
                        <td class="px-3 py-2">
                            <img
                                v-if="membre.photo && !photosRatees[membre.id]"
                                :src="`/profils/${membre.id}/documents/photo`"
                                alt=""
                                class="h-9 w-9 rounded-full object-cover"
                                @error="marquerPhoto(membre.id)"
                            />
                            <span v-else class="grid h-9 w-9 place-items-center rounded-full bg-[#F1F5F9] text-[11px] font-semibold text-[#334155]">{{ initiales(membre.prenom, membre.nom) }}</span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2 text-[#334155]">{{ membre.matricule }}</td>
                        <td class="px-3 py-2">
                            <Link :href="`/profils/${membre.id}`" class="whitespace-nowrap font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ membre.nom }} {{ membre.prenom }}</Link>
                        </td>
                        <td class="max-w-[220px] px-3 py-2 text-[#334155]"><span class="line-clamp-2" :title="membre.fonction || undefined">{{ membre.fonction || '—' }}</span></td>
                        <td class="whitespace-nowrap px-3 py-2 text-[#334155]">{{ membre.categorie || '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-2 text-[#334155]">{{ formatDate(membre.date_entree) }}</td>
                        <td class="px-3 py-2">
                            <span
                                class="rounded-md px-2 py-0.5 text-xs font-medium"
                                :class="membre.statut?.toLowerCase() === 'actif' ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#475569]'"
                            >
                                {{ libelleStatut(membre.statut) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <button type="button" class="inline-grid h-8 w-8 place-items-center rounded-md text-[#334155] hover:bg-[#F1F5F9]" :aria-label="`Actions pour ${membre.prenom} ${membre.nom}`">
                                        <MoreVertical class="h-4 w-4" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-44 rounded-lg border border-[#E2E8F0] bg-white">
                                    <DropdownMenuItem as-child>
                                        <Link :href="`/profils/${membre.id}`" class="flex w-full items-center gap-2 text-[#0F172A]">
                                            <Eye class="h-4 w-4 text-[#475569]" />
                                            Voir la fiche
                                        </Link>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-[#64748B]">
            <p>Affichage de {{ debut }} à {{ fin }} sur {{ filtres.length }} élément{{ filtres.length > 1 ? 's' : '' }}</p>
            <nav class="flex items-center gap-1" aria-label="Pagination">
                <button type="button" :class="[boutonPage, boutonNeutre]" :disabled="page === 1" aria-label="Première page" @click="allerA(1)"><ChevronsLeft class="h-4 w-4" /></button>
                <button type="button" :class="[boutonPage, boutonNeutre]" :disabled="page === 1" aria-label="Page précédente" @click="allerA(page - 1)"><ChevronLeft class="h-4 w-4" /></button>
                <button
                    v-for="numero in numeros"
                    :key="numero"
                    type="button"
                    :class="[boutonPage, numero === page ? boutonActif : boutonNeutre]"
                    :aria-current="numero === page ? 'page' : undefined"
                    @click="allerA(numero)"
                >
                    {{ numero }}
                </button>
                <button type="button" :class="[boutonPage, boutonNeutre]" :disabled="page === totalPages" aria-label="Page suivante" @click="allerA(page + 1)"><ChevronRight class="h-4 w-4" /></button>
                <button type="button" :class="[boutonPage, boutonNeutre]" :disabled="page === totalPages" aria-label="Dernière page" @click="allerA(totalPages)"><ChevronsRight class="h-4 w-4" /></button>
            </nav>
        </div>
    </section>
</template>
