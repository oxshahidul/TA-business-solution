<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ChevronDown } from '@lucide/vue'
import { useAuthStore } from '../../stores/auth'

const props = defineProps({
  item: { type: Object, required: true },
  depth: { type: Number, default: 0 },
})

const auth = useAuthStore()
const open = ref(false)

const allowed = (item) => !item.permission || auth.can(item.permission)
</script>

<template>
  <li v-if="allowed(item)">
    <template v-if="item.children">
      <button
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[13px] font-medium text-ink-600 transition-colors hover:bg-ink-100/70 hover:text-ink-900"
        :class="depth > 0 ? 'pl-4 text-sm text-ink-700' : 'text-sm'"
        @click="open = !open"
      >
        <component :is="item.icon" v-if="item.icon" :size="17" class="shrink-0 text-ink-400" />
        <span class="flex-1 truncate">{{ item.label }}</span>
        <span v-if="item.phase" class="rounded bg-ink-100 px-1.5 py-0.5 text-[9px] text-ink-400">{{ item.phase }}</span>
        <ChevronDown :size="14" class="text-ink-400 transition-transform" :class="open ? 'rotate-180' : ''" />
      </button>
      <ul v-if="open" class="mt-0.5 space-y-0.5" :class="depth === 0 ? 'pl-3' : 'pl-2'">
        <AppSidebarItem v-for="child in item.children" :key="child.label" :item="child" :depth="depth + 1" />
      </ul>
    </template>

    <RouterLink
      v-else-if="item.route"
      :to="item.route"
      class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] font-medium transition-colors"
      active-class="bg-primary-600 text-white shadow-sm"
      inactive-class="text-ink-600 hover:bg-ink-100/70 hover:text-ink-900"
    >
      <component :is="item.icon" v-if="item.icon" :size="17" class="shrink-0" />
      <span class="truncate">{{ item.label }}</span>
    </RouterLink>

    <div
      v-else
      class="flex cursor-not-allowed items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] text-ink-400"
      :class="depth > 0 ? 'pl-4 text-xs' : ''"
      :title="`Planned for ${item.phase ?? 'a later phase'}`"
    >
      <span class="h-1 w-1 shrink-0 rounded-full bg-ink-300" />
      <span class="flex-1 truncate">{{ item.label }}</span>
      <span class="rounded bg-ink-100 px-1.5 py-0.5 text-[9px]">{{ item.phase }}</span>
    </div>
  </li>
</template>
