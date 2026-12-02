<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import FormSection from '@/components/FormSection.vue';
import ProfilSearchSelect from '@/components/ProfilSearchSelect.vue';

interface DirectionOption {
    id: number;
    nom: string;
}

interface Profil {
    id: number;
    nom: string;
    prenom: string;
    matricule: string;
}

const props = defineProps<{
    directions?: DirectionOption[];
    profils: Profil[];
    departement: {
        id: number;
        nom: string;
        direction_id?: number | null;
        description?: string;
        actif: boolean;
        responsable_departement_id?: number | null;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Départements', href: '/departements' },
    { title: 'Modifier le département', href: '#' },
];

const form = useForm({
    nom: props.departement.nom,
    direction_id: props.departement.direction_id || null,
    description: props.departement.description || '',
    actif: (props.departement.actif ? 'actif' : 'inactif') as 'actif' | 'inactif',
    responsable_departement_id: props.departement.responsable_departement_id ?? null,
});

const submit = () => {
    form.put(`/departements/${props.departement.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Modifier le département" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">Modifier le département</h1>

            <form class="flex flex-col gap-6" @submit.prevent="submit">
                <FormSection :columns="2">
                    <div>
                        <Label for="direction_id" class="text-base font-medium text-gray-700">Direction *</Label>
                        <select
                            id="direction_id"
                            v-model="form.direction_id"
                            required
                            class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 text-base text-gray-900"
                        >
                            <option :value="null">Sélectionner une direction</option>
                            <option v-for="direction in props.directions || []" :key="direction.id" :value="direction.id">{{ direction.nom }}</option>
                        </select>
                        <InputError :message="form.errors.direction_id" />
                    </div>
                    <div>
                        <Label for="nom" class="text-base font-medium text-gray-700">Nom du département *</Label>
                        <Input id="nom" v-model="form.nom" type="text" required class="mt-1.5" />
                        <InputError :message="form.errors.nom" />
                    </div>
                    <div>
                        <Label for="actif" class="text-base font-medium text-gray-700">Statut</Label>
                        <select id="actif" v-model="form.actif" class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 text-base text-gray-900">
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                        <InputError :message="form.errors.actif" />
                    </div>
                    <div class="col-span-2">
                        <Label for="responsable" class="text-base font-medium text-gray-700">Responsable *</Label>
                        <div class="mt-1.5">
                            <ProfilSearchSelect
                                id="responsable"
                                v-model="form.responsable_departement_id"
                                :profils="profils"
                                :clear-option-label="false"
                                placeholder="Rechercher le responsable…"
                            />
                        </div>
                        <InputError :message="form.errors.responsable_departement_id" />
                    </div>
                    <div class="col-span-2">
                        <Label for="description" class="text-base font-medium text-gray-700">Description</Label>
                        <textarea id="description" v-model="form.description" rows="3" class="mt-1.5 flex w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900" />
                        <InputError :message="form.errors.description" />
                    </div>
                </FormSection>

                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="router.visit('/departements')">Annuler</Button>
                    <Button type="submit" :disabled="form.processing">Mettre à jour</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
