<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { computed } from 'vue';

interface Profil {
    id: number;
    prenom: string;
    nom: string;
    matricule: string;
    fonction?: string | null;
    site?: string | null;
}

interface PaginatedProfils {
    data: Profil[];
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    meta?: {
        current_page?: number;
        last_page?: number;
        per_page?: number;
        total?: number;
    };
}

interface Props {
    filiale: {
        id: number;
        nom: string;
        description?: string;
        actif: boolean;
        profils_count?: number;
        agences_count?: number;
    };
    profils: PaginatedProfils;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Filiales',
        href: '/filiales',
    },
    {
        title: props.filiale.nom,
        href: '#',
    },
];

const currentPage = computed(() => props.profils.current_page || props.profils.meta?.current_page || 1);
const lastPage = computed(() => props.profils.last_page || props.profils.meta?.last_page || 1);
const total = computed(() => props.profils.total || props.profils.meta?.total || props.profils.data.length);

const allerPage = (page: number) => {
    router.get(`/filiales/${props.filiale.id}`, { page }, {
        preserveScroll: true,
        preserveState: true,
        only: ['profils'],
    });
};
</script>

<template>
    <Head :title="filiale.nom" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">{{ filiale.nom }}</h1>
                <div class="flex gap-2">
                    <Link :href="`/filiales/${filiale.id}/edit`">
                        <Button variant="outline">Modifier</Button>
                    </Link>
                    <Link href="/filiales">
                        <Button>Retour à la liste</Button>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="rounded-lg border border-sidebar-border bg-card p-6">
                    <h2 class="mb-4 text-lg font-semibold">Informations de la filiale</h2>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-muted-foreground text-sm font-medium">Nom</dt>
                            <dd class="mt-1 text-sm">{{ filiale.nom }}</dd>
                        </div>
                        <div v-if="filiale.description">
                            <dt class="text-muted-foreground text-sm font-medium">Description</dt>
                            <dd class="mt-1 text-sm">{{ filiale.description }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground text-sm font-medium">Statut</dt>
                            <dd class="mt-1">
                                <span
                                    :class="[
                                        'rounded-full px-2 py-1 text-xs font-medium',
                                        filiale.actif
                                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
                                            : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
                                    ]"
                                >
                                    {{ filiale.actif ? 'Actif' : 'Inactif' }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground text-sm font-medium">Collaborateurs</dt>
                            <dd class="mt-1 text-sm">{{ filiale.profils_count ?? total }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground text-sm font-medium">Agences</dt>
                            <dd class="mt-1 text-sm">{{ filiale.agences_count ?? 0 }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-lg border border-sidebar-border bg-card p-6">
                    <h2 class="mb-4 text-lg font-semibold">Collaborateurs de cette filiale</h2>
                    <div v-if="props.profils.data.length > 0" class="space-y-2">
                        <div
                            v-for="profil in props.profils.data"
                            :key="profil.id"
                            class="text-sm"
                        >
                            <Link
                                :href="`/profils/${profil.id}`"
                                class="text-primary hover:underline"
                            >
                                {{ profil.prenom }} {{ profil.nom }} ({{ profil.matricule }})
                            </Link>
                            <span v-if="profil.fonction || profil.site" class="text-muted-foreground">
                                · {{ [profil.fonction, profil.site].filter(Boolean).join(' · ') }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="text-muted-foreground text-sm">Aucun collaborateur dans cette filiale</p>

                    <div v-if="lastPage > 1" class="mt-4 flex items-center justify-between text-sm">
                        <span>{{ total }} collaborateur{{ total > 1 ? 's' : '' }}</span>
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="currentPage <= 1"
                                @click="allerPage(currentPage - 1)"
                            >
                                Précédent
                            </Button>
                            <span class="self-center">{{ currentPage }} / {{ lastPage }}</span>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="currentPage >= lastPage"
                                @click="allerPage(currentPage + 1)"
                            >
                                Suivant
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
