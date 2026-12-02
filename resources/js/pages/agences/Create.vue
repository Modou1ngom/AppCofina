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

interface Profil {
    id: number;
    nom: string;
    prenom: string;
    matricule: string;
}

interface Filiale {
    id: number;
    nom: string;
}

interface Departement {
    id: number;
    nom: string;
    direction?: string | null;
}

interface Props {
    profils: Profil[];
    filiales?: Filiale[];
    departements?: Departement[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Agences',
        href: '/agences',
    },
    {
        title: 'Créer une agence',
        href: '#',
    },
];

const form = useForm({
    nom: '',
    code_agent: '',
    description: '',
    actif: 'actif' as 'actif' | 'inactif',
    chef_agence_id: null as number | null,
    filiale_id: null as number | null,
    departement_id: null as number | null,
});

const submit = () => {
    form.post('/agences', {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Créer une agence" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <h1 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">Créer une agence</h1>

            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <FormSection :columns="2">
                    <div>
                        <Label for="nom" class="text-base font-medium text-gray-700">Nom de l'agence *</Label>
                        <Input
                            id="nom"
                            v-model="form.nom"
                            type="text"
                            required
                            placeholder="Ex: Agence Point E"
                            class="mt-1.5 border-gray-300 focus-visible:border-gray-400"
                        />
                        <InputError :message="form.errors.nom" />
                    </div>

                    <div>
                        <Label for="code_agent" class="text-base font-medium text-gray-700">Code Agent *</Label>
                        <Input
                            id="code_agent"
                            v-model="form.code_agent"
                            type="text"
                            required
                            placeholder="Ex: 500"
                            class="mt-1.5 border-gray-300 focus-visible:border-gray-400"
                        />
                        <InputError :message="form.errors.code_agent" />
                    </div>

                    <div class="col-span-2">
                        <Label for="description" class="text-base font-medium text-gray-700">Description</Label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            class="mt-1.5 flex w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900 shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-gray-400 focus-visible:ring-1 focus-visible:ring-gray-400"
                            placeholder="Description de l'agence..."
                        />
                        <InputError :message="form.errors.description" />
                    </div>

                    <div>
                        <Label for="actif" class="text-base font-medium text-gray-700">Statut</Label>
                        <select
                            id="actif"
                            v-model="form.actif"
                            class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-base text-gray-900 shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-gray-400 focus-visible:ring-1 focus-visible:ring-gray-400"
                        >
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </select>
                        <InputError :message="form.errors.actif" />
                    </div>

                    <div>
                        <Label for="filiale_id" class="text-base font-medium text-gray-700">Filiale</Label>
                        <select
                            id="filiale_id"
                            v-model="form.filiale_id"
                            class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-base text-gray-900 shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-gray-400 focus-visible:ring-1 focus-visible:ring-gray-400"
                        >
                            <option :value="null">Aucune filiale</option>
                            <option
                                v-for="filiale in props.filiales || []"
                                :key="filiale.id"
                                :value="filiale.id"
                            >
                                {{ filiale.nom }}
                            </option>
                        </select>
                        <InputError :message="form.errors.filiale_id" />
                    </div>

                    <div>
                        <Label for="departement_id" class="text-base font-medium text-gray-700">Département *</Label>
                        <select
                            id="departement_id"
                            v-model="form.departement_id"
                            required
                            class="mt-1.5 flex h-9 w-full rounded-md border border-gray-300 bg-white px-3 py-1 text-base text-gray-900 shadow-sm transition-[color,box-shadow] outline-none focus-visible:border-gray-400 focus-visible:ring-1 focus-visible:ring-gray-400"
                        >
                            <option :value="null">Sélectionner le département</option>
                            <option v-for="departement in props.departements || []" :key="departement.id" :value="departement.id">
                                {{ departement.direction ? `${departement.direction} — ${departement.nom}` : departement.nom }}
                            </option>
                        </select>
                        <InputError :message="form.errors.departement_id" />
                    </div>

                    <div class="col-span-2">
                        <Label for="responsable" class="text-base font-medium text-gray-700">Responsable *</Label>
                        <div class="mt-1.5">
                            <ProfilSearchSelect
                                id="responsable"
                                v-model="form.chef_agence_id"
                                :profils="profils"
                                :clear-option-label="false"
                                placeholder="Rechercher le responsable…"
                            />
                        </div>
                        <InputError :message="form.errors.chef_agence_id" />
                    </div>
                </FormSection>

                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="router.visit('/agences')">
                        Annuler
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Création...' : 'Créer l\'agence' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

