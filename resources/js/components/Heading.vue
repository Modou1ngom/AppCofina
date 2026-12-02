<script setup lang="ts">
interface Props {
    title: string;
    description?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="mb-6 space-y-1">
        <h2 class="text-2xl font-semibold tracking-tight text-[var(--fiche-ink)]">{{ title }}</h2>
        <p v-if="description" class="text-sm leading-5 text-[var(--fiche-muted)]">
            {{ description }}
        </p>
    </div>
</template>
