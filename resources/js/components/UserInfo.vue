<script setup lang="ts">
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

interface Props {
    user: User | null;
    showEmail?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();
const page = usePage();
const auth = computed(() => page.props.auth as { profil?: { entite?: string | null; site?: string | null } | null });

const entite = computed(() => {
    const profil = auth.value?.profil;
    const valeur = profil?.entite || profil?.site || '';

    return valeur.trim() !== '' ? valeur : null;
});
</script>

<template>
    <Avatar class="h-8 w-8 overflow-hidden rounded-full">
        <AvatarFallback class="rounded-full bg-white/15 text-xs font-semibold text-white">
            {{ getInitials(user?.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid min-w-0 flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
        <span class="truncate text-sm font-medium text-white" :title="user?.name">{{ user?.name }}</span>
        <span v-if="showEmail" class="truncate text-xs text-white/70">{{ user?.email }}</span>
        <span v-if="entite" class="truncate text-xs text-white/70" :title="entite">{{ entite }}</span>
    </div>
</template>
