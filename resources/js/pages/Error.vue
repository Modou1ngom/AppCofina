<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    status: number;
}>();

const titres: Record<number, string> = {
    403: 'Accès refusé',
    404: 'Page introuvable',
    419: 'Session expirée',
    429: 'Trop de tentatives',
    500: 'Erreur serveur',
    503: 'Service indisponible',
};

const descriptions: Record<number, string> = {
    403: 'Vous n’avez pas les droits nécessaires pour ouvrir cette page.',
    404: 'La page demandée n’existe pas ou a été déplacée.',
    419: 'Votre session a expiré. Rechargez la page puis réessayez.',
    429: 'Trop de requêtes ont été envoyées. Patientez un instant avant de réessayer.',
    500: 'Une erreur interne s’est produite. Réessayez dans quelques instants.',
    503: 'L’application est temporairement indisponible. Revenez un peu plus tard.',
};

const titre = computed(() => titres[props.status] ?? 'Erreur');
const description = computed(() => descriptions[props.status] ?? 'Une erreur inattendue s’est produite.');
</script>

<template>
    <div class="flex min-h-svh items-center justify-center bg-[#F8FAFC] px-4">
        <Head :title="titre" />
        <div class="w-full max-w-lg rounded-2xl border border-[#E6E8EE] bg-white p-8 text-center shadow-sm">
            <p class="text-sm font-semibold tracking-[0.18em] text-[#9F1239] uppercase">CofiRH</p>
            <p class="mt-4 text-5xl font-semibold text-[#1C1917]">{{ status }}</p>
            <h1 class="mt-3 text-2xl font-semibold text-[#1C1917]">{{ titre }}</h1>
            <p class="mt-3 text-sm leading-relaxed text-[#57534E]">{{ description }}</p>
            <Link
                href="/dashboard"
                class="mt-8 inline-flex h-11 items-center justify-center rounded-xl bg-[#9F1239] px-5 text-sm font-semibold text-white hover:bg-[#881337]"
            >
                Retour à l’accueil
            </Link>
        </div>
    </div>
</template>
