<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Building2, ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, Download, Eye, MoreVertical, Search } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import type { EnfantStructure } from '@/types/structure';

const props = defineProps<{
    departements: EnfantStructure[];
    nomFichier: string;
    titre: string;
    colonne: string;
}>();

const parPage = 5;
const recherche = ref('');
const responsableFiltre = ref('');
const page = ref(1);
const photosRatees = ref<Record<number, boolean>>({});

const departements = computed(() => props.departements);
const badge = computed(() => {
    const nombre = departements.value.length;
    const libelle = props.titre.replace(/^Liste des /i, '');
    const texte = nombre > 1 || libelle.includes(' et ') ? libelle : libelle.replace(/s$/, '');

    return `${nombre} ${texte}`;
});
const typesMelanges = computed(() => new Set(departements.value.map((enfant) => enfant.type)).size > 1);
const voirLibelle = (type: string) => (type.toLowerCase() === 'agence' ? "Voir l'agence" : `Voir le ${type.toLowerCase()}`);

const filtres = computed(() => {
    const terme = recherche.value.trim().toLowerCase();

    return departements.value.filter((departement) => {
        if (responsableFiltre.value === 'renseigne' && !departement.responsable) {
            return false;
        }
        if (responsableFiltre.value === 'manquant' && departement.responsable) {
            return false;
        }
        if (!terme) {
            return true;
        }

        const responsable = departement.responsable;

        return [departement.nom, responsable?.prenom, responsable?.nom, responsable?.matricule, responsable?.fonction]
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

watch([recherche, responsableFiltre, () => props.departements], () => {
    page.value = 1;
});

const allerA = (numero: number) => {
    page.value = Math.min(totalPages.value, Math.max(1, numero));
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
    const entete = ['Département', 'Effectif', 'Responsable', 'Matricule'];
    const contenu = filtres.value.map((departement) => [
        departement.nom,
        departement.effectif ?? '',
        departement.responsable ? `${departement.responsable.nom} ${departement.responsable.prenom}` : '',
        departement.responsable?.matricule,
    ]);
    const csv = [entete, ...contenu]
        .map((ligne) => ligne.map((cellule) => `"${String(cellule ?? '').replaceAll('"', '""')}"`).join(';'))
        .join('\n');
    const url = URL.createObjectURL(new Blob([`\ufeff${csv}`], { type: 'text/csv;charset=utf-8' }));
    const lien = document.createElement('a');
    lien.href = url;
    lien.download = `departements-${props.nomFichier}.csv`;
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
                <Building2 class="h-5 w-5 text-[#DC2626]" />
                {{ titre }}
            </h2>
            <span class="rounded-full bg-[#FEE2E2] px-2.5 py-0.5 text-xs font-semibold text-[#DC2626]">
                {{ badge }}
            </span>
        </div>

        <div class="mb-4 flex flex-wrap items-center gap-2">
            <label class="relative min-w-[160px] flex-1">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                <input v-model="recherche" type="search" :placeholder="colonne === 'Structure' ? 'Rechercher une structure...' : `Rechercher un ${colonne.toLowerCase()}...`" :class="[champ, 'w-full pl-9']" />
            </label>
            <select v-model="responsableFiltre" :class="[champ, 'w-44 truncate']" aria-label="Responsable">
                <option value="">Tous les responsables</option>
                <option value="renseigne">Responsable renseigné</option>
                <option value="manquant">Responsable manquant</option>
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
                        <th class="whitespace-nowrap px-3 py-2.5">{{ colonne }}</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Responsable</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Matricule</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Effectif</th>
                        <th class="px-3 py-2.5 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="lignes.length === 0">
                        <td colspan="6" class="px-3 py-6 text-center text-sm text-[#64748B]">{{ colonne === 'Structure' ? 'Aucune structure' : `Aucun ${colonne.toLowerCase()}` }} pour cette sélection.</td>
                    </tr>
                    <tr v-for="departement in lignes" :key="departement.id" class="border-t border-[#F1F5F9]">
                        <td class="px-3 py-2">
                            <img
                                v-if="departement.responsable?.photo && !photosRatees[departement.responsable.id]"
                                :src="`/profils/${departement.responsable.id}/documents/photo`"
                                alt=""
                                class="h-9 w-9 rounded-full object-cover"
                                @error="marquerPhoto(departement.responsable.id)"
                            />
                            <span
                                v-else
                                class="grid h-9 w-9 place-items-center rounded-full bg-[#F1F5F9] text-[11px] font-semibold text-[#334155]"
                            >
                                {{ departement.responsable ? initiales(departement.responsable.prenom, departement.responsable.nom) : '—' }}
                            </span>
                        </td>
                        <td class="px-3 py-2">
                            <Link :href="departement.href" class="font-medium text-[#0F172A] hover:text-[#1D4ED8]">{{ departement.nom }}</Link>
                            <p v-if="typesMelanges" class="text-[11px] text-[#64748B]">{{ departement.type }}</p>
                        </td>
                        <td class="px-3 py-2">
                            <Link
                                v-if="departement.responsable"
                                :href="`/profils/${departement.responsable.id}`"
                                class="whitespace-nowrap font-medium text-[#0F172A] hover:text-[#1D4ED8]"
                            >
                                {{ departement.responsable.nom }} {{ departement.responsable.prenom }}
                            </Link>
                            <span v-else class="text-[#94A3B8]">Non renseigné</span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2 text-[#334155]">{{ departement.responsable?.matricule || '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-2 text-[#334155]">{{ departement.effectif ?? '—' }}</td>
                        <td class="px-3 py-2 text-center">
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <button type="button" class="inline-grid h-8 w-8 place-items-center rounded-md text-[#334155] hover:bg-[#F1F5F9]" :aria-label="`Actions pour ${departement.nom}`">
                                        <MoreVertical class="h-4 w-4" />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-52 rounded-lg border border-[#E2E8F0] bg-white">
                                    <DropdownMenuItem as-child>
                                        <Link :href="departement.href" class="flex w-full items-center gap-2 text-[#0F172A]">
                                            <Eye class="h-4 w-4 text-[#475569]" />
                                            {{ voirLibelle(departement.type) }}
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem v-if="departement.responsable" as-child>
                                        <Link :href="`/profils/${departement.responsable.id}`" class="flex w-full items-center gap-2 text-[#0F172A]">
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
            <nav class="flex items-center gap-1" :aria-label="`Pagination des ${titre.replace(/^Liste des /i, '').toLowerCase()}`">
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
