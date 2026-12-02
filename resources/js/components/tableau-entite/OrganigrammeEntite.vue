<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { EnfantEntite, PersonneEntite } from './types';

defineProps<{
    nom: string;
    responsable?: PersonneEntite | null;
    enfants: EnfantEntite[];
    videTexte: string;
    peutOuvrirProfils: boolean;
}>();

const photosRatees = ref<Record<number, boolean>>({});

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
</script>

<template>
    <div class="overflow-x-auto">
        <div class="mx-auto flex min-w-max flex-col items-center">
            <article class="w-60 rounded-2xl border border-[#E2E8F0] bg-white px-4 py-3 text-center shadow-sm">
                <template v-if="responsable">
                    <img
                        v-if="responsable.photo && !photosRatees[responsable.id]"
                        :src="`/profils/${responsable.id}/documents/photo`"
                        alt=""
                        class="mx-auto h-14 w-14 rounded-full object-cover"
                        @error="marquerPhoto(responsable.id)"
                    />
                    <span v-else class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-[#DBEAFE] text-sm font-semibold text-[#1D4ED8]">
                        {{ initiales(responsable.prenom, responsable.nom) }}
                    </span>
                    <p class="mt-2 text-xs text-[#64748B]">{{ responsable.fonction || 'Responsable' }}</p>
                    <Link v-if="peutOuvrirProfils" :href="`/profils/${responsable.id}`" class="mt-0.5 block text-sm font-semibold text-[#0F172A] hover:text-[#1D4ED8]">
                        {{ responsable.prenom }} {{ responsable.nom }}
                    </Link>
                    <p v-else class="mt-0.5 text-sm font-semibold text-[#0F172A]">{{ responsable.prenom }} {{ responsable.nom }}</p>
                    <p class="mt-1 text-xs font-medium text-[#1D4ED8]">{{ nom }}</p>
                </template>
                <template v-else>
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-[#E2E8F0] text-sm font-semibold text-[#334155]">
                        {{ initiales(nom) }}
                    </span>
                    <p class="mt-2 text-sm font-semibold text-[#0F172A]">{{ nom }}</p>
                    <p class="mt-0.5 text-xs text-[#64748B]">Responsable non renseigné</p>
                </template>
            </article>

            <template v-if="enfants.length">
                <div class="h-6 w-px bg-[#CBD5E1]"></div>
                <div class="flex justify-center gap-4 border-t border-[#CBD5E1]">
                    <div v-for="enfant in enfants" :key="enfant.id" class="flex w-52 flex-col items-center">
                        <div class="h-6 w-px bg-[#CBD5E1]"></div>
                        <article class="w-full rounded-2xl border border-[#E2E8F0] bg-white px-3 py-3 text-center shadow-sm">
                            <template v-if="enfant.responsable">
                                <img
                                    v-if="enfant.responsable.photo && !photosRatees[enfant.responsable.id]"
                                    :src="`/profils/${enfant.responsable.id}/documents/photo`"
                                    alt=""
                                    class="mx-auto h-12 w-12 rounded-full object-cover"
                                    @error="marquerPhoto(enfant.responsable.id)"
                                />
                                <span v-else class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-[#F1F5F9] text-xs font-semibold text-[#334155]">
                                    {{ initiales(enfant.responsable.prenom, enfant.responsable.nom) }}
                                </span>
                                <p class="mt-2 text-sm font-semibold text-[#0F172A]">{{ enfant.responsable.prenom }} {{ enfant.responsable.nom }}</p>
                            </template>
                            <p v-else class="text-xs text-[#64748B]">Responsable non renseigné</p>
                            <p class="mt-1 text-[11px] uppercase tracking-wide text-[#64748B]">{{ enfant.type }}</p>
                            <Link v-if="enfant.href" :href="enfant.href" class="block text-sm font-medium text-[#1D4ED8]">{{ enfant.nom }}</Link>
                            <p v-else class="text-sm font-medium text-[#0F172A]">{{ enfant.nom }}</p>
                            <p v-if="enfant.effectif !== null" class="mt-1 text-xs text-[#64748B]">{{ enfant.effectif }} pers.</p>
                        </article>
                    </div>
                </div>
            </template>
            <p v-else class="mt-4 text-sm text-[#64748B]">{{ videTexte }}</p>
        </div>
    </div>
</template>
