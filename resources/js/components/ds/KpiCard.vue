<script setup lang="ts">
import type { Component } from 'vue';
import { computed } from 'vue';
import StatBadge from './StatBadge.vue';

/** Indicateur synthétique : pictogramme, valeur, libellé, variation. */
const props = withDefaults(
    defineProps<{
        label: string;
        /** null ou undefined : affiche « Non disponible ». */
        value?: string | number | null;
        unit?: string;
        icon?: Component;
        tone?: 'brand' | 'accent' | 'neutral';
        /** Texte secondaire sous la valeur. */
        hint?: string;
        /** undefined : pas de ligne de variation. null : « Variation non disponible ». */
        variation?: number | null;
        variationLabel?: string;
        favorable?: 'hausse' | 'baisse' | 'neutre';
        loading?: boolean;
    }>(),
    { value: null, tone: 'accent', favorable: 'hausse', loading: false },
);

const disponible = computed(() => props.value !== null && props.value !== undefined && props.value !== '');

const tons = {
    brand: 'bg-brand-soft text-brand',
    accent: 'bg-link-soft text-link',
    neutral: 'bg-surface-muted text-ink-secondary',
} as const;
</script>

<template>
    <article
        class="flex h-full min-w-0 items-start gap-3 rounded-card border border-line bg-surface p-4 shadow-card"
        :aria-busy="loading || undefined"
    >
        <span v-if="icon" class="flex size-10 shrink-0 items-center justify-center rounded-control" :class="tons[tone]">
            <component :is="icon" class="size-5" aria-hidden="true" />
        </span>
        <div v-if="loading" class="ds-motion flex min-w-0 flex-1 animate-pulse flex-col gap-2 py-1">
            <span class="h-6 w-20 rounded-md bg-neutral-soft" />
            <span class="h-3 w-28 rounded-md bg-neutral-soft" />
            <span class="sr-only">Chargement…</span>
        </div>
        <div v-else class="min-w-0 flex-1">
            <p v-if="disponible" class="truncate text-xl font-bold leading-7 tabular-nums text-ink" :title="`${value}${unit ? ' ' + unit : ''}`">
                {{ value }}
                <span v-if="unit" class="text-[13px] font-semibold text-ink-secondary">{{ unit }}</span>
            </p>
            <p v-else class="text-sm font-semibold leading-7 text-ink-secondary">Non disponible</p>
            <p class="truncate text-[13px] leading-5 text-ink-secondary" :title="label">{{ label }}</p>
            <p v-if="hint" class="text-xs leading-4 text-ink-secondary">{{ hint }}</p>
            <StatBadge
                v-if="variation !== undefined && disponible"
                class="mt-1"
                :value="variation"
                :label="variationLabel"
                :favorable="favorable"
            />
        </div>
    </article>
</template>
