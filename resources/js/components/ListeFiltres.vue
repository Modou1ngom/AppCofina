<script setup lang="ts">
import { ChevronDown, Filter } from 'lucide-vue-next';

const ouvert = defineModel<boolean>({ default: false });

withDefaults(
    defineProps<{
        titre?: string;
    }>(),
    {
        titre: 'Filtres',
    },
);
</script>

<template>
    <section class="rounded-2xl border border-[#E6EAF2] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
        <button
            type="button"
            class="flex min-h-11 w-full items-center justify-between gap-3 text-left"
            :aria-expanded="ouvert"
            @click="ouvert = !ouvert"
        >
            <span class="flex items-center gap-2">
                <Filter class="h-4 w-4 text-[#94A3B8]" />
                <span class="text-sm font-semibold text-[#0F172A]">{{ titre }}</span>
            </span>
            <span class="inline-flex items-center gap-1 text-[13px] font-medium text-[#9F1239]">
                {{ ouvert ? 'Masquer' : 'Afficher' }}
                <ChevronDown class="h-4 w-4 transition-transform" :class="ouvert ? 'rotate-180' : ''" />
            </span>
        </button>
        <div v-show="ouvert" class="mt-4">
            <slot />
        </div>
    </section>
</template>
