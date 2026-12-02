<script setup lang="ts">
import { computed } from 'vue';

/**
 * Variation ▲ ▼ par rapport à une période de référence.
 * La couleur suit le sens métier : une hausse du turnover est défavorable (sens « baisse »).
 */
const props = withDefaults(
    defineProps<{
        /** Variation. null ou undefined : donnée absente. */
        value?: number | null;
        suffix?: string;
        /** Période de comparaison, ex. « vs 2025 ». */
        label?: string;
        /** Sens favorable : hausse (défaut), baisse, ou neutre (pas de jugement). */
        favorable?: 'hausse' | 'baisse' | 'neutre';
        emptyLabel?: string;
    }>(),
    { value: null, suffix: ' %', favorable: 'hausse', emptyLabel: 'Variation non disponible' },
);

const disponible = computed(() => typeof props.value === 'number' && Number.isFinite(props.value));
const direction = computed(() => (!disponible.value || props.value === 0 ? 'stable' : (props.value as number) > 0 ? 'hausse' : 'baisse'));

const ton = computed(() => {
    if (direction.value === 'stable' || props.favorable === 'neutre') {
        return 'text-ink-secondary';
    }

    return direction.value === props.favorable ? 'text-success-text' : 'text-danger-text';
});

const symbole = computed(() => ({ hausse: '▲', baisse: '▼', stable: '=' })[direction.value]);
const lecture = computed(() => ({ hausse: 'En hausse de', baisse: 'En baisse de', stable: 'Stable :' })[direction.value]);

const nombre = computed(() =>
    disponible.value
        ? Math.abs(props.value as number).toLocaleString('fr-FR', { maximumFractionDigits: 1 })
        : '',
);
</script>

<template>
    <span v-if="disponible" class="inline-flex items-center gap-1 text-[13px] font-medium leading-5 tabular-nums" :class="ton">
        <span aria-hidden="true" class="text-[10px] leading-none">{{ symbole }}</span>
        <span class="sr-only">{{ lecture }}</span>
        <span>{{ direction === 'hausse' ? '+' : direction === 'baisse' ? '−' : '' }}{{ nombre }}{{ suffix }}</span>
        <span v-if="label" class="font-normal text-ink-secondary">{{ label }}</span>
    </span>
    <span v-else class="text-[13px] leading-5 text-ink-secondary">{{ emptyLabel }}</span>
</template>
