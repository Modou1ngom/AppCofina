<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { computed } from 'vue'
import { useSidebar } from './utils'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()

const { state, toggleSidebar } = useSidebar()
const libelle = computed(() => (state.value === 'expanded' ? 'Réduire le menu' : 'Développer le menu'))
</script>

<template>
  <button
    type="button"
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    :aria-label="libelle"
    :class="cn(
      'inline-flex size-6 shrink-0 items-center justify-center rounded-full border border-[#E5E7EB] bg-white text-[#1F2937] shadow-sm transition-colors hover:bg-[#F4F4F5] focus-visible:outline-solid focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A30F2A] disabled:pointer-events-none disabled:opacity-50',
      props.class,
    )"
    @click="toggleSidebar"
  >
    <ChevronLeft v-if="state === 'expanded'" class="size-3.5" />
    <ChevronRight v-else class="size-3.5" />
  </button>
</template>
