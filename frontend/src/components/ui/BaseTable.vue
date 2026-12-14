<script setup>
import { computed, ref, watch } from 'vue'
import { ArrowDown, ArrowUp, ChevronsUpDown, Search } from '@lucide/vue'
import BasePagination from './BasePagination.vue'

const props = defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, default: () => [] },
  loading: Boolean,
  searchable: { type: Boolean, default: true },
  searchPlaceholder: { type: String, default: 'Search…' },
  emptyText: { type: String, default: 'No records found.' },
  rowKey: { type: String, default: 'id' },
  dense: Boolean,
})
const emit = defineEmits(['row-click'])

const query = ref('')
const sortKey = ref(null)
const sortDir = ref('asc')
const page = ref(1)
const perPage = ref(10)

const filtered = computed(() => {
  let result = [...props.rows]

  if (query.value) {
    const needle = query.value.toLowerCase()
    result = result.filter((row) =>
      props.columns.some((column) => String(row[column.key] ?? '').toLowerCase().includes(needle)),
    )
  }

  if (sortKey.value) {
    result.sort((a, b) => {
      const left = a[sortKey.value] ?? ''
      const right = b[sortKey.value] ?? ''
      const comparison = String(left).localeCompare(String(right), undefined, { numeric: true })
      return sortDir.value === 'asc' ? comparison : -comparison
    })
  }

  return result
})

const paged = computed(() => filtered.value.slice((page.value - 1) * perPage.value, page.value * perPage.value))

watch([query, perPage], () => { page.value = 1 })

function sortBy(column) {
  if (!column.sortable) return
  if (sortKey.value === column.key) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortKey.value = column.key
    sortDir.value = 'asc'
  }
}
</script>

<template>
  <div class="card-surface overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-100 px-4 py-3">
      <div class="flex items-center gap-2">
        <slot name="toolbar" />
      </div>
      <div v-if="searchable" class="relative w-full max-w-xs">
        <Search :size="14" class="absolute inset-y-0 left-3 my-auto text-ink-400" />
        <input
          v-model="query"
          type="search"
          :placeholder="searchPlaceholder"
          class="w-full rounded-lg border border-ink-200 py-1.5 pl-8 pr-3 text-xs focus-ring"
        />
      </div>
    </div>

    <div v-if="loading" class="grid min-h-40 place-items-center">
      <div class="flex flex-col items-center gap-2 text-ink-400">
        <span class="h-6 w-6 animate-spin rounded-full border-2 border-primary-200 border-t-primary-600" />
        <span class="text-xs">Loading…</span>
      </div>
    </div>

    <template v-else>
      <div v-if="paged.length" class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-ink-100 bg-ink-50/70 text-[11px] uppercase tracking-wide text-ink-500">
              <th
                v-for="column in columns"
                :key="column.key"
                class="whitespace-nowrap px-4 font-medium"
                :class="[
                  column.align === 'right' ? 'text-right' : column.align === 'center' ? 'text-center' : 'text-left',
                  column.width ? `w-[${column.width}]` : '',
                ]"
              >
                <button
                  type="button"
                  class="inline-flex items-center gap-1 hover:text-ink-800"
                  :class="column.sortable ? 'cursor-pointer' : 'cursor-default'"
                  @click="sortBy(column)"
                >
                  {{ column.label }}
                  <ArrowUp v-if="sortKey === column.key && sortDir === 'asc'" :size="12" />
                  <ArrowDown v-else-if="sortKey === column.key && sortDir === 'desc'" :size="12" />
                  <ChevronsUpDown v-else-if="column.sortable" :size="12" class="opacity-40" />
                </button>
              </th>
              <th v-if="$slots.actions" class="whitespace-nowrap px-4 text-right font-medium">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in paged"
              :key="row[rowKey]"
              class="border-b border-ink-50 transition-colors last:border-0 hover:bg-primary-50/40"
              :class="[dense ? 'py-1' : '', $attrs['row-click'] ? 'cursor-pointer' : '']"
              @click="emit('row-click', row)"
            >
              <td
                v-for="column in columns"
                :key="column.key"
                class="whitespace-nowrap px-4 text-ink-700"
                :class="[column.align === 'right' ? 'text-right' : column.align === 'center' ? 'text-center' : 'text-left', dense ? 'py-2' : 'py-3']"
              >
                <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                  {{ row[column.key] ?? '—' }}
                </slot>
              </td>
              <td v-if="$slots.actions" class="whitespace-nowrap px-4 text-right" @click.stop>
                <slot name="actions" :row="row" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="grid min-h-40 place-items-center px-4 py-10 text-center">
        <slot name="empty">
          <div class="text-ink-400">
            <p class="text-sm font-medium text-ink-600">Nothing here yet</p>
            <p class="mt-1 text-xs">{{ emptyText }}</p>
          </div>
        </slot>
      </div>

      <BasePagination
        :page="page"
        :per-page="perPage"
        :total="filtered.length"
        @update:page="page = $event"
        @update:per-page="perPage = $event"
      />
    </template>
  </div>
</template>
