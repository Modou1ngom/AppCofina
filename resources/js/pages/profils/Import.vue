<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import { Upload, FileSpreadsheet, AlertCircle, CheckCircle2 } from 'lucide-vue-next';
import { ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Profils', href: '/profils' },
    { title: 'Importer des profils', href: '/profils/import' },
];

const form = useForm({
    file: null as File | null,
});

const fileInput = ref<HTMLInputElement | null>(null);
const isDragging = ref(false);

const handleFileSelect = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        form.file = target.files[0];
    }
};

const handleDrop = (event: DragEvent) => {
    event.preventDefault();
    isDragging.value = false;
    if (event.dataTransfer?.files && event.dataTransfer.files[0]) {
        form.file = event.dataTransfer.files[0];
    }
};

const handleDragOver = (event: DragEvent) => {
    event.preventDefault();
    isDragging.value = true;
};

const handleDragLeave = () => {
    isDragging.value = false;
};

const submit = () => {
    if (!form.file) {
        form.setError('file', 'Veuillez sélectionner un fichier Excel.');
        return;
    }

    form.post('/profils/import', {
        forceFormData: true,
        onSuccess: () => {
            router.visit('/profils');
        },
    });
};
</script>

<template>
    <Head title="Importer des profils" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-5xl space-y-6 p-4 sm:p-6">
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold text-gray-900">Importer des profils</h1>
                <FileSpreadsheet class="h-5 w-5 text-gray-500" />
            </div>

            <div class="rounded-lg border border-blue-200 bg-blue-50 p-6">
                <div class="mb-4 flex items-start gap-3">
                    <AlertCircle class="mt-0.5 h-5 w-5 text-blue-600" />
                    <div>
                        <h3 class="mb-2 text-lg font-semibold text-blue-900">Instructions d'import</h3>
                        <ul class="list-disc space-y-1 pl-5 text-sm text-blue-800">
                            <li>Le fichier doit être au format Excel (.xlsx ou .xls)</li>
                            <li>La première ligne doit contenir les en-têtes de colonnes</li>
                            <li>Colonnes obligatoires : <strong>Nom</strong> et <strong>Prénom</strong></li>
                            <li>
                                L’import prend en charge les mêmes colonnes que l’export (identité, contrat, organisation,
                                hiérarchie, affectation, assurance, etc.)
                            </li>
                            <li>Les e-mails permettent la création automatique des comptes utilisateurs</li>
                            <li>
                                Une fiche déjà présente (même matricule, SIRH, e-mail, ou nom/prénom uniques) est mise à jour
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6">
                <form class="space-y-6" @submit.prevent="submit">
                    <div>
                        <Label for="file" class="mb-2 text-base font-medium text-gray-700">Fichier Excel *</Label>
                        <div
                            :class="[
                                'mt-2 flex flex-col items-center justify-center rounded-lg border-2 border-dashed p-8 transition-colors',
                                isDragging ? 'border-blue-500 bg-blue-50' : 'border-gray-300 bg-gray-50 hover:border-gray-400',
                                form.errors.file ? 'border-red-500 bg-red-50' : '',
                            ]"
                            @drop="handleDrop"
                            @dragover="handleDragOver"
                            @dragleave="handleDragLeave"
                        >
                            <Upload class="mb-4 h-12 w-12 text-gray-400" />
                            <p class="mb-2 text-sm text-gray-600">Glissez-déposez votre fichier Excel ici, ou</p>
                            <Button type="button" variant="outline" class="mb-2" @click="fileInput?.click()">
                                Parcourir les fichiers
                            </Button>
                            <input ref="fileInput" type="file" accept=".xlsx,.xls" class="hidden" @change="handleFileSelect" />
                            <p class="mt-2 text-xs text-gray-500">Formats acceptés : .xlsx, .xls (max 10MB)</p>
                            <InputError :message="form.errors.file" />
                        </div>

                        <div v-if="form.file" class="mt-4 flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3">
                            <CheckCircle2 class="h-5 w-5 text-green-600" />
                            <span class="text-sm font-medium text-green-800">{{ form.file.name }}</span>
                            <span class="text-xs text-green-600">({{ (form.file.size / 1024).toFixed(2) }} KB)</span>
                            <Button type="button" variant="ghost" size="sm" class="ml-auto" @click="form.file = null">
                                Supprimer
                            </Button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-gray-200 pt-6">
                        <a
                            href="/profils/import/modele"
                            class="inline-flex h-10 items-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Télécharger un modèle
                        </a>
                        <div class="flex gap-3">
                            <Button type="button" variant="outline" class="border-gray-300" @click="router.visit('/profils')">
                                Annuler
                            </Button>
                            <Button type="submit" :disabled="form.processing || !form.file" class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50">
                                <span v-if="form.processing">Import en cours...</span>
                                <span v-else>Importer</span>
                            </Button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </AppLayout>
</template>
