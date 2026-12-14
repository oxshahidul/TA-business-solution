<script setup>
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from '@lucide/vue'

const props = defineProps({
  page: { type: Number, default: 1 },
  perPage: { type: Number, default: 10 },
  total: { type: Number, default: 0 },
})
const emit = defineEmits(['update:page', 'update:perPage'])

const pages = computed(() => Math.max(1, Math.ceil(props.total / props.perPage)))
const from = computed(() => (props.total ? (props.page - 1) * props.perPage + 1 : 0))
const to = computed(() => Math.min(props.page * props.perPage, props.total))

function go(value) {
  if (value < 1 || value > pages.value) return
  emit('update:page', value)
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 px-4 py-3">
    <div class="flex items-center gap-2 text-xs text-ink-500">
      <span>Showing {{ from }}–{{ to }} of {{ total }}</span>
      <select
        :value="perPage"
        class="rounded-md border border-ink-200 bg-white py-1 pl-2 pr-6 text-xs focus-ring"
        @change="emit('update:perPage', Number($event.target.value)); emit('update:page', 1)"
      >
        <option v-for="n in [10, 20, 50, 100]" :key="n" :value="n">{{ n }} / page</option>
      </select>
    </div>
    <div class="flex items-center gap-1">
      <button
        type="button"
        class="rounded-md border border-ink-200 p-1.5 text-ink-500 hover:bg-ink-50 disabled:opacity-40"
        :disabled="page <= 1"
        @click="go(page - 1)"
      >
        <ChevronLeft :size="15" />
      </button>
      <span class="px-2 text-xs text-ink-600">Page {{ page }} of {{ pages }}</span>
      <button
        type="button"
        class="rounded-md border border-ink-200 p-1.5 text-ink-500 hover:bg-ink-50 disabled:opacity-40"
        :disabled="page >= pages"
        @click="go(page + 1)"
      >
        <ChevronRight :size="15" />
      </button>
    </div>
  </div>
</template>
