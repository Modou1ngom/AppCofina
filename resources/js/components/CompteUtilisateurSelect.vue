<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { getInitials } from '@/composables/useInitials';
import { cn } from '@/lib/utils';
import { onClickOutside } from '@vueuse/core';
import { Check, ChevronDown, Search, User, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

export interface CompteUtilisateurOption {
    id: number;
    name: string;
    email: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: number | null;
        utilisateurs: CompteUtilisateurOption[];
        placeholder?: string;
        emptyLabel?: string;
        clearOptionLabel?: string;
        inputClass?: string;
    }>(),
    {
        placeholder: 'Rechercher un compte par nom ou e-mail…',
        emptyLabel: 'Aucun compte disponible',
        clearOptionLabel: 'Aucun compte — créer ou saisir l’e-mail',
        inputClass: '',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: number | null];
}>();

const rootRef = ref<HTMLElement | null>(null);
const dropdownRef = ref<HTMLElement | null>(null);
const open = ref(false);
const search = ref('');
const dropdownStyle = ref({ top: '0px', bottom: 'auto', left: '0px', width: '0px' });
const DROPDOWN_MAX_HEIGHT = 320;

const selectedCompte = computed(() => props.utilisateurs.find((compte) => compte.id === props.modelValue) ?? null);

const filteredComptes = computed(() => {
    const q = search.value.trim().toLowerCase();
    const list = props.utilisateurs;

    if (!q) {
        return list.slice(0, 80);
    }

    return list
        .filter((compte) => `${compte.name} ${compte.email}`.toLowerCase().includes(q))
        .slice(0, 80);
});

const showSelectedTrigger = computed(() => selectedCompte.value !== null && !open.value);

function updateDropdownPosition() {
    if (!rootRef.value) {
        return;
    }

    const rect = rootRef.value.getBoundingClientRect();
    const spaceBelow = window.innerHeight - rect.bottom;
    const openUpward = spaceBelow < DROPDOWN_MAX_HEIGHT && rect.top > spaceBelow;
    dropdownStyle.value = {
        top: openUpward ? 'auto' : `${rect.bottom + 6}px`,
        bottom: openUpward ? `${window.innerHeight - rect.top + 6}px` : 'auto',
        left: `${rect.left}px`,
        width: `${rect.width}px`,
    };
}

function openDropdown() {
    open.value = true;
    search.value = '';
    nextTick(updateDropdownPosition);
}

function closeDropdown() {
    open.value = false;
    search.value = '';
}

function selectCompte(id: number | null) {
    emit('update:modelValue', id);
    closeDropdown();
}

function toggleDropdown() {
    if (open.value) {
        closeDropdown();
    } else {
        openDropdown();
    }
}

onClickOutside(rootRef, (event) => {
    const target = event.target as Node | null;

    if (dropdownRef.value?.contains(target)) {
        return;
    }

    if (open.value) {
        closeDropdown();
    }
});

watch(open, (isOpen) => {
    if (isOpen) {
        nextTick(updateDropdownPosition);
        window.addEventListener('scroll', updateDropdownPosition, true);
        window.addEventListener('resize', updateDropdownPosition);
    } else {
        window.removeEventListener('scroll', updateDropdownPosition, true);
        window.removeEventListener('resize', updateDropdownPosition);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', updateDropdownPosition, true);
    window.removeEventListener('resize', updateDropdownPosition);
});
</script>

<template>
    <div ref="rootRef" class="relative">
        <div
            v-if="showSelectedTrigger"
            class="flex w-full items-center gap-2 rounded-xl border border-gray-200 bg-white px-2 py-2 shadow-sm"
            :class="inputClass"
        >
            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-3 rounded-lg px-1 py-0.5 text-left"
                @click="openDropdown"
            >
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary">
                    {{ getInitials(selectedCompte!.name) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-gray-900">{{ selectedCompte!.name }}</p>
                    <p class="truncate text-xs text-gray-500">{{ selectedCompte!.email }}</p>
                </div>
                <ChevronDown class="h-4 w-4 shrink-0 text-gray-400" />
            </button>
            <button
                type="button"
                class="shrink-0 rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
                aria-label="Effacer la sélection"
                @click="selectCompte(null)"
            >
                <X class="h-4 w-4" />
            </button>
        </div>

        <div v-else class="relative">
            <Search class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <Input
                v-model="search"
                type="search"
                autocomplete="off"
                :placeholder="placeholder"
                :class="cn('pl-10 pr-10', inputClass)"
                @focus="openDropdown"
                @input="open = true"
            />
            <button
                type="button"
                class="absolute top-1/2 right-3.5 -translate-y-1/2 rounded p-0.5 text-gray-400 hover:text-gray-600"
                aria-label="Ouvrir la liste des comptes"
                @click="toggleDropdown"
            >
                <ChevronDown class="h-4 w-4 transition-transform" :class="{ 'rotate-180': open }" />
            </button>
        </div>

        <Teleport to="body">
            <div
                v-if="open"
                ref="dropdownRef"
                class="fixed z-[200] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl"
                :style="dropdownStyle"
            >
                <div class="flex items-center gap-2 border-b border-gray-100 bg-gray-50/80 px-3 py-2 text-xs text-gray-500">
                    <User class="h-3.5 w-3.5 shrink-0" />
                    <span>
                        {{
                            !search.trim() && utilisateurs.length > 80
                                ? 'Les 80 premiers résultats — affinez la recherche'
                                : `${filteredComptes.length} compte(s)`
                        }}
                    </span>
                </div>

                <div class="max-h-64 overflow-y-auto overscroll-contain">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 border-b border-gray-50 px-3 py-2.5 text-left text-sm text-gray-500 hover:bg-gray-50"
                        :class="{ 'bg-gray-50 font-medium': modelValue === null }"
                        @mousedown.prevent="selectCompte(null)"
                    >
                        {{ clearOptionLabel }}
                    </button>

                    <template v-if="filteredComptes.length">
                        <button
                            v-for="compte in filteredComptes"
                            :key="compte.id"
                            type="button"
                            class="flex w-full items-center gap-3 px-3 py-2.5 text-left text-sm hover:bg-gray-50"
                            :class="{ 'bg-primary/5': modelValue === compte.id }"
                            @mousedown.prevent="selectCompte(compte.id)"
                        >
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                                :class="modelValue === compte.id ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ getInitials(compte.name) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-gray-900">{{ compte.name }}</p>
                                <p class="truncate text-xs text-gray-500">{{ compte.email }}</p>
                            </div>
                            <Check v-if="modelValue === compte.id" class="h-4 w-4 shrink-0 text-primary" />
                        </button>
                    </template>

                    <p v-else class="px-3 py-6 text-center text-sm text-gray-500">
                        {{ emptyLabel }}
                    </p>
                </div>
            </div>
        </Teleport>
    </div>
</template>
