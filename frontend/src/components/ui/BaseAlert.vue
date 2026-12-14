<script setup>
import { computed, ref } from 'vue'
import { AlertTriangle, CheckCircle2, Info, X, XCircle } from '@lucide/vue'

const props = defineProps({
  tone: { type: String, default: 'info' },
  title: String,
  dismissible: Boolean,
})

const tones = {
  info: { wrap: 'bg-sky-50 border-sky-200 text-sky-900', icon: Info },
  success: { wrap: 'bg-emerald-50 border-emerald-200 text-emerald-900', icon: CheckCircle2 },
  warning: { wrap: 'bg-amber-50 border-amber-200 text-amber-900', icon: AlertTriangle },
  danger: { wrap: 'bg-red-50 border-red-200 text-red-900', icon: XCircle },
}

const style = computed(() => tones[props.tone] ?? tones.info)
const visible = ref(true)
</script>

<template>
  <div v-if="visible" class="flex items-start gap-3 rounded-lg border px-4 py-3" :class="style.wrap">
    <component :is="style.icon" :size="17" class="mt-0.5 shrink-0" />
    <div class="min-w-0 flex-1 text-sm">
      <p v-if="title" class="font-medium">{{ title }}</p>
      <div class="text-sm leading-relaxed"><slot /></div>
    </div>
    <button v-if="dismissible" type="button" class="opacity-60 hover:opacity-100" @click="visible = false">
      <X :size="15" />
    </button>
  </div>
</template>
