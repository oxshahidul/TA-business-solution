<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Download, Pencil, Plus, Printer, Trash2, Wallet, BadgeCheck, Undo2 } from '@lucide/vue'
import { salesApi } from '../../api/sales'
import { adminApi } from '../../api/admin'
import { inventoryApi } from '../../api/inventory'
import { useAuthStore } from '../../stores/auth'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue'
import BaseDrawer from '../../components/ui/BaseDrawer.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseModal from '../../components/ui/BaseModal.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import ConfirmDialog from '../../components/ui/ConfirmDialog.vue'
import PrintableInvoice from '../../components/documents/PrintableInvoice.vue'

const props = defineProps({ mode: { type: String, default: 'list' } })
const auth = useAuthStore()
const ui = useUiStore()

const lookups = ref({ warehouses: [], customers: [], products: [], couriers: [], payments: [] })
const balances = ref([])
const rows = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')
const search = ref('')
const invoice = ref(null)
const invoiceModal = ref(false)
const viewSale = ref(null)
const viewModal = ref(false)
const collectTarget = ref(null)
const collect = ref({ amount: '', payment_method_id: null, reference: '' })
const reverseTarget = ref(null)

const today = new Date().toISOString().slice(0, 10)
const form = ref({ sale_date: today, warehouse_id: null, customer_id: null, remarks: '', discount_amount: 0, received_amount: 0, courier_enabled: false, courier_id: null, tracking_no: '', consignment_no: '', courier_charge: 0, cod_amount: 0, courier_remarks: '', items: [] })

const options = (key) => lookups.value[key].map((item) => ({ value: item.id, label: item.name }))
const productOptions = computed(() => lookups.value.products.map((p) => ({ value: p.id, label: `${p.code} — ${p.name}` })))
const subtotal = computed(() => form.value.items.reduce((sum, item) => sum + (Number(item.quantity) || 0) * (Number(item.unit_price) || 0), 0))
const total = computed(() => Math.max(0, subtotal.value - (Number(form.value.discount_amount) || 0)))
const due = computed(() => Math.max(0, total.value - (Number(form.value.received_amount) || 0)))

const columns = [
  { key: 'invoice_no', label: 'Invoice', sortable: true },
  { key: 'sale_date', label: 'Date', sortable: true },
  { key: 'customer', label: 'Customer' },
  { key: 'warehouse', label: 'Warehouse' },
  { key: 'total_amount', label: 'Total', align: 'right' },
  { key: 'received_amount', label: 'Received', align: 'right' },
  { key: 'due_amount', label: 'Due', align: 'right' },
  { key: 'payment_status', label: 'Payment' },
  { key: 'courier_status', label: 'Courier' },
]
const statusTone = (status) => ({ paid: 'success', partial: 'warning', unpaid: 'danger' })[status] ?? 'neutral'
const collectModal = computed({
  get: () => Boolean(collectTarget.value),
  set: (value) => { if (!value) collectTarget.value = null },
})

function stockAt(productId) {
  const match = balances.value.find((b) => b.product_id === productId && b.warehouse_id === form.value.warehouse_id)
  return match ? Number(match.quantity).toLocaleString() : '0'
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [wh, cu, pr, co, pm, bal] = await Promise.all([
      adminApi.list('warehouses', { per_page: 500, is_active: 1 }),
      adminApi.list('customers', { per_page: 500, is_active: 1 }),
      adminApi.list('products', { per_page: 500, is_active: 1 }),
      adminApi.list('couriers', { per_page: 500, is_active: 1 }),
      adminApi.list('payment-methods', { per_page: 500, is_active: 1 }),
      inventoryApi.balances({ per_page: 500 }),
    ])
    lookups.value = {
      warehouses: wh.data.data.data,
      customers: cu.data.data.data,
      products: pr.data.data.data,
      couriers: co.data.data.data,
      payments: pm.data.data.data,
    }
    balances.value = bal.data.data.data

    if (props.mode === 'list') {
      const response = await salesApi.list({ search: search.value, per_page: 50 })
      rows.value = response.data.data.data
    }
  } catch (e) {
    error.value = e.message || 'Unable to load sales data.'
  } finally {
    loading.value = false
  }
}

function addRow() { form.value.items.push({ product_id: null, quantity: 1, unit_price: 0 }) }
function removeRow(index) { form.value.items.splice(index, 1) }

async function save(printAfter = false) {
  saving.value = true
  error.value = ''
  success.value = ''
  try {
    const response = await salesApi.create({
      ...form.value,
      items: form.value.items.map((item) => ({
        product_id: item.product_id,
        quantity: String(item.quantity),
        unit_price: String(item.unit_price),
      })),
    })
    success.value = `Sale posted: ${response.data.data.invoice_no}`
    form.value.items = []
    form.value.received_amount = 0
    form.value.discount_amount = 0
    await load()
    if (printAfter) await openInvoice(response.data.data.id)
  } catch (e) {
    error.value = e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Unable to post sale.')
  } finally {
    saving.value = false
  }
}

function markFullyPaid() { form.value.received_amount = total.value }
function openDues() { form.value.received_amount = 0 }

async function openInvoice(id) {
  const response = await salesApi.invoice(id)
  invoice.value = response.data.data
  invoiceModal.value = true
}

async function downloadInvoice(row) {
  const response = await salesApi.invoicePdf(row.id)
  const url = URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }))
  const link = document.createElement('a')
  link.href = url
  link.download = `invoice-${row.invoice_no}.pdf`
  link.click()
  URL.revokeObjectURL(url)
}

const editTarget = ref(null)
const editForm = ref({ remarks: '', courier_tracking_no: '', courier_remarks: '' })
function openEdit(row) {
  editTarget.value = row
  editForm.value = {
    remarks: row.remarks || '',
    courier_tracking_no: row.courier_tracking_no || '',
    courier_remarks: row.courier_remarks || '',
  }
}
async function saveEdit() {
  await salesApi.update(editTarget.value.id, editForm.value)
  editTarget.value = null
  await load()
}

async function view(row) {
  const response = await salesApi.show(row.id)
  viewSale.value = response.data.data
  viewModal.value = true
}

async function collectDue() {
  await salesApi.collectDue(collectTarget.value.id, collect.value)
  collectTarget.value = null
  collect.value = { amount: '', payment_method_id: null, reference: '' }
  await load()
}

async function fullyPaid(row) {
  await salesApi.fullyPaid(row.id)
  await load()
}

async function reverseSale() {
  await salesApi.reverse(reverseTarget.value.id)
  reverseTarget.value = null
  await load()
}

onMounted(load)
watch(() => ui.tenantVersion, load)
watch(search, () => { if (props.mode === 'list') load() })
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">{{ mode === 'add' ? 'Add Sales' : 'Sales List' }}</h1>
          <p class="mt-1 text-xs text-ink-500">Stock, customer dues and accounting journals are posted together on save.</p>
        </div>
        <BaseButton v-if="mode === 'add'" variant="subtle" @click="addRow"><Plus :size="15" /> Add Product</BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success" dismissible>{{ success }}</BaseAlert>

      <template v-if="mode === 'add'">
        <BaseCard title="Sales information">
          <div class="grid gap-4 sm:grid-cols-3">
            <BaseDatePicker v-model="form.sale_date" label="Sales date" required />
            <div>
              <label class="mb-1.5 block text-xs font-medium text-ink-700">Invoice No.</label>
              <div class="rounded-lg border border-dashed border-ink-200 bg-ink-50 px-3 py-2 text-xs text-ink-400">Auto-generated on save</div>
            </div>
            <BaseSelect v-model="form.warehouse_id" :options="options('warehouses')" label="Warehouse" required />
            <BaseSelect v-model="form.customer_id" :options="options('customers')" label="Customer" required />
            <div class="sm:col-span-2"><BaseInput v-model="form.remarks" label="Remarks" /></div>
          </div>
        </BaseCard>

        <BaseCard title="Sales details">
          <div class="space-y-3">
            <div v-for="(item, index) in form.items" :key="index" class="grid items-end gap-3 rounded-lg border border-ink-100 bg-ink-50/40 p-3 sm:grid-cols-5">
              <div class="sm:col-span-2"><BaseSelect v-model="item.product_id" :options="productOptions" label="Product" required /></div>
              <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-700">Stock qty</label>
                <div class="rounded-lg border border-ink-200 bg-white px-3 py-2 text-sm text-ink-500">{{ item.product_id ? stockAt(item.product_id) : '—' }}</div>
              </div>
              <BaseInput v-model="item.quantity" label="Sale qty" type="number" required />
              <div class="flex items-end gap-2">
                <BaseInput v-model="item.unit_price" label="Unit price" type="number" required />
                <BaseButton variant="ghost" size="sm" @click="removeRow(index)"><Trash2 :size="14" /></BaseButton>
              </div>
            </div>
            <p v-if="!form.items.length" class="py-6 text-center text-xs text-ink-400">Add at least one product row.</p>
          </div>
        </BaseCard>

        <BaseCard title="Courier details">
          <label class="mb-4 flex items-center gap-2 text-sm text-ink-700">
            <input v-model="form.courier_enabled" type="checkbox" class="h-4 w-4 rounded border-ink-300 text-primary-600" />
            Use Courier for This Sale
          </label>
          <div v-if="form.courier_enabled" class="grid gap-4 sm:grid-cols-2">
            <BaseSelect v-model="form.courier_id" :options="options('couriers')" label="Courier name" required />
            <BaseInput v-model="form.tracking_no" label="Consignment / Tracking number" />
            <BaseInput v-model="form.courier_charge" label="Courier charge" type="number" />
            <BaseInput v-model="form.cod_amount" label="COD amount" type="number" />
            <div class="sm:col-span-2"><BaseInput v-model="form.courier_remarks" label="Courier remarks" /></div>
          </div>
        </BaseCard>

        <BaseCard title="Sales summary">
          <div class="grid gap-4 sm:grid-cols-4">
            <div><p class="text-xs text-ink-500">Total amount</p><p class="mt-1 text-lg font-semibold">{{ total.toLocaleString() }}</p></div>
            <BaseInput v-model="form.discount_amount" label="Discount amount" type="number" />
            <BaseInput v-model="form.received_amount" label="Received amount" type="number" />
            <div><p class="text-xs text-ink-500">Dues amount</p><p class="mt-1 text-lg font-semibold text-red-600">{{ due.toLocaleString() }}</p></div>
          </div>
          <template #footer>
            <div class="flex flex-wrap justify-end gap-2">
              <BaseButton variant="secondary" :disabled="!form.items.length" @click="openDues">Open Dues</BaseButton>
              <BaseButton variant="secondary" :disabled="!form.items.length" @click="markFullyPaid"><BadgeCheck :size="15" /> Mark as Fully Payment</BaseButton>
              <BaseButton :loading="saving" :disabled="!form.items.length" @click="save(false)">Save Sales</BaseButton>
              <BaseButton variant="subtle" :loading="saving" :disabled="!form.items.length" @click="save(true)"><Printer :size="15" /> Save & Print Invoice</BaseButton>
            </div>
          </template>
        </BaseCard>
      </template>

      <template v-else>
        <div class="card-surface p-3">
          <input v-model="search" type="search" placeholder="Search invoice number…" class="w-full max-w-sm rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring" />
        </div>
        <BaseTable :columns="columns" :rows="rows" :loading="loading" :searchable="false">
          <template #cell-total_amount="{ value }">{{ Number(value).toLocaleString() }}</template>
          <template #cell-received_amount="{ value }">{{ Number(value).toLocaleString() }}</template>
          <template #cell-due_amount="{ value }"><span class="font-medium text-red-600">{{ Number(value).toLocaleString() }}</span></template>
          <template #cell-payment_status="{ value }"><BaseBadge :tone="statusTone(value)" dot>{{ value }}</BaseBadge></template>
          <template #cell-courier_status="{ value }"><BaseBadge :tone="value === 'none' ? 'neutral' : 'info'">{{ value }}</BaseBadge></template>
          <template #actions="{ row }">
            <div class="inline-flex flex-wrap justify-end gap-1">
              <BaseButton variant="ghost" size="sm" @click="view(row)">View</BaseButton>
              <BaseButton v-if="auth.can('sales.edit') && row.status === 'active'" variant="ghost" size="sm" title="Edit" @click="openEdit(row)"><Pencil :size="14" /></BaseButton>
              <BaseButton variant="ghost" size="sm" title="Print Invoice" @click="openInvoice(row.id)"><Printer :size="14" /></BaseButton>
              <BaseButton variant="ghost" size="sm" title="Download PDF" @click="downloadInvoice(row)"><Download :size="14" /></BaseButton>
              <BaseButton v-if="auth.can('sales.collect_due') && Number(row.due_amount) > 0" variant="ghost" size="sm" @click="collectTarget = row"><Wallet :size="14" /> Collect</BaseButton>
              <BaseButton v-if="auth.can('sales.edit') && Number(row.due_amount) > 0" variant="ghost" size="sm" @click="fullyPaid(row)">Fully Paid</BaseButton>
              <BaseButton v-if="auth.can('sales.reverse') && row.status === 'active'" variant="ghost" size="sm" @click="reverseTarget = row"><Undo2 :size="14" /> Reverse</BaseButton>
            </div>
          </template>
        </BaseTable>
      </template>

      <BaseModal v-model="invoiceModal" title="Invoice" width="max-w-4xl">
        <PrintableInvoice v-if="invoice" :invoice="invoice" />
      </BaseModal>

      <BaseModal :model-value="!!editTarget" title="Edit Sale Details" @update:model-value="editTarget = null">
        <form class="space-y-3" @submit.prevent="saveEdit">
          <BaseInput v-model="editForm.remarks" label="Remarks" />
          <BaseInput v-if="editTarget?.use_courier" v-model="editForm.courier_tracking_no" label="Consignment / Tracking Number" />
          <BaseInput v-if="editTarget?.use_courier" v-model="editForm.courier_remarks" label="Courier Remarks" />
          <div class="flex justify-end gap-2 pt-2">
            <BaseButton variant="secondary" @click="editTarget = null">Cancel</BaseButton>
            <BaseButton type="submit">Save Changes</BaseButton>
          </div>
        </form>
      </BaseModal>

      <BaseDrawer v-model="viewModal" title="Sale details" width="w-[560px]">
        <div v-if="viewSale" class="space-y-3 text-sm">
          <p><span class="text-ink-500">Invoice:</span> {{ viewSale.invoice_no }}</p>
          <p><span class="text-ink-500">Customer:</span> {{ viewSale.customer?.name }}</p>
          <p><span class="text-ink-500">Total:</span> {{ Number(viewSale.total_amount).toLocaleString() }}</p>
          <p><span class="text-ink-500">Due:</span> {{ Number(viewSale.due_amount).toLocaleString() }}</p>
          <table class="w-full text-left text-xs">
            <thead><tr class="border-b border-ink-100 text-ink-500"><th>Product</th><th class="text-right">Qty</th><th class="text-right">Price</th></tr></thead>
            <tbody>
              <tr v-for="item in viewSale.items" :key="item.id" class="border-b border-ink-50"><td>{{ item.product_name }}</td><td class="text-right">{{ item.quantity }}</td><td class="text-right">{{ item.unit_price }}</td></tr>
            </tbody>
          </table>
        </div>
      </BaseDrawer>

      <BaseModal v-model="collectModal" title="Collect customer due">
        <div v-if="collectTarget" class="space-y-4">
          <p class="text-xs text-ink-500">Outstanding: {{ Number(collectTarget.due_amount).toLocaleString() }}</p>
          <BaseInput v-model="collect.amount" label="Collection amount" type="number" required />
          <BaseSelect v-model="collect.payment_method_id" :options="options('payments')" label="Payment method" />
          <BaseInput v-model="collect.reference" label="Reference" />
        </div>
        <template #footer>
          <div class="flex justify-end gap-2">
            <BaseButton variant="secondary" @click="collectTarget = null">Cancel</BaseButton>
            <BaseButton @click="collectDue">Collect Due</BaseButton>
          </div>
        </template>
      </BaseModal>

      <ConfirmDialog
        :model-value="Boolean(reverseTarget)"
        title="Cancel / reverse this sale?"
        message="All postings will be reversed and stock restored at historical cost."
        confirm-label="Reverse sale"
        @update:model-value="reverseTarget = null"
        @confirm="reverseSale"
      />
    </div>
  </AppShell>
</template>
