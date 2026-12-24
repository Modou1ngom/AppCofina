<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import HeaderNotifications from '@/components/HeaderNotifications.vue';
import HeaderUserMenu from '@/components/HeaderUserMenu.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItemType } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItemType[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

type AuthPartage = {
    isAdmin?: boolean;
    isRh?: boolean;
    isResponsableRh?: boolean;
};

const page = usePage();
const auth = computed(() => page.props.auth as AuthPartage);
const peutRechercher = computed(() => Boolean(auth.value?.isAdmin || auth.value?.isRh || auth.value?.isResponsableRh));

const recherche = ref('');

const lancerRecherche = () => {
    const terme = recherche.value.trim();
    router.get('/profils', terme ? { search: terme } : {});
};
</script>

<template>
    <header
        class="relative flex h-16 shrink-0 items-center gap-4 border-b border-[var(--fiche-border)] bg-[var(--fiche-bg)] px-6 text-[var(--fiche-ink)] transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="size-11 md:hidden" />
            <form v-if="peutRechercher" class="relative w-full max-w-xl" role="search" @submit.prevent="lancerRecherche">
                <Search class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-[#6B7280]" />
                <input
                    v-model="recherche"
                    type="search"
                    placeholder="Rechercher un collaborateur, un département, un poste..."
                    aria-label="Rechercher un collaborateur"
                    class="h-10 w-full rounded-[10px] border border-transparent bg-[#EEF0F4] pr-3 pl-10 text-sm text-[#111827] placeholder:text-[#6B7280] focus:border-[#9f1239]/30 focus:bg-white focus:outline-none"
                />
            </form>
            <Breadcrumbs v-else-if="breadcrumbs && breadcrumbs.length > 0" :breadcrumbs="breadcrumbs" class="min-w-0" />
        </div>

        <div class="flex shrink-0 items-center gap-4">
            <HeaderNotifications />
            <span class="h-8 w-px bg-[#E2E8F0]" aria-hidden="true" />
            <HeaderUserMenu />
        </div>
    </header>
</template>
