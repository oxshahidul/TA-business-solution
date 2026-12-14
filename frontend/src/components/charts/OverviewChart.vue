<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Chart from 'chart.js/auto'

const props = defineProps({
  series: { type: Array, default: () => [] },
  color: { type: String, default: '#2450bd' },
  label: { type: String, default: 'Total' },
})

const canvas = ref(null)
let chart = null

function render() {
  if (!canvas.value) return
  chart?.destroy()
  chart = new Chart(canvas.value, {
    type: 'line',
    data: {
      labels: props.series.map((point) => point.date),
      datasets: [{
        label: props.label,
        data: props.series.map((point) => Number(point.total)),
        borderColor: props.color,
        backgroundColor: `${props.color}1a`,
        borderWidth: 2,
        pointRadius: 0,
        pointHoverRadius: 4,
        tension: 0.35,
        fill: true,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { intersect: false, mode: 'index' },
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 10 }, maxTicksLimit: 8 } },
        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { color: '#94a3b8', font: { size: 10 } } },
      },
    },
  })
}

onMounted(render)
watch(() => props.series, render, { deep: true })
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
  <div class="h-52">
    <canvas ref="canvas" />
  </div>
</template>
