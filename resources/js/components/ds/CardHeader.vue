<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import type { Component } from 'vue';

/** En-tête de carte : pictogramme, titre 16 px semi-gras, lien d'action aligné à droite. */
withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        icon?: Component;
        /** Libellé du lien d'action (« Voir tout », « Voir détail »…). */
        actionLabel?: string;
        /** Destination du lien. Sans href, le composant émet « action ». */
        actionHref?: string;
        as?: 'h2' | 'h3';
    }>(),
    { as: 'h2' },
);

defineEmits<{ action: [] }>();

const lien =
    'ds-focus inline-flex min-h-10 shrink-0 items-center gap-1 rounded-control px-2 text-[13px] font-medium text-link hover:text-link-strong hover:underline';
</script>

<template>
    <header class="flex min-w-0 items-start justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2">
            <component :is="icon" v-if="icon" class="size-5 shrink-0 text-brand" aria-hidden="true" />
            <div class="min-w-0">
                <component :is="as" class="truncate text-base font-semibold leading-6 text-ink" :title="title">{{ title }}</component>
                <p v-if="subtitle" class="text-[13px] leading-5 text-ink-secondary">{{ subtitle }}</p>
            </div>
        </div>
        <div class="-my-2 flex shrink-0 items-center gap-2">
            <slot name="actions" />
            <template v-if="actionLabel">
                <Link v-if="actionHref" :href="actionHref" :class="lien">
                    {{ actionLabel }}
                    <ArrowRight class="size-4" aria-hidden="true" />
                </Link>
                <button v-else type="button" :class="lien" @click="$emit('action')">
                    {{ actionLabel }}
                    <ArrowRight class="size-4" aria-hidden="true" />
                </button>
            </template>
        </div>
    </header>
</template>
