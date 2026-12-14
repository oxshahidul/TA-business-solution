<script setup>
import { computed } from 'vue'
import { ImagePlus } from '@lucide/vue'
import BaseInput from '../ui/BaseInput.vue'
import BaseSelect from '../ui/BaseSelect.vue'

const props = defineProps({
  fields: { type: Array, default: () => [] },
  modelValue: { type: Object, default: () => ({}) },
  options: { type: Object, default: () => ({}) },
  errors: { type: Object, default: () => ({}) },
  columns: { type: Number, default: 2 },
})
const emit = defineEmits(['update:modelValue', 'file'])

const gridStyle = computed(() => ({ gridTemplateColumns: `repeat(${props.columns}, minmax(0, 1fr))` }))

function optionsFor(field) {
  if (field.options) return field.options
  return props.options[field.source] ?? []
}

function update(field, value) {
  props.modelValue[field.key] = value
  emit('update:modelValue', { ...props.modelValue })
}
</script>

<template>
  <div class="grid gap-4" :style="gridStyle">
    <template v-for="field in fields" :key="field.key">
      <BaseInput
        v-if="['text', 'email', 'number'].includes(field.type ?? 'text')"
        :model-value="modelValue[field.key] ?? (field.default ?? '')"
        :label="field.label"
        :type="field.type ?? 'text'"
        :required="field.required"
        :error="errors[field.key]"
        :hint="field.hint"
        @update:model-value="update(field, $event)"
      />

      <BaseSelect
        v-else-if="field.type === 'select'"
        :model-value="modelValue[field.key] ?? null"
        :options="optionsFor(field)"
        :label="field.label"
        :required="field.required"
        :error="errors[field.key]"
        @update:model-value="update(field, $event)"
      />

      <div v-else-if="field.type === 'textarea'" class="min-w-full">
        <label class="mb-1.5 block text-xs font-medium text-ink-700">
          {{ field.label }} <span v-if="field.required" class="text-red-500">*</span>
        </label>
        <textarea
          rows="3"
          class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring"
          :value="modelValue[field.key] ?? ''"
          @input="update(field, $event.target.value)"
        />
        <p v-if="errors[field.key]" class="mt-1 text-xs text-red-600">{{ errors[field.key] }}</p>
      </div>

      <label v-else-if="field.type === 'checkbox'" class="flex items-end gap-2 pb-2 text-xs text-ink-700">
        <input
          type="checkbox"
          class="h-4 w-4 rounded border-ink-300 text-primary-600"
          :checked="Boolean(modelValue[field.key])"
          @change="update(field, $event.target.checked)"
        />
        {{ field.label }}
      </label>

      <div v-else-if="field.type === 'file'" class="min-w-full">
        <label class="mb-1.5 block text-xs font-medium text-ink-700">{{ field.label }}</label>
        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink-300 px-4 py-3 text-xs text-ink-500 hover:border-primary-400 hover:bg-primary-50/40">
          <ImagePlus :size="18" class="text-primary-500" />
          <span>{{ modelValue.image_name || 'Choose an image (JPG/PNG, max 2MB)' }}</span>
          <input type="file" class="hidden" accept="image/*" @change="emit('file', $event.target.files[0])" />
        </label>
      </div>
    </template>
  </div>
</template>
