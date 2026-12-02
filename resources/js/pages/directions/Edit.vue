<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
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

interface Props {
    profils: Profil[];
    direction: {
        id: number;
        nom: string;
        description?: string | null;
        actif: boolean;
        responsable_id?: number | null;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Directions', href: '/directions' },
    { title: 'Modifier', href: '#' },
];

const form = useForm({
    nom: props.direction.nom,
    description: props.direction.description || '',
    actif: (props.direction.actif ? 'actif' : 'inactif') as 'actif' | 'inactif',
    responsable_id: props.direction.responsable_id ?? null,
});

const submit = () => form.put(`/directions/${props.direction.id}`);
</script>

<template>
    <Head :title="`Modifier ${direction.nom}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">Modifier la direction</h1>
            <form class="flex flex-col gap-6" @submit.prevent="submit">
                <FormSection :columns="2">
                    <div>
                        <Label for="nom" class="text-base font-medium text-gray-700">Nom *</Label>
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
                                v-model="form.responsable_id"
                                :profils="profils"
                                :clear-option-label="false"
                                placeholder="Rechercher le responsable…"
                            />
                        </div>
                        <InputError :message="form.errors.responsable_id" />
                    </div>
                    <div class="col-span-2">
                        <Label for="description" class="text-base font-medium text-gray-700">Description</Label>
                        <textarea id="description" v-model="form.description" rows="4" class="mt-1.5 flex w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900" />
                        <InputError :message="form.errors.description" />
                    </div>
                </FormSection>
                <Button type="submit" :disabled="form.processing">Enregistrer</Button>
            </form>
        </div>
    </AppLayout>
</template>
