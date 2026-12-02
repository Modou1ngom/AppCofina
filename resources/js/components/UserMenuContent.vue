<script setup lang="ts">
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import type { User } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { LogOut, Settings, UserRound } from 'lucide-vue-next';

interface Props {
    user: User;
}

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();
</script>

<template>
    <DropdownMenuItem :as-child="true" class="focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#9f1239]">
        <Link class="flex w-full items-center text-[#0F172A]" href="/settings/profile">
            <UserRound class="mr-2 size-4 text-[#475569]" />
            Mon profil
        </Link>
    </DropdownMenuItem>
    <DropdownMenuItem :as-child="true" class="focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#9f1239]">
        <Link class="flex w-full items-center text-[#0F172A]" href="/settings/appearance">
            <Settings class="mr-2 size-4 text-[#475569]" />
            Paramètres
        </Link>
    </DropdownMenuItem>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true" class="focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#9f1239]">
        <Link
            class="flex w-full items-center text-[#0F172A]"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 size-4 text-[#475569]" />
            Déconnexion
        </Link>
    </DropdownMenuItem>
</template>
