<script setup>
import { onBeforeUnmount, onMounted } from 'vue'
import { X } from '@lucide/vue'

const props = defineProps({
  modelValue: Boolean,
  title: String,
  width: { type: String, default: 'w-[420px]' },
})
const emit = defineEmits(['update:modelValue'])
const close = () => emit('update:modelValue', false)
const onKey = (event) => { if (event.key === 'Escape') close() }
onMounted(() => document.addEventListener('keydown', onKey))
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
</script>

<template>
  <Teleport to="body">
    <div v-if="modelValue" class="fixed inset-0 z-50">
      <div class="absolute inset-0 bg-ink-900/40" @click="close" />
      <div :class="['absolute inset-y-0 right-0 flex w-full flex-col bg-white shadow-pop', width]" role="dialog" aria-modal="true">
        <div class="flex items-center justify-between border-b border-ink-100 px-5 py-4">
          <h3 class="text-base font-semibold text-ink-900">{{ title }}</h3>
          <button type="button" class="rounded-md p-1 text-ink-400 hover:bg-ink-100" @click="close"><X :size="18" /></button>
        </div>
        <div class="flex-1 overflow-y-auto px-5 py-4"><slot /></div>
        <div v-if="$slots.footer" class="border-t border-ink-100 bg-ink-50/60 px-5 py-3"><slot name="footer" /></div>
      </div>
    </div>
  </Teleport>
</template>
