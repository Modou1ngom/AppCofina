<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Check, Eye, FileText, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface DocumentLigne {
    id: number;
    profil_id: number;
    matricule: string | null;
    collaborateur: string;
    type: string | null;
    type_label: string;
    libelle: string;
    nom: string;
    source?: string | null;
    source_label?: string | null;
    soumis_par: string | null;
    depose_le: string | null;
    url: string;
    peut_valider?: boolean;
}

interface Props {
    documents: DocumentLigne[];
    estDrh?: boolean;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Fiche staff 360°', href: '/profils' },
    { title: 'Documents à valider', href: '/profils/documents-a-valider' },
];

const refusOuvert = ref<number | null>(null);
const formulaireRefus = useForm({ motif_refus: '' });

const valider = (ligne: DocumentLigne) => {
    router.post(`/profils/${ligne.profil_id}/documents/annexes/${ligne.id}/valider`, {}, { preserveScroll: true });
};

const ouvrirRefus = (id: number) => {
    refusOuvert.value = id;
    formulaireRefus.motif_refus = '';
    formulaireRefus.clearErrors();
};

const confirmerRefus = (ligne: DocumentLigne) => {
    formulaireRefus.post(`/profils/${ligne.profil_id}/documents/annexes/${ligne.id}/refuser`, {
        preserveScroll: true,
        onSuccess: () => {
            refusOuvert.value = null;
            formulaireRefus.reset();
        },
    });
};

const formatDate = (valeur: string | null) => {
    if (!valeur) {
        return '—';
    }
    const [annee, mois, jour] = valeur.slice(0, 10).split('-');
    return jour && mois && annee ? `${jour}/${mois}/${annee}` : valeur;
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Documents administratifs à valider" />

        <div class="flex flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Documents administratifs à valider</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ estDrh
                        ? 'Déclarations staff et dépôts RH en attente de validation.'
                        : 'Déclarations staff en attente de validation RH. Les dépôts RH sont validés par le DRH.' }}
                </p>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50">
                        <tr>
                            <th class="p-3 text-left font-medium text-slate-700">Date</th>
                            <th class="p-3 text-left font-medium text-slate-700">Collaborateur</th>
                            <th class="p-3 text-left font-medium text-slate-700">Origine</th>
                            <th class="p-3 text-left font-medium text-slate-700">Type</th>
                            <th class="p-3 text-left font-medium text-slate-700">Fichier</th>
                            <th class="p-3 text-left font-medium text-slate-700">Déposé par</th>
                            <th class="p-3 text-right font-medium text-slate-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="documents.length === 0">
                            <td colspan="7" class="p-8 text-center text-slate-500">
                                Aucun document en attente de validation.
                            </td>
                        </tr>
                        <tr v-for="ligne in documents" :key="ligne.id" class="border-b border-slate-100 last:border-0">
                            <td class="p-3 text-slate-600">{{ formatDate(ligne.depose_le) }}</td>
                            <td class="p-3">
                                <Link :href="`/profils/${ligne.profil_id}`" class="font-medium text-slate-900 hover:underline">
                                    {{ ligne.collaborateur }}
                                </Link>
                                <p v-if="ligne.matricule" class="font-mono text-xs text-slate-500">{{ ligne.matricule }}</p>
                            </td>
                            <td class="p-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="ligne.source === 'rh' ? 'bg-violet-50 text-violet-800' : 'bg-slate-100 text-slate-700'"
                                >
                                    {{ ligne.source_label || '—' }}
                                </span>
                            </td>
                            <td class="p-3 text-slate-800">{{ ligne.type_label }}</td>
                            <td class="p-3">
                                <a :href="ligne.url" target="_blank" class="inline-flex items-center gap-1.5 text-[#1D4ED8] hover:underline">
                                    <FileText class="h-3.5 w-3.5" />
                                    <span class="max-w-[180px] truncate">{{ ligne.nom }}</span>
                                    <Eye class="h-3.5 w-3.5" />
                                </a>
                            </td>
                            <td class="p-3 text-slate-600">{{ ligne.soumis_par || '—' }}</td>
                            <td class="p-3">
                                <div v-if="ligne.peut_valider !== false" class="flex flex-col items-end gap-2">
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                            @click="valider(ligne)"
                                        >
                                            <Check class="h-3.5 w-3.5" />
                                            Valider
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50"
                                            @click="ouvrirRefus(ligne.id)"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                            Refuser
                                        </button>
                                    </div>
                                    <div v-if="refusOuvert === ligne.id" class="w-64 rounded-lg border border-slate-200 bg-slate-50 p-2">
                                        <textarea
                                            v-model="formulaireRefus.motif_refus"
                                            rows="2"
                                            class="w-full rounded-md border border-slate-200 px-2 py-1.5 text-xs"
                                            placeholder="Motif du refus (optionnel)"
                                        />
                                        <div class="mt-1.5 flex justify-end gap-2">
                                            <button type="button" class="text-xs text-slate-600 hover:underline" @click="refusOuvert = null">
                                                Annuler
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-md bg-red-600 px-2 py-1 text-xs font-semibold text-white hover:bg-red-700"
                                                :disabled="formulaireRefus.processing"
                                                @click="confirmerRefus(ligne)"
                                            >
                                                Confirmer
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <span v-else class="text-xs text-slate-500">Réservé au DRH</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
