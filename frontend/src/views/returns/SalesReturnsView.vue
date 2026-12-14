<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Plus, Undo2 } from '@lucide/vue'
import AppShell from '../../components/layout/AppShell.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import FormSection from '../../components/ui/FormSection.vue'
import { salesReturnsApi } from '../../api/salesReturns'
import { salesApi } from '../../api/sales'
import { adminApi } from '../../api/admin'
import { useAuthStore } from '../../stores/auth'

const props = defineProps({ mode: { type: String, default: 'list' } })
const router = useRouter()
const auth = useAuthStore()

const rows = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')

const customers = ref([])
const warehouses = ref([])
const sales = ref([])
const selectedSale = ref(null)

const form = ref({
  return_date: new Date().toISOString().slice(0, 10),
  customer_id: null,
  sale_id: null,
  warehouse_id: null,
  reason: '',
  items: [],
})

const columns = [
  { key: 'return_no', label: 'Return Reference', sortable: true },
  { key: 'return_date', label: 'Return Date', sortable: true },
  { key: 'customer_name', label: 'Customer' },
  { key: 'invoice_no', label: 'Original Invoice' },
  { key: 'warehouse_name', label: 'Warehouse' },
  { key: 'reason', label: 'Return Reason' },
  { key: 'total_quantity', label: 'Total Return Qty', align: 'right' },
  { key: 'status', label: 'Status' },
]

const mappedRows = computed(() =>
  rows.value.map((r) => ({
    ...r,
    customer_name: r.customer?.name || '-',
    invoice_no: r.sale?.invoice_no || '-',
    warehouse_name: r.warehouse?.name || '-',
  }))
)

async function loadLookups() {
  const [c, w, s] = await Promise.all([
    adminApi.list('customers', { per_page: 100 }),
    adminApi.list('warehouses', { per_page: 100 }),
    salesApi.list({ per_page: 100 }),
  ])
  customers.value = (c.data.data.data || c.data.data).map((x) => ({ value: x.id, label: x.name }))
  warehouses.value = (w.data.data.data || w.data.data).map((x) => ({ value: x.id, label: x.name }))
  sales.value = (s.data.data.data || s.data.data)
    .filter((x) => x.status === 'active')
    .map((x) => ({ value: x.id, label: `${x.invoice_no} (${x.customer?.name || ''})`, raw: x }))
}

watch(() => form.value.sale_id, async (saleId) => {
  if (!saleId) { selectedSale.value = null; form.value.items = []; return }
  const res = await salesApi.show(saleId)
  selectedSale.value = res.data.data
  form.value.customer_id = selectedSale.value.customer_id
  form.value.warehouse_id = selectedSale.value.warehouse_id
  form.value.items = (selectedSale.value.items || []).map((i) => ({
    sale_item_id: i.id,
    product_name: i.product_name,
    unit_name: i.unit_name,
    sold_qty: i.quantity,
    quantity: 0,
  }))
})

async function load() {
  loading.value = true
  try {
    const res = await salesReturnsApi.list()
    rows.value = res.data.data.data || res.data.data
  } finally {
    loading.value = false
  }
}

async function save() {
  error.value = ''
  success.value = ''
  const itemsToReturn = form.value.items.filter((i) => Number(i.quantity) > 0).map((i) => ({
    sale_item_id: i.sale_item_id,
    quantity: i.quantity,
  }))
  if (!itemsToReturn.length) {
    error.value = 'Enter a return quantity for at least one item.'
    return
  }
  saving.value = true
  try {
    const res = await salesReturnsApi.create({ ...form.value, items: itemsToReturn })
    success.value = `Sales return recorded: ${res.data.data.return_no}`
    form.value.sale_id = null
    form.value.reason = ''
    await load()
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to record sales return.'
  } finally {
    saving.value = false
  }
}

async function reverseReturn(row) {
  await salesReturnsApi.reverse(row.id)
  await load()
}

onMounted(async () => { await loadLookups(); await load() })
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold text-ink-900">Sales Return</h1>
          <p class="text-xs text-ink-500">Process customer returns and restore warehouse stock</p>
        </div>
        <div class="flex gap-2">
          <BaseButton v-if="mode !== 'add' && auth.can('returns.create')" @click="router.push('/sales-returns?mode=add')">
            <Plus :size="15" /> Add Sales Return
          </BaseButton>
          <BaseButton v-if="mode === 'add'" variant="secondary" @click="router.push('/sales-returns?mode=list')">
            Sales Return List
          </BaseButton>
        </div>
      </div>

      <BaseAlert v-if="error" tone="danger">{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success">{{ success }}</BaseAlert>

      <BaseCard v-if="mode === 'add'">
        <FormSection title="Return Information">
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BaseDatePicker v-model="form.return_date" label="Return Date" required />
            <BaseSelect v-model="form.sale_id" label="Sales Invoice" :options="sales" required />
            <BaseSelect v-model="form.warehouse_id" label="Warehouse" :options="warehouses" required />
            <BaseInput v-model="form.reason" label="Return Reason" class="sm:col-span-2 lg:col-span-3" />
          </div>

          <div v-if="form.items.length" class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-sm">
              <thead class="border-b border-ink-200 text-xs text-ink-500">
                <tr>
                  <th class="py-2">Product</th>
                  <th class="py-2">Unit</th>
                  <th class="py-2 text-right">Sold Qty</th>
                  <th class="py-2 text-right">Return Qty</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-ink-100">
                <tr v-for="item in form.items" :key="item.sale_item_id">
                  <td class="py-2 font-medium">{{ item.product_name }}</td>
                  <td class="py-2">{{ item.unit_name || '-' }}</td>
                  <td class="py-2 text-right">{{ Number(item.sold_qty) }}</td>
                  <td class="py-2 text-right">
                    <input v-model.number="item.quantity" type="number" min="0" :max="Number(item.sold_qty)" step="0.01" class="w-28 rounded border border-ink-200 px-2 py-1 text-right text-sm" />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="mt-4 flex justify-end">
            <BaseButton :loading="saving" @click="save">Save Sales Return</BaseButton>
          </div>
        </FormSection>
      </BaseCard>

      <BaseCard v-else>
        <BaseTable :columns="columns" :rows="mappedRows" :loading="loading" :searchable="false">
          <template #cell-total_quantity="{ value }">{{ Number(value || 0).toLocaleString() }}</template>
          <template #cell-status="{ value }"><BaseBadge :tone="value === 'active' ? 'success' : 'danger'">{{ value }}</BaseBadge></template>
          <template #actions="{ row }">
            <BaseButton v-if="auth.can('returns.reverse') && row.status === 'active'" variant="ghost" size="sm" @click="reverseReturn(row)">
              <Undo2 :size="14" /> Cancel
            </BaseButton>
          </template>
        </BaseTable>
      </BaseCard>
    </div>
  </AppShell>
</template>
