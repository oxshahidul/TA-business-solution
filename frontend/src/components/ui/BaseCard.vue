<script setup>
defineProps({
  title: String,
  subtitle: String,
  padded: { type: Boolean, default: true },
})
</script>

<template>
  <section class="card-surface">
    <div v-if="title || $slots.actions" class="flex items-center justify-between gap-3 border-b border-ink-100 px-5 py-4">
      <div>
        <h3 v-if="title" class="text-sm font-semibold text-ink-900">{{ title }}</h3>
        <p v-if="subtitle" class="mt-0.5 text-xs text-ink-500">{{ subtitle }}</p>
      </div>
      <slot name="actions" />
    </div>
    <div :class="padded ? 'p-5' : ''"><slot /></div>
  </section>
</template>
