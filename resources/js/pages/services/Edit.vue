<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/InputError.vue';
import FormSection from '@/components/FormSection.vue';
import ProfilSearchSelect from '@/components/ProfilSearchSelect.vue';

interface Profil {
    id: number;
    nom: string;
    prenom: string;
    matricule: string;
}

interface Departement {
    id: number;
    nom: string;
    direction?: string | null;
}

const props = defineProps<{
    departements: Departement[];
    profils: Profil[];
    service: {
        id: number;
        nom: string;
        departement_id: number | null;
        description?: string | null;
        actif: boolean;
        responsable_id?: number | null;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Services', href: '/services' },
    { title: 'Modifier le service', href: '#' },
];

const form = useForm({
    nom: props.service.nom,
    departement_id: props.service.departement_id,
    description: props.service.description || '',
    actif: (props.service.actif ? 'actif' : 'inactif') as 'actif' | 'inactif',
    responsable_id: props.service.responsable_id ?? null,
});

const submit = () => form.put(`/services/${props.service.id}`);
</script>

<template>
    <Head title="Modifier le service" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">Modifier le service</h1>
            <form class="flex flex-col gap-6" @submit.prevent="submit">
                <FormSection :columns="2">
                    <div>
                        <Label for="departement_id" class="text-base font-medium text-gray-700">Département *</Label>
                        <select id="departement_id" v-model="form.departement_id" required class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 text-base text-gray-900">
                            <option :value="null">Sélectionner le département</option>
                            <option v-for="departement in departements" :key="departement.id" :value="departement.id">
                                {{ departement.direction ? `${departement.direction} — ${departement.nom}` : departement.nom }}
                            </option>
                        </select>
                        <InputError :message="form.errors.departement_id" />
                    </div>
                    <div>
                        <Label for="nom" class="text-base font-medium text-gray-700">Nom du service *</Label>
                        <Input id="nom" v-model="form.nom" type="text" required class="mt-1.5" />
                        <InputError :message="form.errors.nom" />
                    </div>
                    <div>
                        <Label for="actif" class="text-base font-medium text-gray-700">Statut</Label>
                        <select id="actif" v-model="form.actif" class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 text-base text-gray-900">
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <Label for="responsable" class="text-base font-medium text-gray-700">Responsable *</Label>
                        <div class="mt-1.5">
                            <ProfilSearchSelect id="responsable" v-model="form.responsable_id" :profils="profils" :clear-option-label="false" placeholder="Rechercher le responsable…" />
                        </div>
                        <InputError :message="form.errors.responsable_id" />
                    </div>
                    <div class="col-span-2">
                        <Label for="description" class="text-base font-medium text-gray-700">Description</Label>
                        <textarea id="description" v-model="form.description" rows="3" class="mt-1.5 flex w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900" />
                        <InputError :message="form.errors.description" />
                    </div>
                </FormSection>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="router.visit('/services')">Annuler</Button>
                    <Button type="submit" :disabled="form.processing">Mettre à jour</Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
