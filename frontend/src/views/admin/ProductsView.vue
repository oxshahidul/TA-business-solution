<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Pencil, Plus, Power } from '@lucide/vue'
import { adminApi } from '../../api/admin'
import { useAuthStore } from '../../stores/auth'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseDrawer from '../../components/ui/BaseDrawer.vue'
import BaseInput from '../../components/ui/BaseInput.vue'
import BaseSelect from '../../components/ui/BaseSelect.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import ConfirmDialog from '../../components/ui/ConfirmDialog.vue'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()

const rows = ref([])
const options = ref({ categories: [], sub_categories: [], units: [] })
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const search = ref('')
const drawer = ref(false)
const editing = ref(null)
const form = ref({})
const errors = ref({})
const imageFile = ref(null)
const pendingDeactivate = ref(null)

const columns = [
  { key: 'code', label: 'Code', sortable: true },
  { key: 'name', label: 'Product', sortable: true },
  { key: 'category', label: 'Category' },
  { key: 'unit', label: 'Unit' },
  { key: 'reorder_level', label: 'Reorder' },
  { key: 'is_active', label: 'Status', align: 'center' },
]

const canCreate = computed(() => auth.can('products.create'))
const canEdit = computed(() => auth.can('products.edit'))
const canDelete = computed(() => auth.can('products.delete'))

async function load() {
  loading.value = true
  try {
    const [{ data }, cats, subs, units] = await Promise.all([
      adminApi.list('products', { search: search.value, per_page: 50 }),
      adminApi.list('categories', { per_page: 500, is_active: 1 }),
      adminApi.list('sub-categories', { per_page: 500, is_active: 1 }),
      adminApi.list('units', { per_page: 500, is_active: 1 }),
    ])
    rows.value = data.data.data
    options.value = {
      categories: cats.data.data.data.map((item) => ({ value: item.id, label: item.name })),
      sub_categories: subs.data.data.data.map((item) => ({ value: item.id, label: item.name })),
      units: units.data.data.data.map((item) => ({ value: item.id, label: item.name })),
    }
  } catch (e) {
    error.value = e.message || 'Unable to load products.'
  } finally {
    loading.value = false
  }
}

function displayRows() {
  return rows.value.map((row) => ({
    ...row,
    category: options.value.categories.find((o) => o.value === row.category_id)?.label ?? '—',
    unit: options.value.units.find((o) => o.value === row.unit_id)?.label ?? '—',
  }))
}

function openCreate() {
  editing.value = null
  form.value = { reorder_level: 0 }
  errors.value = {}
  imageFile.value = null
  drawer.value = true
}

function openEdit(row) {
  editing.value = row
  form.value = { ...row }
  errors.value = {}
  imageFile.value = null
  drawer.value = true
}

async function save(addAnother = false) {
  saving.value = true
  errors.value = {}
  try {
    const payload = form.value instanceof FormData ? form.value : new FormData()
    if (!(form.value instanceof FormData)) {
      Object.entries(form.value).forEach(([key, value]) => {
        if (['id', 'tenant_id', 'code', 'current_balance', 'created_at', 'updated_at', 'deleted_at', 'image_path', 'category', 'unit'].includes(key)) return
        if (value !== null && value !== undefined) payload.append(key, value)
      })
    }
    if (imageFile.value) payload.append('image', imageFile.value)

    if (editing.value) await adminApi.update('products', editing.value.id, payload)
    else await adminApi.create('products', payload)

    await load()
    if (addAnother) {
      editing.value = null
      form.value = { reorder_level: 0 }
      imageFile.value = null
      errors.value = {}
    } else {
      drawer.value = false
    }
  } catch (e) {
    errors.value = e.errors ?? {}
    if (!Object.keys(errors.value).length) error.value = e.message || 'Unable to save product.'
  } finally {
    saving.value = false
  }
}

async function confirmDeactivate() {
  await adminApi.deactivate('products', pendingDeactivate.value.id)
  pendingDeactivate.value = null
  await load()
}

onMounted(() => {
  load()
  if (route.query.create === '1' && canCreate.value) openCreate()
})
watch(() => ui.tenantVersion, load)
watch(search, load)
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">{{ route.query.create === '1' ? 'Add Product' : 'Product List' }}</h1>
          <p class="mt-1 text-xs text-ink-500">Product code is generated automatically and is unique per company.</p>
        </div>
        <BaseButton v-if="canCreate" @click="openCreate"><Plus :size="15" /> Add Product</BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>

      <div class="card-surface p-3">
        <input v-model="search" type="search" placeholder="Search by name or code…" class="w-full max-w-sm rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring" />
      </div>

      <BaseTable :columns="columns" :rows="displayRows()" :loading="loading" :searchable="false">
        <template #cell-is_active="{ value }"><BaseBadge :tone="value ? 'success' : 'neutral'" dot>{{ value ? 'Active' : 'Inactive' }}</BaseBadge></template>
        <template #cell-reorder_level="{ value }">{{ Number(value ?? 0).toLocaleString() }}</template>
        <template #actions="{ row }">
          <div class="inline-flex gap-1">
            <BaseButton v-if="canEdit" variant="ghost" size="sm" @click="openEdit(row)"><Pencil :size="14" /> Edit</BaseButton>
            <BaseButton v-if="canDelete && row.is_active" variant="ghost" size="sm" @click="pendingDeactivate = row"><Power :size="14" /> Deactivate</BaseButton>
          </div>
        </template>
      </BaseTable>

      <BaseDrawer v-model="drawer" :title="editing ? 'Edit Product' : 'Add Product'" width="w-[480px]">
        <div class="space-y-4">
          <BaseInput v-model="form.name" label="Product name" required :error="errors.name" />
          <div class="grid grid-cols-2 gap-4">
            <BaseSelect v-model="form.category_id" :options="options.categories" label="Category" :error="errors.category_id" />
            <BaseSelect v-model="form.sub_category_id" :options="options.sub_categories" label="Subcategory" :error="errors.sub_category_id" />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <BaseSelect v-model="form.unit_id" :options="options.units" label="Unit" :error="errors.unit_id" />
            <BaseInput v-model="form.reorder_level" label="Reorder level" type="number" :error="errors.reorder_level" />
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-medium text-ink-700">Product image</label>
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink-300 px-4 py-3 text-xs text-ink-500 hover:border-primary-400">
              <Plus :size="16" class="text-primary-500" />
              {{ imageFile?.name ?? (editing?.image_path ? 'Replace image' : 'Choose image (JPG/PNG)') }}
              <input type="file" accept="image/*" class="hidden" @change="imageFile = $event.target.files[0]" />
            </label>
            <p v-if="errors.image" class="mt-1 text-xs text-red-600">{{ errors.image }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-xs font-medium text-ink-700">Remarks</label>
            <textarea v-model="form.remarks" rows="3" class="w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring" />
          </div>
          <p v-if="editing" class="text-xs text-ink-400">Code: {{ editing.code }}</p>
        </div>
        <template #footer>
          <div class="flex flex-wrap justify-end gap-2">
            <BaseButton variant="secondary" @click="drawer = false">Cancel</BaseButton>
            <BaseButton v-if="!editing" variant="subtle" :loading="saving" @click="save(true)">Save & Add Another</BaseButton>
            <BaseButton :loading="saving" @click="save(false)">{{ editing ? 'Save changes' : 'Save' }}</BaseButton>
          </div>
        </template>
      </BaseDrawer>

      <ConfirmDialog
        :model-value="Boolean(pendingDeactivate)"
        title="Deactivate this product?"
        :message="`${pendingDeactivate?.name ?? 'This product'} will be deactivated. Historical sales and purchases remain intact.`"
        confirm-label="Deactivate"
        @update:model-value="pendingDeactivate = null"
        @confirm="confirmDeactivate"
      />
    </div>
  </AppShell>
</template>
