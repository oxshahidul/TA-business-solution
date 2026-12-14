<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Plus, Trash2, Truck, Warehouse as WarehouseIcon } from '@lucide/vue'
import { inventoryApi } from '../../api/inventory'
import { adminApi } from '../../api/admin'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseModal from '../../components/ui/BaseModal.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseTable from '../../components/ui/BaseTable.vue'

const props = defineProps({ mode: { type: String, default: 'list' } })
const ui = useUiStore()

const warehouses = ref([])
const products = ref([])
const balances = ref([])
const rows = ref([])
const transferDetail = ref(null)
const selectedTransferId = ref(null)
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')
const openingModal = ref(false)
const opening = ref({ date: new Date().toISOString().slice(0, 10) })

const today = new Date().toISOString().slice(0, 10)
const transfer = ref({ transfer_date: today, source_warehouse_id: null, destination_warehouse_id: null, remarks: '', items: [] })

const warehouseOptions = computed(() => warehouses.value.map((w) => ({ value: w.id, label: w.name })))
const productOptions = computed(() => products.value.map((p) => ({ value: p.id, label: `${p.code} — ${p.name}` })))

const listColumns = [
  { key: 'reference_no', label: 'Reference', sortable: true },
  { key: 'transfer_date', label: 'Date', sortable: true },
  { key: 'source', label: 'Source warehouse' },
  { key: 'destination', label: 'Destination' },
  { key: 'total_products', label: 'Products', align: 'right' },
  { key: 'total_quantity', label: 'Quantity', align: 'right' },
  { key: 'status', label: 'Status' },
]
const grnColumns = [
  { key: 'reference_no', label: 'Reference' },
  { key: 'date', label: 'Date' },
  { key: 'source', label: 'From' },
  { key: 'destination', label: 'Received at' },
  { key: 'total_products', label: 'Products', align: 'right' },
  { key: 'total_quantity', label: 'Quantity', align: 'right' },
]
const detailColumns = [
  { key: 'product', label: 'Product' },
  { key: 'quantity', label: 'Quantity', align: 'right' },
  { key: 'unit', label: 'Unit' },
  { key: 'unit_cost', label: 'Unit cost', align: 'right' },
]

function stockAt(productId, warehouseId) {
  const match = balances.value.find((b) => b.product_id === productId && b.warehouse_id === warehouseId)
  return match ? Number(match.quantity).toLocaleString() : '0'
}

async function loadCommon() {
  const [wh, pr, bal] = await Promise.all([
    adminApi.list('warehouses', { per_page: 500, is_active: 1 }),
    adminApi.list('products', { per_page: 500, is_active: 1 }),
    inventoryApi.balances({ per_page: 500 }),
  ])
  warehouses.value = wh.data.data.data
  products.value = pr.data.data.data
  balances.value = bal.data.data.data
}

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    await loadCommon()
    if (props.mode === 'list') {
      const response = await inventoryApi.transfers({ per_page: 50 })
      rows.value = response.data.data.data.map((row) => ({
        ...row,
        transfer_date: row.transfer_date?.slice(0, 10),
        source: row.source_warehouse?.name,
        destination: row.destination_warehouse?.name,
      }))
    } else if (props.mode === 'grn') {
      const response = await inventoryApi.grn({ per_page: 50 })
      rows.value = response.data.data.data
    } else if (props.mode === 'details') {
      const list = await inventoryApi.transfers({ per_page: 100 })
      rows.value = list.data.data.data
      if (selectedTransferId.value) {
        const response = await inventoryApi.transfer(selectedTransferId.value)
        transferDetail.value = response.data.data
      }
    }
  } catch (e) {
    error.value = e.message || 'Unable to load inventory data.'
  } finally {
    loading.value = false
  }
}

function addRow() {
  transfer.value.items.push({ product_id: null, quantity: 1, unit_id: null })
}

function removeRow(index) {
  transfer.value.items.splice(index, 1)
}

async function submitTransfer() {
  saving.value = true
  error.value = ''
  success.value = ''
  try {
    await inventoryApi.createTransfer({
      transfer_date: transfer.value.transfer_date,
      source_warehouse_id: transfer.value.source_warehouse_id,
      destination_warehouse_id: transfer.value.destination_warehouse_id,
      remarks: transfer.value.remarks,
      items: transfer.value.items.map((item) => ({
        product_id: item.product_id,
        quantity: String(item.quantity),
        unit_id: item.unit_id,
      })),
    })
    success.value = 'Warehouse transfer completed. Source stock decreased and destination stock increased.'
    transfer.value.items = []
    transfer.value.remarks = ''
    await loadCommon()
  } catch (e) {
    error.value = e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Unable to complete transfer.')
  } finally {
    saving.value = false
  }
}

async function saveOpening() {
  saving.value = true
  error.value = ''
  try {
    await inventoryApi.openingStock({
      warehouse_id: opening.value.warehouse_id,
      product_id: opening.value.product_id,
      quantity: String(opening.value.quantity),
      unit_cost: String(opening.value.unit_cost),
      date: opening.value.date,
      reference: opening.value.reference,
    })
    openingModal.value = false
    opening.value = { date: today }
    success.value = 'Opening stock recorded with a balanced accounting entry.'
    await loadCommon()
  } catch (e) {
    error.value = e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Unable to record opening stock.')
  } finally {
    saving.value = false
  }
}

const titles = {
  add: 'Add Warehouse Transfer',
  list: 'Warehouse Transfer List',
  details: 'Warehouse Transfer Details',
  grn: 'GRN Statement',
}
const title = computed(() => titles[props.mode] ?? 'Warehouse Transfer')

onMounted(loadData)
watch(() => ui.tenantVersion, loadData)
watch(() => props.mode, loadData)
watch(selectedTransferId, (id) => { if (id && props.mode === 'details') loadData() })
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">{{ title }}</h1>
          <p class="mt-1 text-xs text-ink-500">Transfers move stock between warehouses without creating revenue or profit.</p>
        </div>
        <BaseButton v-if="mode === 'list'" variant="secondary" @click="openingModal = true">
          <WarehouseIcon :size="15" /> Set Opening Stock
        </BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success" dismissible>{{ success }}</BaseAlert>

      <!-- Add transfer -->
      <template v-if="mode === 'add'">
        <BaseCard title="Transfer information" subtitle="Reference number is generated when you save">
          <div class="grid gap-4 sm:grid-cols-2">
            <BaseDatePicker v-model="transfer.transfer_date" label="Transfer date" required />
            <div>
              <label class="mb-1.5 block text-xs font-medium text-ink-700">Reference No.</label>
              <div class="rounded-lg border border-dashed border-ink-200 bg-ink-50 px-3 py-2 text-xs text-ink-400">Auto-generated on save</div>
            </div>
            <BaseSelect v-model="transfer.source_warehouse_id" :options="warehouseOptions" label="Source warehouse" required />
            <BaseSelect v-model="transfer.destination_warehouse_id" :options="warehouseOptions" label="Destination warehouse" required />
            <div class="sm:col-span-2">
              <BaseInput v-model="transfer.remarks" label="Remarks" />
            </div>
          </div>
        </BaseCard>

        <BaseCard title="Warehouse transfer details">
          <template #actions><BaseButton variant="subtle" size="sm" @click="addRow"><Plus :size="14" /> Add Product</BaseButton></template>
          <div class="space-y-3">
            <div v-for="(item, index) in transfer.items" :key="index" class="grid items-end gap-3 rounded-lg border border-ink-100 bg-ink-50/40 p-3 sm:grid-cols-4">
              <div class="sm:col-span-2">
                <BaseSelect v-model="item.product_id" :options="productOptions" label="Product" required />
              </div>
              <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-700">Stock quantity</label>
                <div class="rounded-lg border border-ink-200 bg-white px-3 py-2 text-sm text-ink-500">
                  {{ item.product_id ? stockAt(item.product_id, transfer.source_warehouse_id) : '—' }}
                </div>
              </div>
              <div class="flex items-end gap-2">
                <BaseInput v-model="item.quantity" label="Quantity" type="number" required />
                <BaseButton variant="ghost" size="sm" @click="removeRow(index)"><Trash2 :size="14" /></BaseButton>
              </div>
            </div>
            <p v-if="!transfer.items.length" class="py-6 text-center text-xs text-ink-400">Add at least one product row.</p>
          </div>
          <template #footer>
            <div class="flex justify-end">
              <BaseButton :loading="saving" :disabled="!transfer.items.length" @click="submitTransfer"><Truck :size="15" /> Complete Transfer</BaseButton>
            </div>
          </template>
        </BaseCard>
      </template>

      <!-- List / GRN -->
      <BaseTable v-else-if="mode === 'list' || mode === 'grn'" :columns="mode === 'grn' ? grnColumns : listColumns" :rows="rows" :loading="loading">
        <template #cell-transfer_date="{ value }">{{ value }}</template>
        <template #cell-status="{ value }"><BaseBadge :tone="value === 'completed' ? 'success' : 'warning'" dot>{{ value }}</BaseBadge></template>
      </BaseTable>

      <!-- Details -->
      <template v-else-if="mode === 'details'">
        <BaseCard title="Select a transfer">
          <BaseSelect
            :model-value="selectedTransferId"
            :options="rows.map((row) => ({ value: row.id, label: row.reference_no }))"
            placeholder="Choose a transfer…"
            @update:model-value="selectedTransferId = $event"
          />
        </BaseCard>
        <BaseTable
          v-if="transferDetail"
          :columns="detailColumns"
          :rows="transferDetail.items.map((item) => ({ ...item, product: item.product?.name, unit: '—' }))"
          :searchable="false"
        />
        <BaseCard v-else title="Transfer items"><p class="text-xs text-ink-400">Select a transfer to view its items.</p></BaseCard>
      </template>

      <BaseModal v-model="openingModal" title="Set Opening Stock" subtitle="Posts stock, a ledger movement and a balanced journal">
        <div class="space-y-4">
          <div class="grid gap-4 sm:grid-cols-2">
            <BaseSelect v-model="opening.warehouse_id" :options="warehouseOptions" label="Warehouse" required />
            <BaseSelect v-model="opening.product_id" :options="productOptions" label="Product" required />
          </div>
          <div class="grid gap-4 sm:grid-cols-3">
            <BaseInput v-model="opening.quantity" label="Quantity" type="number" required />
            <BaseInput v-model="opening.unit_cost" label="Unit cost" type="number" required />
            <BaseDatePicker v-model="opening.date" label="Date" required />
          </div>
          <BaseInput v-model="opening.reference" label="Reference" />
        </div>
        <template #footer>
          <div class="flex justify-end gap-2">
            <BaseButton variant="secondary" @click="openingModal = false">Cancel</BaseButton>
            <BaseButton :loading="saving" @click="saveOpening">Record Opening Stock</BaseButton>
          </div>
        </template>
      </BaseModal>
    </div>
  </AppShell>
</template>
