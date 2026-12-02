<script setup lang="ts">
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { toUrl, urlIsActive } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    sections: { titre: string; items: NavItem[] }[];
}>();

const page = usePage();

const items = computed(() => props.sections.flatMap((section) => section.items));

const infobulle = (item: NavItem): string => item.hint || item.title;

const chemin = (url: string): string => url.split('?')[0] ?? url;

const estActif = (href?: NavItem['href']): boolean => {
    if (!href) {
        return false;
    }

    const cible = toUrl(href);
    const actuel = page.url;
    const cheminActuel = chemin(actuel);
    const [cheminCible, requete] = cible.split('?');

    if (requete) {
        return cheminActuel === cheminCible && actuel.includes(requete);
    }

    if (href === '/profils') {
        if (actuel.includes('vue=') || actuel.includes('section=')) {
            return false;
        }

        return cheminActuel === '/profils' || /^\/profils\/\d+(\/|$)/.test(cheminActuel);
    }

    if (href === '/departements') {
        if (actuel.includes('section=') || actuel.includes('vue=administration')) {
            return false;
        }

        return cheminActuel === '/departements' || /^\/departements\/\d+/.test(cheminActuel);
    }

    if (href === '/directions') {
        if (actuel.includes('vue=administration')) {
            return false;
        }

        return cheminActuel === '/directions' || cheminActuel.startsWith('/directions/');
    }

    if (href === '/services') {
        if (actuel.includes('vue=administration')) {
            return false;
        }

        return cheminActuel === '/services' || cheminActuel.startsWith('/services/');
    }

    if (href === '/agences') {
        if (actuel.includes('vue=administration')) {
            return false;
        }

        return cheminActuel === '/agences' || cheminActuel.startsWith('/agences/');
    }

    if (href === '/profils/mouvements') {
        return cheminActuel.startsWith('/profils/mouvements') && !actuel.includes('vue=');
    }

    if (href === '/avances-salaire') {
        return cheminActuel === '/avances-salaire' || cheminActuel.startsWith('/avances-salaire/');
    }

    if (href === '/settings/profile') {
        return cheminActuel.startsWith('/settings');
    }

    return urlIsActive(cible, actuel) || cheminActuel === cheminCible;
};

const isItemActive = (item: NavItem): boolean => {
    if (item.href) {
        return estActif(String(item.href));
    }
    if (item.items) {
        return item.items.some((subItem) => isItemActive(subItem));
    }
    return false;
};

const isSubItemActive = (href?: NavItem['href']): boolean => estActif(href);

const menuKey = (item: NavItem): string => item.title;

const activeCollapsibleKey = computed(() => {
    const actif = items.value.find((item) => item.items?.length && isItemActive(item));

    return actif ? menuKey(actif) : null;
});

const openMenuKey = ref<string | null>(activeCollapsibleKey.value);

watch(activeCollapsibleKey, (key) => {
    openMenuKey.value = key;
});

const estMenuOuvert = (item: NavItem): boolean => openMenuKey.value === menuKey(item);

const basculerMenu = (item: NavItem, ouvert: boolean) => {
    const cle = menuKey(item);

    if (ouvert) {
        openMenuKey.value = cle;
        return;
    }

    // Ignorer le close émis par l'ancien menu quand un autre vient d'être ouvert.
    if (openMenuKey.value === cle) {
        openMenuKey.value = null;
    }
};
</script>

<template>
    <div class="flex min-h-full flex-1 flex-col bg-[#363C48]">
    <SidebarGroup v-for="(section, index) in sections" :key="section.titre" class="bg-[#363C48] px-0 py-0" :class="index === sections.length - 1 ? 'flex-1' : ''">
        <p class="px-4 pt-4 pb-1 text-[11px] font-semibold tracking-[0.14em] text-[#C5CAD6] uppercase group-data-[collapsible=icon]:hidden">
            {{ section.titre }}
        </p>
        <SidebarMenu class="gap-0 px-0 group-data-[collapsible=icon]:gap-1 group-data-[collapsible=icon]:px-1">
            <SidebarMenuItem v-for="item in section.items" :key="item.title">
                <Collapsible
                    v-if="item.items && item.items.length > 0"
                    :open="estMenuOuvert(item)"
                    @update:open="(ouvert) => basculerMenu(item, ouvert)"
                >
                    <template #default="{ open }">
                        <CollapsibleTrigger as-child>
                            <SidebarMenuButton
                                :is-active="open || isItemActive(item)"
                                :tooltip="infobulle(item)"
                            >
                                <component :is="item.icon" />
                                <span class="min-w-0 flex-1 truncate" :title="infobulle(item)">{{ item.title }}</span>
                                <ChevronDown
                                    class="ml-auto size-4 shrink-0 transition-transform duration-200 group-data-[collapsible=icon]:hidden"
                                    :class="open ? '' : '-rotate-90'"
                                />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem v-for="subItem in item.items" :key="String(subItem.href ?? subItem.title)">
                                    <SidebarMenuSubButton
                                        v-if="subItem.href"
                                        as-child
                                        :is-active="isSubItemActive(subItem.href)"
                                    >
                                        <Link :href="subItem.href" :title="infobulle(subItem)">
                                            <span
                                                class="absolute top-1/2 left-4 h-4 w-[3px] -translate-y-1/2 rounded-full"
                                                :class="isSubItemActive(subItem.href) ? 'bg-[#C8102E]' : 'bg-[#B7BECC]'"
                                            />
                                            <span>{{ subItem.title }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                    <SidebarMenuSubButton
                                        v-else-if="subItem.onClick"
                                        :is-active="false"
                                        :title="infobulle(subItem)"
                                        @click="subItem.onClick"
                                    >
                                        <span class="absolute top-1/2 left-4 h-4 w-[3px] -translate-y-1/2 rounded-full bg-[#B7BECC]" />
                                        <span>{{ subItem.title }}</span>
                                    </SidebarMenuSubButton>
                                    <SidebarMenuSubButton
                                        v-else
                                        :is-active="false"
                                        :title="infobulle(subItem)"
                                        disabled
                                    >
                                        <span class="absolute top-1/2 left-4 h-4 w-[3px] -translate-y-1/2 rounded-full bg-[#B7BECC]" />
                                        <span>{{ subItem.title }}</span>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </template>
                </Collapsible>
                <SidebarMenuButton
                    v-else
                    as-child
                    :is-active="estActif(item.href)"
                    :tooltip="infobulle(item)"
                >
                    <Link :href="item.href" :title="infobulle(item)">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
    </div>
</template>
