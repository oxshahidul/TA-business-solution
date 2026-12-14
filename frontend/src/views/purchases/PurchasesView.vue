<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Plus, Trash2, Wallet, Undo2 } from '@lucide/vue'
import { purchasesApi } from '../../api/purchases'
import { adminApi } from '../../api/admin'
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

const props = defineProps({ mode: { type: String, default: 'list' } })
const auth = useAuthStore()
const ui = useUiStore()

const lookups = ref({ warehouses: [], suppliers: [], products: [], payments: [] })
const rows = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')
const search = ref('')
const viewPurchase = ref(null)
const viewModal = ref(false)
const payTarget = ref(null)
const pay = ref({ amount: '', payment_method_id: null, reference: '' })
const reverseTarget = ref(null)

const today = new Date().toISOString().slice(0, 10)
const form = ref({ purchase_date: today, challan_no: '', warehouse_id: null, supplier_id: null, remarks: '', paid_amount: 0, items: [] })

const options = (key) => lookups.value[key].map((item) => ({ value: item.id, label: item.name }))
const productOptions = computed(() => lookups.value.products.map((p) => ({ value: p.id, label: `${p.code} — ${p.name}` })))
const total = computed(() => form.value.items.reduce((sum, item) => sum + (Number(item.quantity) || 0) * (Number(item.unit_price) || 0), 0))
const due = computed(() => Math.max(0, total.value - (Number(form.value.paid_amount) || 0)))
const statusTone = (status) => ({ paid: 'success', partial: 'warning', unpaid: 'danger' })[status] ?? 'neutral'
const payModal = computed({
  get: () => Boolean(payTarget.value),
  set: (value) => { if (!value) payTarget.value = null },
})

const listColumns = [
  { key: 'purchase_ref', label: 'Ref', sortable: true },
  { key: 'challan_no', label: 'Challan' },
  { key: 'purchase_date', label: 'Date', sortable: true },
  { key: 'supplier', label: 'Supplier' },
  { key: 'warehouse', label: 'Warehouse' },
  { key: 'total_amount', label: 'Total', align: 'right' },
  { key: 'due_amount', label: 'Due', align: 'right' },
  { key: 'payment_status', label: 'Payment' },
]
const grnColumns = [
  { key: 'purchase_ref', label: 'Ref' },
  { key: 'challan_no', label: 'Challan' },
  { key: 'date', label: 'Date' },
  { key: 'warehouse', label: 'Received at' },
  { key: 'supplier', label: 'Supplier' },
  { key: 'total_quantity', label: 'Quantity', align: 'right' },
]

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [wh, su, pr, pm] = await Promise.all([
      adminApi.list('warehouses', { per_page: 500, is_active: 1 }),
      adminApi.list('suppliers', { per_page: 500, is_active: 1 }),
      adminApi.list('products', { per_page: 500, is_active: 1 }),
      adminApi.list('payment-methods', { per_page: 500, is_active: 1 }),
    ])
    lookups.value = {
      warehouses: wh.data.data.data,
      suppliers: su.data.data.data,
      products: pr.data.data.data,
      payments: pm.data.data.data,
    }

    if (props.mode === 'grn') {
      const response = await purchasesApi.grn({ per_page: 50 })
      rows.value = response.data.data.data
    } else if (props.mode === 'list') {
      const response = await purchasesApi.list({ search: search.value, per_page: 50 })
      rows.value = response.data.data.data
    }
  } catch (e) {
    error.value = e.message || 'Unable to load purchases.'
  } finally {
    loading.value = false
  }
}

function addRow() { form.value.items.push({ product_id: null, quantity: 1, unit_price: 0 }) }
function removeRow(index) { form.value.items.splice(index, 1) }

async function save() {
  saving.value = true
  error.value = ''
  success.value = ''
  try {
    const response = await purchasesApi.create({
      ...form.value,
      items: form.value.items.map((item) => ({
        product_id: item.product_id,
        quantity: String(item.quantity),
        unit_price: String(item.unit_price),
      })),
    })
    success.value = `Purchase posted: ${response.data.data.purchase_ref}`
    form.value.items = []
    await load()
  } catch (e) {
    error.value = e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Unable to post purchase.')
  } finally {
    saving.value = false
  }
}

async function view(row) {
  const response = await purchasesApi.show(row.id)
  viewPurchase.value = response.data.data
  viewModal.value = true
}

async function savePayment() {
  await purchasesApi.pay(payTarget.value.id, pay.value)
  payTarget.value = null
  pay.value = { amount: '', payment_method_id: null, reference: '' }
  await load()
}

async function reversePurchase() {
  await purchasesApi.reverse(reverseTarget.value.id)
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
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">
            {{ mode === 'add' ? 'Add Purchase' : mode === 'grn' ? 'GRN Statement' : 'Purchase List' }}
          </h1>
          <p class="mt-1 text-xs text-ink-500">Stock increases and supplier payables are posted atomically.</p>
        </div>
        <BaseButton v-if="mode === 'add'" variant="subtle" @click="addRow"><Plus :size="15" /> Add New Product</BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success" dismissible>{{ success }}</BaseAlert>

      <template v-if="mode === 'add'">
        <BaseCard title="Purchase information">
          <div class="grid gap-4 sm:grid-cols-3">
            <BaseDatePicker v-model="form.purchase_date" label="Purchase date" required />
            <BaseInput v-model="form.challan_no" label="Challan No." />
            <div>
              <label class="mb-1.5 block text-xs font-medium text-ink-700">Purchase Ref.</label>
              <div class="rounded-lg border border-dashed border-ink-200 bg-ink-50 px-3 py-2 text-xs text-ink-400">Auto-generated on save</div>
            </div>
            <BaseSelect v-model="form.warehouse_id" :options="options('warehouses')" label="Warehouse" required />
            <BaseSelect v-model="form.supplier_id" :options="options('suppliers')" label="Supplier" />
            <BaseInput v-model="form.paid_amount" label="Paid amount" type="number" />
            <div class="sm:col-span-3"><BaseInput v-model="form.remarks" label="Remarks" /></div>
          </div>
        </BaseCard>

        <BaseCard title="Purchase details">
          <div class="space-y-3">
            <div v-for="(item, index) in form.items" :key="index" class="grid items-end gap-3 rounded-lg border border-ink-100 bg-ink-50/40 p-3 sm:grid-cols-4">
              <div class="sm:col-span-2"><BaseSelect v-model="item.product_id" :options="productOptions" label="Product" required /></div>
              <BaseInput v-model="item.quantity" label="Quantity" type="number" required />
              <div class="flex items-end gap-2">
                <BaseInput v-model="item.unit_price" label="Unit price" type="number" required />
                <BaseButton variant="ghost" size="sm" @click="removeRow(index)"><Trash2 :size="14" /></BaseButton>
              </div>
            </div>
            <p v-if="!form.items.length" class="py-6 text-center text-xs text-ink-400">Add at least one product row.</p>
          </div>
          <template #footer>
            <div class="flex flex-wrap items-center justify-between gap-3">
              <p class="text-sm text-ink-600">Total: <span class="font-semibold text-ink-900">{{ total.toLocaleString() }}</span> · Due: <span class="font-semibold text-red-600">{{ due.toLocaleString() }}</span></p>
              <BaseButton :loading="saving" :disabled="!form.items.length" @click="save">Save Purchase</BaseButton>
            </div>
          </template>
        </BaseCard>
      </template>

      <template v-else>
        <div class="card-surface p-3">
          <input v-model="search" type="search" placeholder="Search purchase ref or challan…" class="w-full max-w-sm rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring" />
        </div>
        <BaseTable :columns="mode === 'grn' ? grnColumns : listColumns" :rows="rows" :loading="loading" :searchable="false">
          <template #cell-total_amount="{ value }">{{ Number(value).toLocaleString() }}</template>
          <template #cell-due_amount="{ value }"><span class="font-medium text-red-600">{{ Number(value).toLocaleString() }}</span></template>
          <template #cell-payment_status="{ value }"><BaseBadge :tone="statusTone(value)" dot>{{ value }}</BaseBadge></template>
          <template #actions="{ row }">
            <div v-if="mode === 'list'" class="inline-flex flex-wrap justify-end gap-1">
              <BaseButton variant="ghost" size="sm" @click="view(row)">View</BaseButton>
              <BaseButton v-if="auth.can('purchases.edit') && Number(row.due_amount) > 0" variant="ghost" size="sm" @click="payTarget = row"><Wallet :size="14" /> Pay</BaseButton>
              <BaseButton v-if="auth.can('purchases.cancel') && row.status === 'active'" variant="ghost" size="sm" @click="reverseTarget = row"><Undo2 :size="14" /> Cancel</BaseButton>
            </div>
          </template>
        </BaseTable>
      </template>

      <BaseDrawer v-model="viewModal" title="Purchase details" width="w-[560px]">
        <div v-if="viewPurchase" class="space-y-3 text-sm">
          <p><span class="text-ink-500">Ref:</span> {{ viewPurchase.purchase_ref }}</p>
          <p><span class="text-ink-500">Supplier:</span> {{ viewPurchase.supplier?.name ?? '—' }}</p>
          <p><span class="text-ink-500">Total:</span> {{ Number(viewPurchase.total_amount).toLocaleString() }}</p>
          <table class="w-full text-left text-xs">
            <thead><tr class="border-b border-ink-100 text-ink-500"><th>Product</th><th class="text-right">Qty</th><th class="text-right">Price</th></tr></thead>
            <tbody>
              <tr v-for="item in viewPurchase.items" :key="item.id" class="border-b border-ink-50"><td>{{ item.product_id }}</td><td class="text-right">{{ item.quantity }}</td><td class="text-right">{{ item.unit_price }}</td></tr>
            </tbody>
          </table>
        </div>
      </BaseDrawer>

      <BaseModal v-model="payModal" title="Pay supplier">
        <div v-if="payTarget" class="space-y-4">
          <p class="text-xs text-ink-500">Outstanding payable: {{ Number(payTarget.due_amount).toLocaleString() }}</p>
          <BaseInput v-model="pay.amount" label="Payment amount" type="number" required />
          <BaseSelect v-model="pay.payment_method_id" :options="options('payments')" label="Payment method" />
          <BaseInput v-model="pay.reference" label="Reference" />
        </div>
        <template #footer>
          <div class="flex justify-end gap-2">
            <BaseButton variant="secondary" @click="payTarget = null">Cancel</BaseButton>
            <BaseButton @click="savePayment">Record Payment</BaseButton>
          </div>
        </template>
      </BaseModal>

      <ConfirmDialog
        :model-value="Boolean(reverseTarget)"
        title="Cancel / reverse this purchase?"
        message="Stock will be reversed and journals reversed."
        confirm-label="Reverse purchase"
        @update:model-value="reverseTarget = null"
        @confirm="reversePurchase"
      />
    </div>
  </AppShell>
</template>
