<script setup>
import BaseModal from './BaseModal.vue'
import BaseButton from './BaseButton.vue'

defineProps({
  modelValue: Boolean,
  title: { type: String, default: 'Are you sure?' },
  message: String,
  confirmLabel: { type: String, default: 'Confirm' },
  loading: Boolean,
})
const emit = defineEmits(['update:modelValue', 'confirm'])
</script>

<template>
  <BaseModal :model-value="modelValue" :title="title" width="max-w-md" @update:model-value="emit('update:modelValue', $event)">
    <p class="text-sm text-ink-600">{{ message }}</p>
    <template #footer>
      <BaseButton variant="secondary" @click="emit('update:modelValue', false)">Cancel</BaseButton>
      <BaseButton variant="danger" :loading="loading" @click="emit('confirm')">{{ confirmLabel }}</BaseButton>
    </template>
  </BaseModal>
</template>
