<script setup lang="ts">
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell } from 'lucide-vue-next';
import { computed } from 'vue';

type DemandeEnAttente = {
    libelle: string;
    compte: number;
    href: string;
};

const page = usePage();
const demandes = computed(() => (page.props.demandesEnAttente as DemandeEnAttente[] | undefined) ?? []);
const total = computed(() => demandes.value.reduce((somme, d) => somme + d.compte, 0));
const badge = computed(() => (total.value > 99 ? '99+' : String(total.value)));
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="relative inline-flex size-9 items-center justify-center rounded-full text-[#111827] transition-colors hover:bg-black/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#9f1239]"
                :aria-label="total > 0 ? `${total} demande(s) en attente de validation` : 'Aucune demande en attente de validation'"
            >
                <Bell class="size-5" />
                <span
                    v-if="total > 0"
                    class="absolute -top-0.5 -right-0.5 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[#E1062C] px-1 text-[10px] leading-none font-bold text-white ring-2 ring-[var(--fiche-bg,#fff)]"
                >
                    {{ badge }}
                </span>
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            class="w-80 rounded-[12px] border border-[#E2E8F0] bg-white p-1 text-[#0F172A] shadow-[0_8px_24px_rgb(15_23_42/0.12)]"
            side="bottom"
            align="end"
            :side-offset="8"
        >
            <DropdownMenuLabel class="text-sm font-semibold text-[#111827]">Demandes en attente de validation</DropdownMenuLabel>
            <DropdownMenuSeparator />
            <p v-if="demandes.length === 0" class="px-2 py-3 text-sm text-[#6B7280]">Aucune demande en attente.</p>
            <DropdownMenuItem
                v-for="demande in demandes"
                :key="demande.libelle"
                :as-child="true"
                class="focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#9f1239]"
            >
                <Link :href="demande.href" class="flex w-full items-center justify-between gap-3 text-[#0F172A]">
                    <span class="text-sm">{{ demande.libelle }}</span>
                    <span class="inline-flex min-w-6 shrink-0 items-center justify-center rounded-full bg-[#FDE8EC] px-2 py-0.5 text-xs font-bold text-[#A30F2A]">
                        {{ demande.compte }}
                    </span>
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
