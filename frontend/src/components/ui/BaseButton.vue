<script setup>
import { computed } from 'vue'

const props = defineProps({
  variant: { type: String, default: 'primary' },
  size: { type: String, default: 'md' },
  type: { type: String, default: 'button' },
  loading: Boolean,
  disabled: Boolean,
  block: Boolean,
})

const variants = {
  primary: 'bg-primary-600 text-white hover:bg-primary-700 border-primary-600',
  secondary: 'bg-white text-ink-700 border-ink-200 hover:bg-ink-50',
  ghost: 'bg-transparent text-ink-600 border-transparent hover:bg-ink-100',
  danger: 'bg-red-600 text-white border-red-600 hover:bg-red-700',
  subtle: 'bg-primary-50 text-primary-700 border-primary-100 hover:bg-primary-100',
}

const sizes = {
  sm: 'px-2.5 py-1.5 text-xs rounded-md gap-1.5',
  md: 'px-3.5 py-2 text-sm rounded-lg gap-2',
  lg: 'px-5 py-2.5 text-sm rounded-lg gap-2',
}

const classes = computed(() => [
  'inline-flex items-center justify-center font-medium border transition-colors disabled:opacity-50 disabled:cursor-not-allowed focus-ring',
  variants[props.variant] ?? variants.primary,
  sizes[props.size] ?? sizes.md,
  props.block ? 'w-full' : '',
])
</script>

<template>
  <button :type="type" :disabled="disabled || loading" :class="classes">
    <span v-if="loading" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent" />
    <slot />
  </button>
</template>
