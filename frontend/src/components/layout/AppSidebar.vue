<script setup>
import { Boxes } from '@lucide/vue'
import AppSidebarItem from './AppSidebarItem.vue'
import { menu } from '../../config/menu'
</script>

<template>
  <aside class="flex h-full w-64 flex-col border-r border-ink-200 bg-white">
    <div class="flex h-16 items-center gap-2.5 border-b border-ink-100 px-5">
      <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-600 text-white">
        <Boxes :size="18" />
      </span>
      <div class="min-w-0">
        <p class="truncate text-sm font-semibold text-ink-900">Inventory SaaS</p>
        <p class="truncate text-[10px] text-ink-400">Business Suite</p>
      </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
      <ul class="space-y-0.5">
        <AppSidebarItem v-for="item in menu" :key="item.label" :item="item" />
      </ul>
    </nav>

    <div class="border-t border-ink-100 px-5 py-3 text-[10px] text-ink-400">
      Phase 2 · UI Foundation
    </div>
  </aside>
</template>
