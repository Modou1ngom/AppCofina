<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Link2 } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import NoeudOrganigramme from '@/components/NoeudOrganigramme.vue';
import ProfilSearchSelect from '@/components/ProfilSearchSelect.vue';
import type { HierarchieStructure, NoeudHierarchie } from '@/types/structure';

const props = withDefaults(
    defineProps<{
        structureNom: string;
        hierarchie: HierarchieStructure;
        complet?: boolean;
    }>(),
    { complet: false },
);

const emit = defineEmits<{ voir: [] }>();

const editeur = ref<HTMLElement | null>(null);
const collaborateurId = ref<number | null>(null);
const confirmation = ref('');
const form = useForm<{ n_plus_1_id: number | null }>({ n_plus_1_id: null });

const photosRatees = ref<Record<number, boolean>>({});
const marquerPhoto = (id: number) => {
    photosRatees.value = { ...photosRatees.value, [id]: true };
};
const initiales = (prenom?: string | null, nom?: string | null) =>
    `${prenom ?? ''} ${nom ?? ''}`
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((mot) => mot.charAt(0))
        .join('')
        .toUpperCase() || '—';
const directs = computed(() => props.hierarchie.racine?.enfants ?? []);

const nombreOrphelins = computed(() => props.hierarchie.orphelins.reduce((total, noeud) => total + 1 + noeud.equipe, 0));
const choixN1 = computed(() => props.hierarchie.choix.filter((profil) => profil.id !== collaborateurId.value));

const definir = async (noeud: NoeudHierarchie) => {
    if (!props.complet) {
        emit('voir');
        return;
    }
    collaborateurId.value = noeud.id;
    form.n_plus_1_id = null;
    form.clearErrors();
    confirmation.value = '';
    await nextTick();
    editeur.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const enregistrer = () => {
    if (collaborateurId.value === null) {
        return;
    }
    form.post(`/profils/${collaborateurId.value}/n-plus-1`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmation.value = 'Relation enregistrée. L’organigramme est à jour.';
            collaborateurId.value = null;
            form.reset();
        },
    });
};
</script>

<template>
    <div class="flex flex-col gap-6">
        <div v-if="!complet" class="flex flex-col items-center">
            <article v-if="hierarchie.racine" class="flex w-full max-w-xs items-center gap-3 rounded-xl border border-[#93C5FD] bg-[#EFF6FF] px-3 py-2.5">
                <img
                    v-if="hierarchie.racine.photo && !photosRatees[hierarchie.racine.id]"
                    :src="`/profils/${hierarchie.racine.id}/documents/photo`"
                    alt=""
                    class="h-11 w-11 shrink-0 rounded-full object-cover"
                    @error="marquerPhoto(hierarchie.racine.id)"
                />
                <span v-else class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white text-xs font-semibold text-[#1D4ED8]">{{ initiales(hierarchie.racine.prenom, hierarchie.racine.nom) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-[#0F172A]">{{ hierarchie.racine.fonction || 'Responsable' }}</p>
                    <Link :href="`/profils/${hierarchie.racine.id}`" class="block truncate text-[13px] text-[#334155] hover:text-[#1D4ED8]">{{ hierarchie.racine.prenom }} {{ hierarchie.racine.nom }}</Link>
                    <p class="text-xs text-[#64748B]">{{ hierarchie.racine.equipe }} pers. dans son équipe</p>
                </div>
            </article>
            <article v-else class="w-full max-w-xs rounded-xl border border-dashed border-[#CBD5E1] bg-white px-4 py-3 text-center">
                <p class="text-sm font-semibold text-[#0F172A]">{{ structureNom }}</p>
                <p class="mt-0.5 text-xs text-[#64748B]">Responsable non renseigné</p>
            </article>

            <template v-if="directs.length">
                <div class="h-4 w-px bg-[#CBD5E1]"></div>
                <ul class="grid w-full gap-2 border-t border-[#CBD5E1] pt-4 sm:grid-cols-2 2xl:grid-cols-3">
                    <li v-for="noeud in directs.slice(0, 6)" :key="noeud.id" class="flex items-center gap-2.5 rounded-xl border border-[#E2E8F0] bg-white px-3 py-2">
                        <img
                            v-if="noeud.photo && !photosRatees[noeud.id]"
                            :src="`/profils/${noeud.id}/documents/photo`"
                            alt=""
                            class="h-9 w-9 shrink-0 rounded-full object-cover"
                            @error="marquerPhoto(noeud.id)"
                        />
                        <span v-else class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#F1F5F9] text-[11px] font-semibold text-[#334155]">{{ initiales(noeud.prenom, noeud.nom) }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-[#0F172A]" :title="noeud.fonction || undefined">{{ noeud.fonction || 'Fonction non renseignée' }}</p>
                            <Link :href="`/profils/${noeud.id}`" class="block truncate text-[13px] text-[#334155] hover:text-[#1D4ED8]">{{ noeud.prenom }} {{ noeud.nom }}</Link>
                            <p v-if="noeud.equipe" class="text-[11px] text-[#64748B]">{{ noeud.equipe }} pers.</p>
                        </div>
                    </li>
                </ul>
                <button v-if="directs.length > 6" type="button" class="mt-2 text-sm font-medium text-[#1D4ED8]" @click="emit('voir')">
                    Voir les {{ directs.length - 6 }} autres
                </button>
            </template>
        </div>

        <div v-else class="overflow-x-auto pb-2">
            <div class="flex w-max min-w-full justify-center">
                <NoeudOrganigramme
                    v-if="hierarchie.racine"
                    :noeud="hierarchie.racine"
                    racine
                    :ouvert-jusqua="2"
                    :peut-definir="hierarchie.peut_definir"
                    @definir="definir"
                />
                <article v-else class="w-56 rounded-xl border border-dashed border-[#CBD5E1] bg-white px-4 py-3 text-center">
                    <p class="text-sm font-semibold text-[#0F172A]">{{ structureNom }}</p>
                    <p class="mt-0.5 text-xs text-[#64748B]">Responsable non renseigné</p>
                </article>
            </div>
        </div>

        <template v-if="complet">
            <section v-if="hierarchie.orphelins.length" class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] p-4">
                <h3 class="text-sm font-semibold text-[#92400E]">À rattacher ({{ nombreOrphelins }})</h3>
                <p class="mt-1 text-sm text-[#92400E]">
                    Ces personnes n’ont pas de N+1 dans {{ structureNom }} (non renseigné ou hors structure). Leur équipe est affichée avec elles : relier la personne suffit à rattacher toute son équipe.
                </p>
                <div class="mt-4 flex flex-wrap items-start gap-4 overflow-x-auto pb-2">
                    <div v-for="orphelin in hierarchie.orphelins" :key="orphelin.id" class="flex flex-col items-center gap-1">
                        <NoeudOrganigramme :noeud="orphelin" :ouvert-jusqua="0" :peut-definir="hierarchie.peut_definir" @definir="definir" />
                        <p class="max-w-52 text-center text-xs text-[#92400E]">
                            {{ orphelin.n_plus_1_externe ? `N+1 actuel : ${orphelin.n_plus_1_externe} (hors structure)` : 'N+1 non renseigné' }}
                        </p>
                        <button
                            v-if="hierarchie.peut_definir"
                            type="button"
                            class="inline-flex items-center gap-1 text-xs font-medium text-[#1D4ED8]"
                            @click="definir(orphelin)"
                        >
                            <Link2 class="h-3.5 w-3.5" />
                            Définir le N+1
                        </button>
                    </div>
                </div>
            </section>

            <section v-if="hierarchie.peut_definir" ref="editeur" class="rounded-xl border border-[#E2E8F0] bg-white p-4">
                <h3 class="text-sm font-semibold text-[#0F172A]">Définir une relation hiérarchique</h3>
                <p class="mt-1 text-xs text-[#64748B]">
                    Choisissez le collaborateur puis son N+1 parmi les membres de {{ structureNom }}.
                </p>
                <form class="mt-3 grid gap-3 md:grid-cols-[1fr_1fr_auto] md:items-end" @submit.prevent="enregistrer">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-[#334155]">Collaborateur</label>
                        <ProfilSearchSelect v-model="collaborateurId" :profils="hierarchie.choix" :clear-option-label="false" input-class="h-[52px]" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-[#334155]">N+1</label>
                        <ProfilSearchSelect v-model="form.n_plus_1_id" :profils="choixN1" :exclude-id="collaborateurId" :clear-option-label="false" input-class="h-[52px]" />
                    </div>
                    <button
                        type="submit"
                        class="h-[52px] rounded-lg bg-[#2563EB] px-5 text-sm font-medium text-white disabled:opacity-50"
                        :disabled="collaborateurId === null || form.n_plus_1_id === null || form.processing"
                    >
                        Enregistrer
                    </button>
                </form>
                <p v-if="form.errors.n_plus_1_id" class="mt-2 text-sm text-[#B91C1C]">{{ form.errors.n_plus_1_id }}</p>
                <p v-else-if="confirmation" class="mt-2 text-sm text-[#15803D]">{{ confirmation }}</p>
            </section>
        </template>
    </div>
</template>
