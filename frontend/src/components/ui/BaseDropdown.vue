<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

defineProps({
  items: { type: Array, default: () => [] },
  align: { type: String, default: 'right' },
})
const emit = defineEmits(['select'])
const root = ref(null)
const open = ref(false)
const onOutside = (event) => { if (root.value && !root.value.contains(event.target)) open.value = false }
onMounted(() => document.addEventListener('click', onOutside))
onBeforeUnmount(() => document.removeEventListener('click', onOutside))
</script>

<template>
  <div ref="root" class="relative">
    <button type="button" @click="open = !open"><slot name="trigger" /></button>
    <div
      v-if="open"
      class="absolute z-30 mt-2 min-w-44 overflow-hidden rounded-lg border border-ink-200 bg-white py-1 shadow-pop"
      :class="align === 'right' ? 'right-0' : 'left-0'"
    >
      <button
        v-for="item in items"
        :key="item.label"
        type="button"
        class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-ink-700 hover:bg-ink-50"
        :class="item.danger ? 'text-red-600 hover:bg-red-50' : ''"
        @click="open = false; emit('select', item)"
      >
        <component :is="item.icon" v-if="item.icon" :size="15" />
        {{ item.label }}
      </button>
    </div>
  </div>
</template>
