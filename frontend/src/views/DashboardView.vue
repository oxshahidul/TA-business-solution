<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import {
  AlertTriangle,
  ArrowDownToLine,
  Boxes,
  HandCoins,
  Package,
  RefreshCw,
  ShoppingBag,
  ShoppingCart,
  Truck,
  Wallet,
  Warehouse,
} from '@lucide/vue'
import { dashboardApi } from '../api/dashboard'
import { useAuthStore } from '../stores/auth'
import { useUiStore } from '../stores/ui'
import AppShell from '../components/layout/AppShell.vue'
import BaseAlert from '../components/ui/BaseAlert.vue'
import BaseButton from '../components/ui/BaseButton.vue'
import BaseCard from '../components/ui/BaseCard.vue'
import BaseDatePicker from '../components/ui/BaseDatePicker.vue'
import BaseSelect from '../components/ui/BaseSelect.vue'
import BaseTable from '../components/ui/BaseTable.vue'
import BaseBadge from '../components/ui/BaseBadge.vue'
import OverviewChart from '../components/charts/OverviewChart.vue'
import StatCard from '../components/ui/StatCard.vue'

const auth = useAuthStore()
const ui = useUiStore()

const data = ref(null)
const warehouses = ref([])
const loading = ref(false)
const error = ref('')

const today = new Date()
const from = ref(new Date(today.getTime() - 29 * 86400000).toISOString().slice(0, 10))
const to = ref(today.toISOString().slice(0, 10))
const warehouseId = ref(null)

const kpis = computed(() => data.value?.kpis ?? {})
const warehouseOptions = computed(() => [
  { value: null, label: 'All warehouses' },
  ...warehouses.value.map((item) => ({ value: item.id, label: item.name })),
])

const money = (value) => `৳ ${Number(value ?? 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
const paymentTone = (status) => ({ paid: 'success', partial: 'warning', unpaid: 'danger' })[status] ?? 'neutral'

const saleColumns = [
  { key: 'invoice_no', label: 'Invoice', sortable: true },
  { key: 'date', label: 'Date', sortable: true },
  { key: 'customer', label: 'Customer' },
  { key: 'total', label: 'Total', align: 'right', sortable: true },
  { key: 'payment_status', label: 'Status' },
]
const purchaseColumns = [
  { key: 'reference', label: 'Ref', sortable: true },
  { key: 'date', label: 'Date', sortable: true },
  { key: 'supplier', label: 'Supplier' },
  { key: 'total', label: 'Total', align: 'right', sortable: true },
]
const transferColumns = [
  { key: 'reference_no', label: 'Reference' },
  { key: 'date', label: 'Date' },
  { key: 'from', label: 'From' },
  { key: 'to', label: 'To' },
  { key: 'status', label: 'Status' },
]
const collectionColumns = [
  { key: 'receipt_no', label: 'Receipt' },
  { key: 'date', label: 'Date' },
  { key: 'customer', label: 'Customer' },
  { key: 'amount', label: 'Amount', align: 'right' },
]

async function load() {
  if (!auth.activeTenant) return
  loading.value = true
  error.value = ''
  try {
    const [{ data: summary }, { data: lookups }] = await Promise.all([
      dashboardApi.data({ from: from.value, to: to.value, warehouse_id: warehouseId.value ?? '' }),
      warehouses.value.length ? Promise.resolve({ data: { data: warehouses.value } }) : dashboardApi.warehouses(),
    ])
    data.value = summary.data
    warehouses.value = lookups.data
  } catch (e) {
    error.value = e.message || 'Unable to load dashboard data.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => ui.tenantVersion, load)
</script>

<template>
  <AppShell>
    <div class="space-y-5">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">Dashboard</h1>
          <p class="mt-1 text-xs text-ink-500">Live business overview from your company records.</p>
        </div>
        <p v-if="data" class="text-[11px] text-ink-400">{{ data.period.from }} → {{ data.period.to }}</p>
      </div>

      <section class="card-surface p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <BaseDatePicker v-model="from" label="From date" />
          <BaseDatePicker v-model="to" label="To date" :min="from" />
          <BaseSelect v-model="warehouseId" :options="warehouseOptions" :searchable="false" label="Warehouse" />
          <div class="flex items-end">
            <BaseButton variant="secondary" class="w-full" :loading="loading" @click="load">
              <RefreshCw :size="15" /> Refresh
            </BaseButton>
          </div>
        </div>
      </section>

      <BaseAlert v-if="error" tone="danger" title="Could not load dashboard">{{ error }}</BaseAlert>
      <BaseAlert v-else-if="!auth.activeTenant && !loading" tone="info" title="No company selected">
        Select a company from the top bar to see live data.
      </BaseAlert>

      <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total Sales" :value="money(kpis.total_sales)" :icon="ShoppingCart" tone="primary" hint="Selected period" :loading="loading" />
        <StatCard label="Total Purchase" :value="money(kpis.total_purchase)" :icon="ShoppingBag" tone="info" hint="Selected period" :loading="loading" />
        <StatCard label="Customer Due" :value="money(kpis.customer_due)" :icon="HandCoins" tone="warning" hint="Outstanding receivables" :loading="loading" />
        <StatCard label="Courier Due" :value="money(kpis.courier_due)" :icon="Truck" tone="danger" hint="COD not yet settled" :loading="loading" />
        <StatCard label="Total Products" :value="kpis.total_products ?? '—'" :icon="Package" tone="primary" :loading="loading" />
        <StatCard label="Total Warehouses" :value="kpis.total_warehouses ?? '—'" :icon="Warehouse" tone="info" :loading="loading" />
        <StatCard label="Total Stock Value" :value="money(kpis.total_stock_value)" :icon="Wallet" tone="success" hint="Weighted average cost" :loading="loading" />
        <StatCard label="Low Stock Items" :value="data?.low_stock?.length ?? '—'" :icon="AlertTriangle" tone="warning" hint="At or below reorder level" :loading="loading" />
      </section>

      <section class="grid gap-4 xl:grid-cols-2">
        <BaseCard title="Sales overview" subtitle="Daily sales for the selected period">
          <OverviewChart :series="data?.charts?.sales ?? []" label="Sales" color="#2450bd" />
        </BaseCard>
        <BaseCard title="Purchase overview" subtitle="Daily purchases for the selected period">
          <OverviewChart :series="data?.charts?.purchases ?? []" label="Purchases" color="#0f9d76" />
        </BaseCard>
      </section>

      <section class="grid gap-4 xl:grid-cols-2">
        <BaseCard title="Recent sales" :padded="false">
          <template #actions><BaseBadge tone="primary">{{ data?.recent_sales?.length ?? 0 }}</BaseBadge></template>
          <BaseTable :columns="saleColumns" :rows="data?.recent_sales ?? []" :loading="loading" :searchable="false" dense empty-text="No sales recorded yet.">
            <template #cell-total="{ value }"><span class="font-medium text-ink-900">{{ money(value) }}</span></template>
            <template #cell-payment_status="{ value }"><BaseBadge :tone="paymentTone(value)" dot>{{ value }}</BaseBadge></template>
          </BaseTable>
        </BaseCard>

        <BaseCard title="Recent purchases" :padded="false">
          <BaseTable :columns="purchaseColumns" :rows="data?.recent_purchases ?? []" :loading="loading" :searchable="false" dense empty-text="No purchases recorded yet.">
            <template #cell-total="{ value }"><span class="font-medium text-ink-900">{{ money(value) }}</span></template>
          </BaseTable>
        </BaseCard>
      </section>

      <section class="grid gap-4 xl:grid-cols-3">
        <BaseCard title="Low stock alerts" :padded="false">
          <div v-if="data?.low_stock?.length" class="divide-y divide-ink-50">
            <div v-for="item in data.low_stock" :key="`${item.product}-${item.warehouse}`" class="flex items-center justify-between gap-3 px-5 py-3">
              <div class="min-w-0">
                <p class="truncate text-sm font-medium text-ink-800">{{ item.product }}</p>
                <p class="truncate text-[11px] text-ink-400">{{ item.warehouse }} · reorder at {{ item.reorder_level }}</p>
              </div>
              <BaseBadge tone="danger">{{ item.quantity }}</BaseBadge>
            </div>
          </div>
          <p v-else class="px-5 py-8 text-center text-xs text-ink-400">All stock levels are healthy.</p>
        </BaseCard>

        <BaseCard title="Recent warehouse transfers" :padded="false">
          <BaseTable :columns="transferColumns" :rows="data?.recent_transfers ?? []" :loading="loading" :searchable="false" dense empty-text="No transfers yet.">
            <template #cell-status="{ value }"><BaseBadge :tone="value === 'completed' ? 'success' : 'neutral'" dot>{{ value }}</BaseBadge></template>
          </BaseTable>
        </BaseCard>

        <BaseCard title="Recent due collections" :padded="false">
          <BaseTable :columns="collectionColumns" :rows="data?.recent_collections ?? []" :loading="loading" :searchable="false" dense empty-text="No collections yet.">
            <template #cell-amount="{ value }"><span class="font-medium text-emerald-700">{{ money(value) }}</span></template>
          </BaseTable>
        </BaseCard>
      </section>

      <p class="flex items-center gap-2 text-[11px] text-ink-400">
        <Boxes :size="13" /> All figures are calculated from posted transactions in this company's database records.
      </p>
    </div>
  </AppShell>
</template>
