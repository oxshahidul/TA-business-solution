<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Plus, Printer } from '@lucide/vue'
import AppShell from '../../components/layout/AppShell.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue'
import BaseModal from '../../components/ui/BaseModal.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import FormSection from '../../components/ui/FormSection.vue'
import { dueCollectionsApi } from '../../api/dueCollections'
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
const search = ref('')
const receiptTarget = ref(null)

const warehouses = ref([])
const customers = ref([])
const paymentMethods = ref([])

const form = ref({
  collection_date: new Date().toISOString().slice(0, 10),
  warehouse_id: null,
  customer_id: null,
  payment_method_id: null,
  amount: '',
  reference: '',
  remarks: '',
})

const columns = [
  { key: 'receipt_no', label: 'Receipt', sortable: true },
  { key: 'collection_date', label: 'Date', sortable: true },
  { key: 'warehouse_name', label: 'Warehouse' },
  { key: 'customer_name', label: 'Customer' },
  { key: 'amount', label: 'Amount', align: 'right' },
  { key: 'reference', label: 'Reference' },
  { key: 'payment_method_name', label: 'Payment Method' },
]

const mappedRows = computed(() =>
  rows.value.map((r) => ({
    ...r,
    warehouse_name: r.warehouse?.name || '-',
    customer_name: r.customer?.name || '-',
    payment_method_name: r.payment_method?.name || '-',
  }))
)

async function loadLookups() {
  const [w, c, pm] = await Promise.all([
    adminApi.list('warehouses', { per_page: 100 }),
    adminApi.list('customers', { per_page: 100 }),
    adminApi.list('payment-methods', { per_page: 100 }),
  ])
  warehouses.value = (w.data.data.data || w.data.data).map((x) => ({ value: x.id, label: x.name }))
  customers.value = (c.data.data.data || c.data.data).map((x) => ({ value: x.id, label: `${x.name} (Due: ${Number(x.current_balance || 0).toLocaleString()})` }))
  paymentMethods.value = (pm.data.data.data || pm.data.data).map((x) => ({ value: x.id, label: x.name }))
}

async function load() {
  loading.value = true
  try {
    const res = await dueCollectionsApi.customerList({ search: search.value || undefined })
    rows.value = res.data.data.data || res.data.data
  } finally {
    loading.value = false
  }
}

async function save(andPrint = false) {
  error.value = ''
  success.value = ''
  saving.value = true
  try {
    const res = await dueCollectionsApi.customerCreate(form.value)
    success.value = `Collection recorded: ${res.data.data.receipt_no}`
    if (andPrint) receiptTarget.value = res.data.data
    form.value.amount = ''
    form.value.reference = ''
    form.value.remarks = ''
    await load()
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to record collection.'
  } finally {
    saving.value = false
  }
}

function printReceipt() {
  window.print()
}

watch(() => props.mode, () => { error.value = ''; success.value = '' })
onMounted(async () => { await loadLookups(); await load() })
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold text-ink-900">Customer Due Collection</h1>
          <p class="text-xs text-ink-500">Record customer due payments and print receipts</p>
        </div>
        <div class="flex gap-2">
          <BaseButton v-if="mode !== 'add' && auth.can('due_collections.create')" @click="router.push('/due-collections/customer?mode=add')">
            <Plus :size="15" /> Add Due Collection
          </BaseButton>
          <BaseButton v-if="mode === 'add'" variant="secondary" @click="router.push('/due-collections/customer?mode=list')">
            Collection List
          </BaseButton>
        </div>
      </div>

      <BaseAlert v-if="error" tone="danger">{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success">{{ success }}</BaseAlert>

      <BaseCard v-if="mode === 'add'">
        <FormSection title="Collection Details">
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BaseDatePicker v-model="form.collection_date" label="Collection Date" required />
            <BaseSelect v-model="form.warehouse_id" label="Warehouse" :options="warehouses" required />
            <BaseSelect v-model="form.customer_id" label="Customer" :options="customers" required />
            <BaseInput v-model="form.amount" type="number" step="0.01" label="Collection Amount" required />
            <BaseSelect v-model="form.payment_method_id" label="Payment Method" :options="paymentMethods" />
            <BaseInput v-model="form.reference" label="Reference / Invoice" />
            <BaseInput v-model="form.remarks" label="Remarks" class="sm:col-span-2 lg:col-span-3" />
          </div>
          <div class="mt-4 flex justify-end gap-2">
            <BaseButton :loading="saving" @click="save(false)">Save Collection</BaseButton>
            <BaseButton variant="subtle" :loading="saving" @click="save(true)"><Printer :size="15" /> Print Receipt</BaseButton>
          </div>
        </FormSection>
      </BaseCard>

      <BaseCard v-else>
        <div class="mb-3">
          <input v-model="search" type="search" placeholder="Search receipt or reference…" class="w-full max-w-sm rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring" @keyup.enter="load" />
        </div>
        <BaseTable :columns="columns" :rows="mappedRows" :loading="loading" :searchable="false">
          <template #cell-amount="{ value }">{{ Number(value).toLocaleString() }}</template>
          <template #actions="{ row }">
            <BaseButton variant="ghost" size="sm" @click="receiptTarget = row"><Printer :size="14" /> Receipt</BaseButton>
          </template>
        </BaseTable>
      </BaseCard>

      <BaseModal :model-value="!!receiptTarget" title="Collection Receipt" @update:model-value="receiptTarget = null">
        <div v-if="receiptTarget" class="space-y-2 text-sm">
          <p><strong>Receipt No:</strong> {{ receiptTarget.receipt_no }}</p>
          <p><strong>Date:</strong> {{ receiptTarget.collection_date }}</p>
          <p><strong>Customer:</strong> {{ receiptTarget.customer?.name }}</p>
          <p><strong>Warehouse:</strong> {{ receiptTarget.warehouse?.name }}</p>
          <p><strong>Amount:</strong> {{ Number(receiptTarget.amount).toLocaleString() }}</p>
          <p><strong>Payment Method:</strong> {{ receiptTarget.payment_method?.name || '-' }}</p>
          <p><strong>Reference:</strong> {{ receiptTarget.reference || '-' }}</p>
          <div class="flex justify-end gap-2 pt-3 no-print">
            <BaseButton variant="secondary" @click="receiptTarget = null">Close</BaseButton>
            <BaseButton @click="printReceipt"><Printer :size="14" /> Print</BaseButton>
          </div>
        </div>
      </BaseModal>
    </div>
  </AppShell>
</template>
