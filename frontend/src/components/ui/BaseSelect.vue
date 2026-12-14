<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useId } from 'vue'
import { Check, ChevronDown, Search } from '@lucide/vue'

const props = defineProps({
  modelValue: { type: [String, Number, null], default: null },
  options: { type: Array, default: () => [] },
  label: String,
  placeholder: { type: String, default: 'Select…' },
  searchable: { type: Boolean, default: true },
  error: String,
  required: Boolean,
  disabled: Boolean,
})

const emit = defineEmits(['update:modelValue'])
const id = useId()
const root = ref(null)
const open = ref(false)
const query = ref('')

const selected = computed(() => props.options.find((o) => o.value === props.modelValue))
const filtered = computed(() => {
  if (!query.value) return props.options
  const needle = query.value.toLowerCase()
  return props.options.filter((o) => String(o.label).toLowerCase().includes(needle))
})

function toggle() {
  if (props.disabled) return
  open.value = !open.value
  if (open.value) query.value = ''
}

function choose(option) {
  emit('update:modelValue', option.value)
  open.value = false
}

function onOutside(event) {
  if (root.value && !root.value.contains(event.target)) open.value = false
}

onMounted(() => document.addEventListener('click', onOutside))
onBeforeUnmount(() => document.removeEventListener('click', onOutside))
</script>

<template>
  <div ref="root" class="relative">
    <label v-if="label" :for="id" class="mb-1.5 block text-xs font-medium text-ink-700">
      {{ label }} <span v-if="required" class="text-red-500">*</span>
    </label>
    <button
      :id="id"
      type="button"
      :disabled="disabled"
      class="flex w-full items-center justify-between rounded-lg border bg-white px-3 py-2 text-left text-sm transition-colors focus-ring disabled:bg-ink-50"
      :class="[error ? 'border-red-400' : 'border-ink-200', open ? 'border-primary-500' : '']"
      @click="toggle"
    >
      <span :class="selected ? 'text-ink-800' : 'text-ink-400'">
        {{ selected?.label ?? placeholder }}
      </span>
      <ChevronDown :size="15" class="text-ink-400 transition-transform" :class="open ? 'rotate-180' : ''" />
    </button>

    <div
      v-if="open"
      class="absolute z-30 mt-1 w-full overflow-hidden rounded-lg border border-ink-200 bg-white shadow-pop"
    >
      <div v-if="searchable" class="flex items-center gap-2 border-b border-ink-100 px-3 py-2">
        <Search :size="14" class="text-ink-400" />
        <input
          v-model="query"
          type="text"
          placeholder="Search…"
          class="w-full bg-transparent text-sm outline-none placeholder:text-ink-400"
        />
      </div>
      <ul class="max-h-56 overflow-auto py-1">
        <li v-for="option in filtered" :key="option.value">
          <button
            type="button"
            class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-ink-50"
            :class="option.value === modelValue ? 'bg-primary-50 text-primary-700' : 'text-ink-700'"
            @click="choose(option)"
          >
            <span>{{ option.label }}</span>
            <Check v-if="option.value === modelValue" :size="14" />
          </button>
        </li>
        <li v-if="!filtered.length" class="px-3 py-4 text-center text-xs text-ink-400">No matches found</li>
      </ul>
    </div>

    <p v-if="error" class="mt-1 text-xs text-red-600">{{ error }}</p>
  </div>
</template>
