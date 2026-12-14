<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Download, Printer, RefreshCw } from '@lucide/vue'
import AppShell from '../../components/layout/AppShell.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import { reportsApi } from '../../api/reports'
import { adminApi } from '../../api/admin'

const props = defineProps({ type: { type: String, required: true } })

const TITLES = {
  'warehouse-transfers': 'Warehouse Transfer Statement',
  'customer-ledger': 'Customer Ledger Statement',
  'stock-statement': 'Stock Statement',
  'stock-valuation': 'Stock Valuation',
  'sales-statement': 'Sales Statement',
  'product-wise-sales': 'Product Wise Sales Statement',
  'profit-statement': 'Profit Statement',
  'customer-dues': 'Customer Dues Statement',
  'courier-dues': 'Courier Dues Statement',
  'purchase-statement': 'Purchase Statement',
}

const title = computed(() => TITLES[props.type] || 'Report')
const loading = ref(false)
const data = ref({ rows: [], summary: null })

const filters = ref({
  from_date: '',
  to_date: '',
  warehouse_id: null,
  customer_id: null,
  courier_id: null,
  product_id: null,
})

const warehouses = ref([])
const customers = ref([])
const couriers = ref([])
const products = ref([])

async function loadLookups() {
  const [w, c, cr, p] = await Promise.all([
    adminApi.list('warehouses', { per_page: 100 }),
    adminApi.list('customers', { per_page: 100 }),
    adminApi.list('couriers', { per_page: 100 }),
    adminApi.list('products', { per_page: 100 }),
  ])
  warehouses.value = (w.data.data.data || w.data.data).map((x) => ({ value: x.id, label: x.name }))
  customers.value = (c.data.data.data || c.data.data).map((x) => ({ value: x.id, label: x.name }))
  couriers.value = (cr.data.data.data || cr.data.data).map((x) => ({ value: x.id, label: x.name }))
  products.value = (p.data.data.data || p.data.data).map((x) => ({ value: x.id, label: `${x.name} (${x.code})` }))
}

async function load() {
  loading.value = true
  try {
    const params = Object.fromEntries(Object.entries(filters.value).filter(([, v]) => v !== null && v !== ''))
    const res = await reportsApi.fetch(props.type, params)
    data.value = res.data.data
  } finally {
    loading.value = false
  }
}

function exportCsv() {
  const rows = data.value.rows || []
  if (!rows.length) return
  const keys = Object.keys(rows[0]).filter((k) => typeof rows[0][k] !== 'object' || rows[0][k] === null)
  const csv = [keys.join(','), ...rows.map((r) => keys.map((k) => `"${String(r[k] ?? '').replace(/"/g, '""')}"`).join(','))].join('\n')
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `${props.type}.csv`
  a.click()
  URL.revokeObjectURL(url)
}

watch(() => props.type, load)
onMounted(async () => { await loadLookups(); await load() })
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <div>
          <h1 class="text-xl font-semibold text-ink-900">{{ title }}</h1>
          <p class="text-xs text-ink-500">Real-time financial and inventory reporting</p>
        </div>
        <div class="flex gap-2">
          <BaseButton variant="secondary" @click="load"><RefreshCw :size="14" /> Refresh</BaseButton>
          <BaseButton variant="secondary" @click="exportCsv"><Download :size="14" /> Export Excel/CSV</BaseButton>
          <BaseButton @click="window.print()"><Printer :size="14" /> Print / PDF</BaseButton>
        </div>
      </div>

      <BaseCard class="no-print">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <BaseDatePicker v-model="filters.from_date" label="From Date" />
          <BaseDatePicker v-model="filters.to_date" label="To Date" />
          <BaseSelect v-model="filters.warehouse_id" label="Warehouse" :options="warehouses" clearable />
          <BaseSelect v-if="['customer-ledger', 'sales-statement', 'product-wise-sales', 'profit-statement', 'customer-dues'].includes(type)" v-model="filters.customer_id" label="Customer" :options="customers" clearable />
          <BaseSelect v-if="type === 'courier-dues'" v-model="filters.courier_id" label="Courier" :options="couriers" clearable />
          <BaseSelect v-if="['warehouse-transfers', 'stock-statement', 'stock-valuation', 'product-wise-sales'].includes(type)" v-model="filters.product_id" label="Product" :options="products" clearable />
        </div>
        <div class="mt-3 flex justify-end">
          <BaseButton size="sm" @click="load">Apply Filters</BaseButton>
        </div>
      </BaseCard>

      <BaseCard v-if="data.summary">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <div v-for="(val, key) in data.summary" :key="key" class="rounded-lg border border-ink-100 bg-ink-50/50 p-3">
            <p class="text-xs uppercase text-ink-500">{{ key.replace(/_/g, ' ') }}</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">{{ Number(val || 0).toLocaleString() }}</p>
          </div>
        </div>
      </BaseCard>

      <BaseCard v-if="data.rows && data.rows.length">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-ink-200 text-xs text-ink-500">
              <tr>
                <th v-for="col in Object.keys(data.rows[0]).filter((k) => typeof data.rows[0][k] !== 'object' || data.rows[0][k] === null).slice(0, 8)" :key="col" class="py-2 pr-3 capitalize">
                  {{ col.replace(/_/g, ' ') }}
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
              <tr v-for="(row, idx) in data.rows" :key="idx">
                <td v-for="col in Object.keys(data.rows[0]).filter((k) => typeof data.rows[0][k] !== 'object' || data.rows[0][k] === null).slice(0, 8)" :key="col" class="py-2 pr-3">
                  {{ row[col] ?? '-' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
      <BaseCard v-else-if="!loading && !data.summary">
        <p class="py-6 text-center text-sm text-ink-500">No records found for the selected filters.</p>
      </BaseCard>
    </div>
  </AppShell>
</template>
