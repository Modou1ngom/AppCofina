<script setup lang="ts">
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/composables/useInitials';
import { usePage } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import UserMenuContent from './UserMenuContent.vue';

type ProfilPartage = {
    id: number;
    fonction?: string | null;
    photo_identite_nom?: string | null;
} | null;

const page = usePage();
const { getInitials } = useInitials();

const user = computed(() => page.props.auth.user);
const profil = computed(() => (page.props.auth as { profil?: ProfilPartage }).profil ?? null);
const derniereConnexion = computed(() => (page.props.auth as { derniereConnexion?: string | null }).derniereConnexion ?? null);
const fonction = computed(() => profil.value?.fonction?.trim() || '');
const photoUrl = computed(() =>
    profil.value?.id && profil.value.photo_identite_nom ? `/profils/${profil.value.id}/documents/photo` : '',
);

const photoEnErreur = ref(false);
watch(photoUrl, () => {
    photoEnErreur.value = false;
});
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="flex items-center gap-3 rounded-[10px] px-2 py-1 text-left text-[#111827] transition-colors hover:bg-black/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#9f1239]"
                :title="user?.name"
                data-test="header-user-menu-button"
            >
                <img
                    v-if="photoUrl && !photoEnErreur"
                    :src="photoUrl"
                    :alt="user?.name"
                    class="size-9 shrink-0 rounded-full object-cover"
                    @error="photoEnErreur = true"
                />
                <span
                    v-else
                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-[#2A3142] text-xs font-semibold text-white"
                >
                    {{ getInitials(user?.name) }}
                </span>
                <span class="hidden min-w-0 leading-tight sm:grid">
                    <span class="max-w-[200px] truncate text-sm font-bold text-[#111827]">{{ user?.name }}</span>
                    <span v-if="fonction" class="max-w-[200px] truncate text-xs text-[#6B7280]">{{ fonction }}</span>
                </span>
                <ChevronDown class="size-4 shrink-0 text-[#111827]" />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            class="w-56 rounded-[12px] border border-[#E2E8F0] bg-white p-1 text-[#0F172A] shadow-[0_8px_24px_rgb(15_23_42/0.12)]"
            side="bottom"
            align="end"
            :side-offset="8"
        >
            <template v-if="derniereConnexion">
                <DropdownMenuLabel class="text-[11px] leading-[1.35] font-normal text-[#6B7280]">
                    Dernière connexion :<br />
                    {{ derniereConnexion }}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
            </template>
            <UserMenuContent :user="user" />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
