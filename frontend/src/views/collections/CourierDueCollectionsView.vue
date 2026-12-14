<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Plus } from '@lucide/vue'
import AppShell from '../../components/layout/AppShell.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue'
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

const warehouses = ref([])
const couriers = ref([])
const categories = ref([])
const paymentMethods = ref([])

const form = ref({
  collection_date: new Date().toISOString().slice(0, 10),
  warehouse_id: null,
  courier_id: null,
  courier_category_id: null,
  payment_method_id: null,
  amount: '',
  reference: '',
  remarks: '',
})

const columns = [
  { key: 'receipt_no', label: 'Receipt', sortable: true },
  { key: 'collection_date', label: 'Date', sortable: true },
  { key: 'courier_name', label: 'Courier' },
  { key: 'warehouse_name', label: 'Warehouse' },
  { key: 'category_name', label: 'Category' },
  { key: 'amount', label: 'Collection Amount', align: 'right' },
  { key: 'reference', label: 'Reference' },
]

const mappedRows = computed(() =>
  rows.value.map((r) => ({
    ...r,
    courier_name: r.courier?.name || '-',
    warehouse_name: r.warehouse?.name || '-',
    category_name: r.category?.name || '-',
  }))
)

async function loadLookups() {
  const [w, cr, cat, pm] = await Promise.all([
    adminApi.list('warehouses', { per_page: 100 }),
    adminApi.list('couriers', { per_page: 100 }),
    adminApi.list('courier-categories', { per_page: 100 }),
    adminApi.list('payment-methods', { per_page: 100 }),
  ])
  warehouses.value = (w.data.data.data || w.data.data).map((x) => ({ value: x.id, label: x.name }))
  couriers.value = (cr.data.data.data || cr.data.data).map((x) => ({ value: x.id, label: x.name }))
  categories.value = (cat.data.data.data || cat.data.data).map((x) => ({ value: x.id, label: x.name }))
  paymentMethods.value = (pm.data.data.data || pm.data.data).map((x) => ({ value: x.id, label: x.name }))
}

async function load() {
  loading.value = true
  try {
    const res = await dueCollectionsApi.courierList({ search: search.value || undefined })
    rows.value = res.data.data.data || res.data.data
  } finally {
    loading.value = false
  }
}

async function save() {
  error.value = ''
  success.value = ''
  saving.value = true
  try {
    const res = await dueCollectionsApi.courierCreate(form.value)
    success.value = `Courier collection recorded: ${res.data.data.receipt_no}`
    form.value.amount = ''
    form.value.reference = ''
    form.value.remarks = ''
    await load()
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to record courier collection.'
  } finally {
    saving.value = false
  }
}

onMounted(async () => { await loadLookups(); await load() })
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold text-ink-900">Courier Due Collection</h1>
          <p class="text-xs text-ink-500">Record courier COD settlements by category</p>
        </div>
        <div class="flex gap-2">
          <BaseButton v-if="mode !== 'add' && auth.can('courier_collections.create')" @click="router.push('/due-collections/courier?mode=add')">
            <Plus :size="15" /> Add Courier Due Collection
          </BaseButton>
          <BaseButton v-if="mode === 'add'" variant="secondary" @click="router.push('/due-collections/courier?mode=list')">
            Courier Collection List
          </BaseButton>
        </div>
      </div>

      <BaseAlert v-if="error" tone="danger">{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success">{{ success }}</BaseAlert>

      <BaseCard v-if="mode === 'add'">
        <FormSection title="Courier Collection Details">
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BaseSelect v-model="form.courier_id" label="Courier" :options="couriers" required />
            <BaseDatePicker v-model="form.collection_date" label="Collection Date" required />
            <BaseSelect v-model="form.warehouse_id" label="Warehouse" :options="warehouses" required />
            <BaseSelect v-model="form.courier_category_id" label="Category" :options="categories" required />
            <BaseInput v-model="form.amount" type="number" step="0.01" label="Collection Amount" required />
            <BaseSelect v-model="form.payment_method_id" label="Payment Method" :options="paymentMethods" />
            <BaseInput v-model="form.reference" label="Transaction Reference" />
            <BaseInput v-model="form.remarks" label="Remarks" class="sm:col-span-2" />
          </div>
          <div class="mt-4 flex justify-end">
            <BaseButton :loading="saving" @click="save">Save Collection</BaseButton>
          </div>
        </FormSection>
      </BaseCard>

      <BaseCard v-else>
        <div class="mb-3">
          <input v-model="search" type="search" placeholder="Search receipt or reference…" class="w-full max-w-sm rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring" @keyup.enter="load" />
        </div>
        <BaseTable :columns="columns" :rows="mappedRows" :loading="loading" :searchable="false">
          <template #cell-amount="{ value }">{{ Number(value).toLocaleString() }}</template>
        </BaseTable>
      </BaseCard>
    </div>
  </AppShell>
</template>
