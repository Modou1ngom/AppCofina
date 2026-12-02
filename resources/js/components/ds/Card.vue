<script setup lang="ts">
/** Carte blanche : rayon 12 px, bordure, ombre légère. Occupe toute la hauteur de sa cellule de grille. */
withDefaults(
    defineProps<{
        as?: string;
        /** Supprime le padding interne (tableaux bord à bord). */
        flush?: boolean;
    }>(),
    { as: 'section', flush: false },
);
</script>

<template>
    <component
        :is="as"
        class="flex h-full min-w-0 flex-col rounded-card border border-line bg-surface text-ink shadow-card"
        :class="flush ? '' : 'gap-4 p-5'"
    >
        <slot />
    </component>
</template>
