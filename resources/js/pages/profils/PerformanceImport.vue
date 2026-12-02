<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, FileSpreadsheet, Upload } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{ annee: number }>();
const page = usePage<{ flash?: { success?: string | null; import_erreurs?: string[] } }>();
const succes = computed(() => page.props.flash?.success ?? null);
const erreurs = computed(() => page.props.flash?.import_erreurs ?? []);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Liste des collaborateurs', href: '/profils' },
    { title: 'Importer la performance', href: '/profils/performances/import' },
];

const form = useForm({
    file: null as File | null,
    annee: props.annee,
});

const fileInput = ref<HTMLInputElement | null>(null);
const survol = ref(false);

const choisirFichier = (fichier?: File) => {
    if (fichier) {
        form.file = fichier;
        form.clearErrors('file');
    }
};

const deposer = (event: DragEvent) => {
    event.preventDefault();
    survol.value = false;
    choisirFichier(event.dataTransfer?.files?.[0]);
};

const envoyer = () => {
    if (!form.file) {
        form.setError('file', 'Sélectionnez le fichier de performance.');
        return;
    }

    form.post('/profils/performances/import', { forceFormData: true });
};

</script>

<template>
    <Head title="Importer la performance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex max-w-3xl flex-col gap-4 bg-slate-50 p-4 sm:p-6">
            <div>
                <h1 class="text-xl font-semibold text-slate-950">Importer la performance</h1>
                <p class="mt-1 text-sm text-slate-500">Le fichier RH est rattaché aux collaborateurs par e-mail, puis par prénom et nom.</p>
            </div>

            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-[#0F172A]">
                    <FileSpreadsheet class="h-4 w-4 text-[#DC2626]" />
                    Colonnes attendues
                </h2>
                <p class="mt-2 text-sm text-[#475569]">Prénom, Nom, Email, Statut évaluation, Note finale, Positionnement.</p>
                <a href="/profils/performances/modele" class="mt-3 inline-flex text-sm font-semibold text-[#1D4ED8] hover:underline">Télécharger le modèle Excel</a>
            </section>

            <p v-if="succes" class="flex items-start gap-2 rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm text-[#166534]">
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
                {{ succes }}
            </p>
            <ul v-if="erreurs.length" class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-sm text-[#92400E]">
                <li v-for="erreur in erreurs.slice(0, 12)" :key="erreur">{{ erreur }}</li>
            </ul>

            <form class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm" @submit.prevent="envoyer">
                <label class="block text-sm font-medium text-[#334155]" for="annee-performance">Année de la campagne</label>
                <input id="annee-performance" v-model.number="form.annee" type="number" min="2000" max="2100" class="mt-1 h-10 w-32 rounded-lg border border-[#E2E8F0] px-3 text-sm" />
                <InputError class="mt-1" :message="form.errors.annee" />

                <div
                    class="mt-4 flex flex-col items-center rounded-xl border-2 border-dashed px-4 py-8 text-center"
                    :class="survol ? 'border-[#2563EB] bg-[#EFF6FF]' : 'border-[#E2E8F0] bg-[#F8FAFC]'"
                    @dragover.prevent="survol = true"
                    @dragleave="survol = false"
                    @drop="deposer"
                >
                    <Upload class="mb-3 h-8 w-8 text-[#94A3B8]" />
                    <p class="text-sm text-[#475569]">Déposez le fichier Excel ou CSV</p>
                    <button type="button" class="mt-3 h-9 rounded-lg border border-[#E2E8F0] bg-white px-3 text-sm font-medium text-[#0F172A]" @click="fileInput?.click()">Parcourir</button>
                    <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="choisirFichier(($event.target as HTMLInputElement).files?.[0])" />
                    <p v-if="form.file" class="mt-3 text-sm font-medium text-[#166534]">{{ form.file.name }}</p>
                    <InputError class="mt-2" :message="form.errors.file" />
                </div>

                <div class="mt-4 flex items-center justify-end gap-3">
                    <Link href="/profils" class="text-sm font-medium text-[#475569] hover:text-[#0F172A]">Annuler</Link>
                    <button type="submit" class="h-10 rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white disabled:opacity-60" :disabled="form.processing">
                        {{ form.processing ? 'Import…' : 'Importer' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
