<script setup lang="ts">
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/components/ui/sidebar';
import { useInitials } from '@/composables/useInitials';
import { usePage } from '@inertiajs/vue3';
import { ChevronDown, User } from 'lucide-vue-next';
import UserMenuContent from './UserMenuContent.vue';

const page = usePage();
const user = page.props.auth.user;
const { isMobile, state } = useSidebar();
const { getInitials } = useInitials();
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="h-auto items-center bg-transparent px-0 py-0 text-[#111827] hover:bg-transparent data-[active=true]:bg-transparent data-[active=true]:text-[#111827] data-[state=open]:bg-transparent"
                        :tooltip="user.name"
                        data-test="sidebar-menu-button"
                    >
                        <span
                            class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-[#2A3142] text-white group-data-[collapsible=icon]:size-8"
                        >
                            <User class="size-4 group-data-[collapsible=icon]:hidden" />
                            <span class="hidden text-xs font-semibold group-data-[collapsible=icon]:inline">{{ getInitials(user?.name) }}</span>
                        </span>
                        <span class="grid min-w-0 flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                            <span class="text-[11px] font-normal text-[#6B7280]">Connecté en tant que</span>
                            <span class="truncate text-sm font-bold text-[#111827]" :title="user.name">{{ user.name }}</span>
                        </span>
                        <ChevronDown class="ml-auto size-4 shrink-0 text-[#111827] group-data-[collapsible=icon]:hidden" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-56 rounded-[12px] border border-[#E2E8F0] bg-white p-1 text-[#0F172A] shadow-[0_8px_24px_rgb(15_23_42/0.12)]"
                    :side="isMobile ? 'bottom' : state === 'collapsed' ? 'right' : 'top'"
                    align="end"
                    :side-offset="8"
                >
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
