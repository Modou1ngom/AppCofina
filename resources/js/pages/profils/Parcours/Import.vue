<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Download, FileSpreadsheet, Upload, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const page = usePage<{ flash?: { success?: string | null; import_erreurs?: string[] } }>();
const succes = computed(() => page.props.flash?.success ?? null);
const erreurs = computed(() => page.props.flash?.import_erreurs ?? []);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Parcours', href: '/profils/parcours' },
    { title: 'Importer', href: '/profils/parcours/import' },
];

const form = useForm({
    file: null as File | null,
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

const retirerFichier = () => {
    form.file = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const envoyer = () => {
    if (!form.file) {
        form.setError('file', 'Sélectionnez le fichier des parcours.');
        return;
    }

    form.post('/profils/parcours/import', { forceFormData: true });
};
</script>

<template>
    <Head title="Importer les parcours" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-[calc(100vh-4.5rem)] bg-[#F4F6FB] px-4 py-6 sm:px-6">
            <div class="mx-auto flex w-full max-w-3xl flex-col gap-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h1 class="text-[1.75rem] font-bold tracking-tight text-[#0F172A]">Importer les parcours</h1>
                    <a
                        href="/profils/parcours/modele"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white px-3.5 text-sm font-semibold text-[#0F172A] ring-1 ring-[#E6EAF2] hover:bg-[#F8FAFC]"
                    >
                        <Download class="h-4 w-4 text-[#2563EB]" />
                        Télécharger l’exemplaire
                    </a>
                </div>

                <p v-if="succes" class="flex items-start gap-2 rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm text-[#166534]">
                    <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0" />
                    {{ succes }}
                </p>
                <ul v-if="erreurs.length" class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-sm text-[#92400E]">
                    <li v-for="erreur in erreurs.slice(0, 12)" :key="erreur">{{ erreur }}</li>
                    <li v-if="erreurs.length > 12">… et {{ erreurs.length - 12 }} autre(s)</li>
                </ul>

                <form class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#E6EAF2] sm:p-6" @submit.prevent="envoyer">
                    <div
                        class="flex flex-col items-center rounded-2xl border-2 border-dashed px-6 py-12 text-center transition-colors"
                        :class="survol ? 'border-[#2563EB] bg-[#EFF6FF]' : 'border-[#E2E8F0] bg-[#F8FAFC]'"
                        @dragover.prevent="survol = true"
                        @dragleave="survol = false"
                        @drop="deposer"
                    >
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-[#2563EB] ring-1 ring-[#E6EAF2]">
                            <Upload class="h-5 w-5" />
                        </span>
                        <p class="mt-4 text-sm font-medium text-[#0F172A]">Déposez le fichier Excel ici</p>
                        <p class="mt-1 text-sm text-[#64748B]">ou choisissez-le sur votre ordinateur</p>
                        <button type="button" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#2563EB] px-4 text-sm font-semibold text-white hover:bg-[#1D4ED8]" @click="fileInput?.click()">
                            Parcourir
                        </button>
                        <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="choisirFichier(($event.target as HTMLInputElement).files?.[0])" />
                        <InputError class="mt-3" :message="form.errors.file" />
                    </div>

                    <div v-if="form.file" class="mt-4 flex items-center gap-3 rounded-xl bg-[#F8FAFC] px-4 py-3 ring-1 ring-[#E6EAF2]">
                        <FileSpreadsheet class="h-5 w-5 shrink-0 text-[#2563EB]" />
                        <p class="min-w-0 flex-1 truncate text-sm font-medium text-[#0F172A]">{{ form.file.name }}</p>
                        <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] hover:bg-white hover:text-[#0F172A]" aria-label="Retirer le fichier" @click="retirerFichier">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-3 border-t border-[#E6EAF2] pt-5">
                        <Link href="/profils/parcours" class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-semibold text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A]">Annuler</Link>
                        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-[#0F172A] px-4 text-sm font-semibold text-white hover:bg-[#1E293B] disabled:opacity-60" :disabled="form.processing || !form.file">
                            {{ form.processing ? 'Import…' : 'Importer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
