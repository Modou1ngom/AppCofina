<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

export interface CarteConsultation {
    id: number;
    href: string;
    nom: string;
    surtitre?: string | null;
    responsable: string;
    mesure?: { valeur: number; libelle: string } | null;
}

const props = defineProps<{
    titre: string;
    introduction: string;
    libelleTotal: string;
    cartes: CarteConsultation[];
    page: number;
    parPage: number;
    total: number;
}>();

const emit = defineEmits<{
    page: [page: number];
    parPage: [parPage: number];
}>();

const pages = () => Math.max(1, Math.ceil(props.total / Math.max(props.parPage, 1)));

const initiales = (nom: string) => {
    if (!nom || nom.startsWith('Non renseign')) {
        return '—';
    }
    const mots = nom.split(' ').filter(Boolean);
    return mots.slice(0, 2).map((mot) => mot[0]?.toUpperCase() ?? '').join('');
};

const teinte = (nom: string) => {
    const teintes = [
        'bg-[#EFF6FF] text-[#1D4ED8]',
        'bg-[#F5F3FF] text-[#6D28D9]',
        'bg-[#ECFDF5] text-[#047857]',
        'bg-[#FFF7ED] text-[#C2410C]',
        'bg-[#FDF2F8] text-[#BE185D]',
    ];
    const somme = [...nom].reduce((total, lettre) => total + lettre.charCodeAt(0), 0);
    return teintes[somme % teintes.length];
};
</script>

<template>
    <div class="min-h-[calc(100vh-4.5rem)] bg-[#F4F6FB] px-6 py-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-[1.75rem] font-bold tracking-tight text-[#0F172A]">{{ titre }}</h1>
                <p class="mt-1 text-sm text-[#64748B]">{{ introduction }}</p>
            </div>
            <p class="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2]">
                {{ total }} {{ libelleTotal }}
            </p>
        </div>

        <div v-if="cartes.length === 0" class="mt-6 rounded-2xl border border-dashed border-[#D6DCE8] bg-white px-6 py-16 text-center text-sm text-[#64748B]">
            Aucun élément à afficher.
        </div>

        <div v-else class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Link
                v-for="carte in cartes"
                :key="carte.id"
                :href="carte.href"
                class="group flex flex-col rounded-2xl border border-[#E6EAF2] bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:-translate-y-0.5 hover:border-[#BFDBFE] hover:shadow-[0_10px_28px_rgba(15,23,42,0.07)]"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p v-if="carte.surtitre && !carte.surtitre.startsWith('Non renseign')" class="truncate text-[11px] font-semibold uppercase tracking-[0.14em] text-[#94A3B8]">{{ carte.surtitre }}</p>
                        <h2 class="text-lg font-bold tracking-tight text-[#0F172A] group-hover:text-[#1D4ED8]" :class="carte.surtitre && !carte.surtitre.startsWith('Non renseign') ? 'mt-1' : ''">{{ carte.nom }}</h2>
                    </div>
                    <div v-if="carte.mesure" class="shrink-0 rounded-xl bg-[#F8FAFC] px-3 py-2 text-right ring-1 ring-[#EEF2F7]">
                        <p class="text-xl font-bold leading-none text-[#0F172A]">{{ carte.mesure.valeur }}</p>
                        <p class="mt-1 text-[11px] font-medium text-[#64748B]">{{ carte.mesure.libelle }}</p>
                    </div>
                </div>
                <div class="mt-5 flex items-center gap-3 border-t border-[#F1F5F9] pt-4">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-sm font-semibold" :class="teinte(carte.responsable)">
                        {{ initiales(carte.responsable) }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-[#94A3B8]">Responsable</p>
                        <p class="truncate text-sm font-semibold text-[#0F172A]">{{ carte.responsable }}</p>
                    </div>
                </div>
            </Link>
        </div>

        <div v-if="pages() > 1" class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-sm text-[#64748B]">
                Éléments par page
                <select
                    class="h-9 rounded-lg border border-[#E6EAF2] bg-white px-2 text-sm font-medium text-[#0F172A]"
                    :value="parPage"
                    @change="emit('parPage', Number(($event.target as HTMLSelectElement).value))"
                >
                    <option :value="5">5</option>
                    <option :value="10">10</option>
                    <option :value="20">20</option>
                </select>
            </label>
            <div class="flex items-center gap-1">
                <button type="button" class="h-9 rounded-lg px-3 text-sm font-medium text-[#475569] hover:bg-white disabled:opacity-40" :disabled="page <= 1" @click="emit('page', page - 1)">Précédent</button>
                <button
                    v-for="numero in pages()"
                    :key="numero"
                    type="button"
                    class="grid h-9 min-w-9 place-items-center rounded-lg px-2 text-sm font-semibold"
                    :class="numero === page ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:bg-white'"
                    @click="emit('page', numero)"
                >
                    {{ numero }}
                </button>
                <button type="button" class="h-9 rounded-lg px-3 text-sm font-medium text-[#475569] hover:bg-white disabled:opacity-40" :disabled="page >= pages()" @click="emit('page', page + 1)">Suivant</button>
            </div>
        </div>
    </div>
</template>
