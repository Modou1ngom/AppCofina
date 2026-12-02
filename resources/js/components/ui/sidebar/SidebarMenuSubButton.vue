<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui'
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { Primitive } from 'reka-ui'

const props = withDefaults(defineProps<PrimitiveProps & {
  size?: 'sm' | 'md'
  isActive?: boolean
  class?: HTMLAttributes['class']
}>(), {
  as: 'a',
  size: 'md',
})
</script>

<template>
  <Primitive
    data-slot="sidebar-menu-sub-button"
    data-sidebar="menu-sub-button"
    :as="as"
    :as-child="asChild"
    :data-size="size"
    :data-active="isActive"
    :class="cn(
      'relative flex min-h-0 min-w-0 items-center gap-2 rounded-none py-1.5 pr-3 pl-8 text-left text-[13px] font-medium leading-5 text-[#3A4150] transition-colors hover:bg-white/50 hover:text-[#1A2030] focus-visible:outline-solid focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A30F2A] disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 [&>span]:block [&>span]:min-w-0 [&>span]:truncate [&>span]:whitespace-nowrap [&>svg]:size-4 [&>svg]:shrink-0',
      'data-[active=true]:bg-transparent data-[active=true]:font-semibold data-[active=true]:text-[#1A2030] data-[active=true]:shadow-none data-[active=true]:hover:bg-white/50',
      'group-data-[collapsible=icon]:hidden',
      props.class,
    )"
  >
    <slot />
  </Primitive>
</template>
