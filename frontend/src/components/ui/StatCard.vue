<script setup>
defineProps({
  label: String,
  value: { type: [String, Number], default: '—' },
  icon: { type: [Object, Function], default: null },
  tone: { type: String, default: 'primary' },
  hint: String,
  loading: Boolean,
})

const toneClasses = {
  primary: 'bg-primary-50 text-primary-700',
  success: 'bg-emerald-50 text-emerald-700',
  warning: 'bg-amber-50 text-amber-700',
  danger: 'bg-red-50 text-red-700',
  info: 'bg-sky-50 text-sky-700',
}
</script>

<template>
  <div class="card-surface p-5">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="truncate text-xs font-medium text-ink-500">{{ label }}</p>
        <p v-if="loading" class="mt-2 h-7 w-24 animate-pulse rounded bg-ink-100" />
        <p v-else class="mt-1.5 truncate text-2xl font-semibold tracking-tight text-ink-900">{{ value }}</p>
        <p v-if="hint" class="mt-1 truncate text-[11px] text-ink-400">{{ hint }}</p>
      </div>
      <span v-if="icon" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg" :class="toneClasses[tone] ?? toneClasses.primary">
        <component :is="icon" :size="18" />
      </span>
    </div>
  </div>
</template>
