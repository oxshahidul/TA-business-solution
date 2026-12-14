<script setup>
import { computed, useId } from 'vue'
import { CalendarDays } from '@lucide/vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  label: String,
  required: Boolean,
  error: String,
  max: String,
  min: String,
})
const emit = defineEmits(['update:modelValue'])
const id = useId()
const inputClass = computed(() => [
  'w-full rounded-lg border bg-white px-3 py-2 pr-9 text-sm text-ink-800 focus-ring disabled:bg-ink-50',
  props.error ? 'border-red-400' : 'border-ink-200',
])
</script>

<template>
  <div>
    <label v-if="label" :for="id" class="mb-1.5 block text-xs font-medium text-ink-700">
      {{ label }} <span v-if="required" class="text-red-500">*</span>
    </label>
    <div class="relative">
      <input
        :id="id"
        type="date"
        :value="modelValue"
        :max="max"
        :min="min"
        :class="inputClass"
        @input="emit('update:modelValue', $event.target.value)"
      />
      <CalendarDays :size="15" class="pointer-events-none absolute inset-y-0 right-3 my-auto text-ink-400" />
    </div>
    <p v-if="error" class="mt-1 text-xs text-red-600">{{ error }}</p>
  </div>
</template>
