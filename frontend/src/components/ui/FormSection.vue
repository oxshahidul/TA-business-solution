<script setup>
defineProps({
  title: String,
  description: String,
  columns: { type: Number, default: 2 },
})
</script>

<template>
  <section class="rounded-xl border border-ink-200 bg-white">
    <div v-if="title" class="border-b border-ink-100 px-5 py-3.5">
      <h3 class="text-sm font-semibold text-ink-900">{{ title }}</h3>
      <p v-if="description" class="mt-0.5 text-xs text-ink-500">{{ description }}</p>
    </div>
    <div class="grid gap-4 p-5" :style="{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }">
      <slot />
    </div>
  </section>
</template>
