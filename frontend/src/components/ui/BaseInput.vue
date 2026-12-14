<script setup>
import { computed, useId } from 'vue'

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  label: String,
  type: { type: String, default: 'text' },
  placeholder: String,
  hint: String,
  error: String,
  required: Boolean,
  disabled: Boolean,
  prefix: String,
  suffix: String,
})

const emit = defineEmits(['update:modelValue', 'blur'])
const id = useId()

const inputClass = computed(() => [
  'w-full rounded-lg border bg-white px-3 py-2 text-sm text-ink-800 placeholder:text-ink-400 transition-colors focus-ring disabled:bg-ink-50 disabled:text-ink-400',
  props.error ? 'border-red-400' : 'border-ink-200',
])
</script>

<template>
  <div>
    <label v-if="label" :for="id" class="mb-1.5 block text-xs font-medium text-ink-700">
      {{ label }} <span v-if="required" class="text-red-500">*</span>
    </label>
    <div class="relative">
      <span v-if="prefix" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs text-ink-400">
        {{ prefix }}
      </span>
      <input
        :id="id"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :class="[inputClass, prefix ? 'pl-8' : '', suffix ? 'pr-10' : '']"
        @input="emit('update:modelValue', $event.target.value)"
        @blur="emit('blur', $event)"
      />
      <span v-if="suffix" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-ink-400">
        {{ suffix }}
      </span>
    </div>
    <p v-if="error" class="mt-1 text-xs text-red-600">{{ error }}</p>
    <p v-else-if="hint" class="mt-1 text-xs text-ink-500">{{ hint }}</p>
  </div>
</template>
