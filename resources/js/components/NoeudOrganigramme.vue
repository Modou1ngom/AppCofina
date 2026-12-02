<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp, Link2 } from 'lucide-vue-next';
import { ref } from 'vue';
import type { NoeudHierarchie } from '@/types/structure';

defineOptions({ name: 'NoeudOrganigramme' });

const props = withDefaults(
    defineProps<{
        noeud: NoeudHierarchie;
        niveau?: number;
        ouvertJusqua?: number;
        racine?: boolean;
        peutDefinir?: boolean;
    }>(),
    { niveau: 0, ouvertJusqua: 1, racine: false, peutDefinir: false },
);

const emit = defineEmits<{ definir: [noeud: NoeudHierarchie] }>();

const ouvert = ref(props.niveau < props.ouvertJusqua);
const photoRatee = ref(false);

const initiales = (prenom?: string | null, nom?: string | null) =>
    `${prenom ?? ''} ${nom ?? ''}`
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((mot) => mot.charAt(0))
        .join('')
        .toUpperCase() || '—';
</script>

<template>
    <div class="flex flex-col items-center">
        <article
            class="relative w-52 rounded-xl border bg-white px-3 py-3 text-center shadow-sm"
            :class="racine ? 'border-[#93C5FD] bg-[#EFF6FF]' : 'border-[#E2E8F0]'"
        >
            <img
                v-if="noeud.photo && !photoRatee"
                :src="`/profils/${noeud.id}/documents/photo`"
                alt=""
                class="mx-auto h-12 w-12 rounded-full object-cover"
                @error="photoRatee = true"
            />
            <span v-else class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-[#F1F5F9] text-xs font-semibold text-[#334155]">
                {{ initiales(noeud.prenom, noeud.nom) }}
            </span>
            <p class="mt-2 line-clamp-2 text-xs font-semibold text-[#0F172A]">{{ noeud.fonction || 'Fonction non renseignée' }}</p>
            <Link :href="`/profils/${noeud.id}`" class="mt-0.5 block text-[13px] text-[#334155] hover:text-[#1D4ED8]">
                {{ noeud.prenom }} {{ noeud.nom }}
            </Link>
            <button
                v-if="noeud.enfants.length"
                type="button"
                class="mt-1 inline-flex items-center gap-1 text-xs text-[#475569] hover:text-[#1D4ED8]"
                :aria-expanded="ouvert"
                @click="ouvert = !ouvert"
            >
                ({{ noeud.equipe }} pers.)
                <ChevronUp v-if="ouvert" class="h-3 w-3" />
                <ChevronDown v-else class="h-3 w-3" />
            </button>
            <button
                v-if="peutDefinir && !racine"
                type="button"
                class="absolute right-1.5 top-1.5 grid h-6 w-6 place-items-center rounded-md text-[#94A3B8] hover:bg-[#F1F5F9] hover:text-[#1D4ED8]"
                :aria-label="`Définir le N+1 de ${noeud.prenom} ${noeud.nom}`"
                :title="`Définir le N+1 de ${noeud.prenom} ${noeud.nom}`"
                @click="emit('definir', noeud)"
            >
                <Link2 class="h-3.5 w-3.5" />
            </button>
        </article>

        <template v-if="ouvert && noeud.enfants.length">
            <div class="h-5 w-px bg-[#CBD5E1]"></div>
            <div class="flex">
                <div
                    v-for="(enfant, index) in noeud.enfants"
                    :key="enfant.id"
                    class="relative flex flex-col items-center px-2"
                >
                    <span
                        v-if="noeud.enfants.length > 1"
                        class="absolute top-0 h-px bg-[#CBD5E1]"
                        :class="index === 0 ? 'left-1/2 right-0' : index === noeud.enfants.length - 1 ? 'left-0 right-1/2' : 'left-0 right-0'"
                    ></span>
                    <div class="h-5 w-px bg-[#CBD5E1]"></div>
                    <NoeudOrganigramme
                        :noeud="enfant"
                        :niveau="niveau + 1"
                        :ouvert-jusqua="ouvertJusqua"
                        :peut-definir="peutDefinir"
                        @definir="emit('definir', $event)"
                    />
                </div>
            </div>
        </template>
    </div>
</template>
