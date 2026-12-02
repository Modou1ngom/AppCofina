<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { cn } from '@/lib/utils'
import { onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps<{
  class?: HTMLAttributes['class']
}>()

const zone = ref<HTMLElement | null>(null)
const aSuite = ref(false)
let observer: ResizeObserver | null = null
let mutations: MutationObserver | null = null

const mesurer = () => {
  const el = zone.value
  if (!el) {
    return
  }
  aSuite.value = el.scrollTop + el.clientHeight < el.scrollHeight - 8
}

onMounted(() => {
  const el = zone.value
  if (!el) {
    return
  }
  mesurer()
  el.addEventListener('scroll', mesurer, { passive: true })
  observer = new ResizeObserver(mesurer)
  observer.observe(el)
  mutations = new MutationObserver(mesurer)
  mutations.observe(el, { childList: true, subtree: true })
})

onBeforeUnmount(() => {
  zone.value?.removeEventListener('scroll', mesurer)
  observer?.disconnect()
  mutations?.disconnect()
})
</script>

<template>
  <div class="relative flex min-h-0 flex-1 flex-col bg-[#363C48]">
    <div
      ref="zone"
      data-slot="sidebar-content"
      data-sidebar="content"
      :class="cn('menu-defilant flex min-h-0 flex-1 flex-col overflow-auto bg-[#363C48] group-data-[collapsible=icon]:overflow-hidden', props.class)"
    >
      <slot />
    </div>
    <div
      v-if="aSuite"
      aria-hidden="true"
      class="pointer-events-none absolute inset-x-0 bottom-0 h-8 bg-gradient-to-t from-[#363C48] to-transparent group-data-[collapsible=icon]:hidden"
    />
  </div>
</template>
