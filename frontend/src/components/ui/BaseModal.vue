<script setup>
import { onBeforeUnmount, onMounted } from 'vue'
import { X } from '@lucide/vue'

const props = defineProps({
  modelValue: Boolean,
  title: String,
  subtitle: String,
  width: { type: String, default: 'max-w-lg' },
})
const emit = defineEmits(['update:modelValue'])

function close() { emit('update:modelValue', false) }
function onKey(event) { if (event.key === 'Escape') close() }

onMounted(() => document.addEventListener('keydown', onKey))
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
</script>

<template>
  <Teleport to="body">
    <div v-if="modelValue" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-ink-900/40 backdrop-blur-[2px]" @click="close" />
      <div :class="['relative z-10 w-full overflow-hidden rounded-xl bg-white shadow-pop', width]" role="dialog" aria-modal="true">
        <div v-if="title" class="flex items-start justify-between border-b border-ink-100 px-5 py-4">
          <div>
            <h3 class="text-base font-semibold text-ink-900">{{ title }}</h3>
            <p v-if="subtitle" class="mt-0.5 text-xs text-ink-500">{{ subtitle }}</p>
          </div>
          <button type="button" class="rounded-md p-1 text-ink-400 hover:bg-ink-100 hover:text-ink-700" @click="close">
            <X :size="18" />
          </button>
        </div>
        <div class="max-h-[70vh] overflow-y-auto px-5 py-4"><slot /></div>
        <div v-if="$slots.footer" class="flex items-center justify-end gap-2 border-t border-ink-100 bg-ink-50/60 px-5 py-3">
          <slot name="footer" />
        </div>
      </div>
    </div>
  </Teleport>
</template>
