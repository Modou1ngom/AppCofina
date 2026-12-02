<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { computed } from 'vue';
import { ArrowLeft, Banknote, ChartColumn } from 'lucide-vue-next';

interface Candidat {
    id: number;
    name: string;
    email: string;
    delegue_remuneration: boolean;
    delegue_performance: boolean;
    est_responsable_rh: boolean;
    roles: string[];
}

interface RoleInfo {
    id: number;
    nom: string;
    slug: string;
    description: string | null;
}

const props = defineProps<{
    candidats: Candidat[];
    role_remuneration: RoleInfo | null;
    role_performance: RoleInfo | null;
}>();

const page = usePage<{ flash?: { success?: string | null } }>();
const flashSuccess = computed(() => page.props.flash?.success ?? null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collaborateurs', href: '/profils' },
    { title: 'Délégations RH', href: '#' },
];

const teinte = (nom: string) => {
    const teintes = [
        'bg-[#DBEAFE] text-[#1D4ED8]',
        'bg-[#DCFCE7] text-[#15803D]',
        'bg-[#FFEDD5] text-[#C2410C]',
        'bg-[#FCE7F3] text-[#BE185D]',
        'bg-[#E0E7FF] text-[#4338CA]',
    ];
    const somme = [...nom].reduce((total, lettre) => total + lettre.charCodeAt(0), 0);
    return teintes[somme % teintes.length];
};

const initiales = (nom: string) =>
    nom
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((partie) => partie[0]?.toUpperCase() ?? '')
        .join('');

const basculer = (candidat: Candidat, perimetre: 'remuneration' | 'performance', delegue: boolean) => {
    if (candidat.est_responsable_rh) {
        return;
    }
    router.put(
        `/profils/delegation-remuneration/${candidat.id}`,
        { perimetre, delegue },
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Délégations RH" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-[calc(100vh-4.5rem)] flex-col gap-5 bg-[#F4F6FB] px-4 py-6 sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <Link
                        href="/profils"
                        class="mb-2 inline-flex items-center gap-1 text-[13px] font-medium text-[#64748B] transition hover:text-[#0F172A]"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" />
                        Collaborateurs
                    </Link>
                    <h1 class="text-[1.75rem] font-bold tracking-tight text-[#0F172A]">Délégations RH</h1>
                    <p class="mt-1 max-w-2xl text-sm text-[#64748B]">
                        Accordez séparément l’accès rémunération ou performance à un membre de l’équipe.
                    </p>
                </div>
                <p class="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2]">
                    {{ candidats.length }} membre{{ candidats.length > 1 ? 's' : '' }}
                </p>
            </div>

            <p
                v-if="flashSuccess"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
            >
                {{ flashSuccess }}
            </p>

            <section class="overflow-hidden rounded-2xl border border-[#E6EAF2] bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                <div class="grid gap-3 border-b border-[#E8EEF5] bg-[#F8FAFC] px-4 py-3 sm:grid-cols-2 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-[#0F2744] text-white">
                            <Banknote class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-[#0F172A]">{{ role_remuneration?.nom || 'Rémunération' }}</p>
                            <p class="truncate text-[12px] text-[#64748B]">Salaires et historique de paie</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-[#DC2626] text-white">
                            <ChartColumn class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-[#0F172A]">{{ role_performance?.nom || 'Performance' }}</p>
                            <p class="truncate text-[12px] text-[#64748B]">Évaluations et import</p>
                        </div>
                    </div>
                </div>

                <div v-if="candidats.length === 0" class="px-4 py-12 text-center text-sm text-[#64748B]">
                    Aucun membre de l’équipe RH à qui déléguer pour le moment.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#E8EEF5] text-[11px] font-semibold uppercase tracking-wide text-[#94A3B8]">
                                <th class="px-4 py-3 text-left sm:px-5">Collaborateur</th>
                                <th class="w-40 px-3 py-3 text-center">Rémunération</th>
                                <th class="w-40 px-3 py-3 text-center sm:pr-5">Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="candidat in candidats"
                                :key="candidat.id"
                                class="border-b border-[#F1F5F9] last:border-b-0 hover:bg-[#F8FAFC]/80"
                            >
                                <td class="px-4 py-3 sm:px-5">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-[12px] font-bold"
                                            :class="teinte(candidat.name)"
                                        >
                                            {{ initiales(candidat.name) }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="truncate font-semibold text-[#0F172A]">{{ candidat.name }}</p>
                                                <span
                                                    v-if="candidat.est_responsable_rh"
                                                    class="rounded-md bg-[#0F2744] px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white"
                                                >
                                                    Responsable
                                                </span>
                                            </div>
                                            <p class="truncate text-[12px] text-[#64748B]">{{ candidat.email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <button
                                        type="button"
                                        class="relative inline-flex h-7 w-12 items-center rounded-full transition"
                                        :class="[
                                            candidat.est_responsable_rh || candidat.delegue_remuneration
                                                ? 'bg-[#0F2744]'
                                                : 'bg-[#E2E8F0]',
                                            candidat.est_responsable_rh ? 'cursor-not-allowed opacity-70' : 'cursor-pointer hover:brightness-110',
                                        ]"
                                        :disabled="candidat.est_responsable_rh"
                                        :aria-pressed="candidat.est_responsable_rh || candidat.delegue_remuneration"
                                        :aria-label="`Rémunération — ${candidat.name}`"
                                        @click="basculer(candidat, 'remuneration', !(candidat.delegue_remuneration || candidat.est_responsable_rh))"
                                    >
                                        <span
                                            class="absolute left-0.5 h-6 w-6 rounded-full bg-white shadow transition"
                                            :class="(candidat.est_responsable_rh || candidat.delegue_remuneration) ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>
                                </td>
                                <td class="px-3 py-3 text-center sm:pr-5">
                                    <button
                                        type="button"
                                        class="relative inline-flex h-7 w-12 items-center rounded-full transition"
                                        :class="[
                                            candidat.est_responsable_rh || candidat.delegue_performance
                                                ? 'bg-[#DC2626]'
                                                : 'bg-[#E2E8F0]',
                                            candidat.est_responsable_rh ? 'cursor-not-allowed opacity-70' : 'cursor-pointer hover:brightness-110',
                                        ]"
                                        :disabled="candidat.est_responsable_rh"
                                        :aria-pressed="candidat.est_responsable_rh || candidat.delegue_performance"
                                        :aria-label="`Performance — ${candidat.name}`"
                                        @click="basculer(candidat, 'performance', !(candidat.delegue_performance || candidat.est_responsable_rh))"
                                    >
                                        <span
                                            class="absolute left-0.5 h-6 w-6 rounded-full bg-white shadow transition"
                                            :class="(candidat.est_responsable_rh || candidat.delegue_performance) ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
