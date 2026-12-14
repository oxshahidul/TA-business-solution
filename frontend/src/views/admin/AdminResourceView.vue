<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Pencil, Plus, Power } from '@lucide/vue'
import { adminApi } from '../../api/admin'
import { resources, sourceLabels } from '../../config/adminResources'
import { useAuthStore } from '../../stores/auth'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseBadge from '../../components/ui/BaseBadge.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseDrawer from '../../components/ui/BaseDrawer.vue'
import BaseTable from '../../components/ui/BaseTable.vue'
import ConfirmDialog from '../../components/ui/ConfirmDialog.vue'
import ResourceForm from '../../components/admin/ResourceForm.vue'

const props = defineProps({ resource: { type: String, required: true } })
const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()

const config = computed(() => resources[props.resource] ?? { columns: [], fields: [], title: props.resource })
const rows = ref([])
const options = ref({})
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const search = ref('')
const drawer = ref(false)
const editing = ref(null)
const form = ref({})
const errors = ref({})
const pendingDeactivate = ref(null)

const canCreate = computed(() => auth.can(`${config.value.permission ?? props.resource.replaceAll('-', '_')}.create`))
const canEdit = computed(() => auth.can(`${config.value.permission ?? props.resource.replaceAll('-', '_')}.edit`))
const canDelete = computed(() => auth.can(`${config.value.permission ?? props.resource.replaceAll('-', '_')}.delete`))

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await adminApi.list(props.resource, { search: search.value, per_page: 50 })
    rows.value = data.data.data
  } catch (e) {
    error.value = e.message || 'Unable to load records.'
  } finally {
    loading.value = false
  }
}

async function loadOptions() {
  for (const source of config.value.sources ?? []) {
    try {
      const { data } = await adminApi.list(source, { per_page: 500, is_active: 1 })
      options.value[source] = data.data.data.map((item) => ({ value: item.id, label: item.name }))
    } catch {
      options.value[source] = []
    }
  }
}

function openCreate() {
  editing.value = null
  form.value = {}
  errors.value = {}
  drawer.value = true
}

function openEdit(row) {
  editing.value = row
  form.value = { ...row }
  errors.value = {}
  drawer.value = true
}

async function save() {
  saving.value = true
  errors.value = {}
  try {
    const payload = { ...form.value }
    delete payload.id
    delete payload.tenant_id
    delete payload.code
    delete payload.current_balance
    delete payload.created_at
    delete payload.updated_at
    delete payload.deleted_at
    delete payload.image_path

    if (editing.value) {
      await adminApi.update(props.resource, editing.value.id, payload)
    } else {
      await adminApi.create(props.resource, payload)
    }
    drawer.value = false
    await load()
  } catch (e) {
    errors.value = e.errors ?? {}
    if (!Object.keys(errors.value).length) error.value = e.message || 'Unable to save.'
  } finally {
    saving.value = false
  }
}

async function confirmDeactivate() {
  if (!pendingDeactivate.value) return
  try {
    await adminApi.deactivate(props.resource, pendingDeactivate.value.id)
    pendingDeactivate.value = null
    await load()
  } catch (e) {
    error.value = e.message || 'Unable to deactivate record.'
  }
}

onMounted(() => {
  load()
  loadOptions()
  if (route.query.create === '1' && canCreate.value) openCreate()
})
watch(() => props.resource, () => { load(); loadOptions() })
watch(() => ui.tenantVersion, () => { load(); loadOptions() })
watch(search, () => load())
</script>

<template>
  <AppShell>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-xl font-semibold tracking-tight text-ink-900">
            {{ route.query.create === '1' ? `Add ${config.title.replace(/s$/, '')}` : config.title }}
          </h1>
          <p class="mt-1 text-xs text-ink-500">Create, edit and deactivate records. Transaction history is always preserved.</p>
        </div>
        <BaseButton v-if="canCreate" @click="openCreate"><Plus :size="15" /> Add new</BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>

      <div class="card-surface p-3">
        <input
          v-model="search"
          type="search"
          placeholder="Search records…"
          class="w-full max-w-sm rounded-lg border border-ink-200 px-3 py-2 text-sm focus-ring"
        />
      </div>

      <BaseTable :columns="config.columns" :rows="rows" :loading="loading" :searchable="false">
        <template #cell-is_active="{ value }">
          <BaseBadge :tone="value ? 'success' : 'neutral'" dot>{{ value ? 'Active' : 'Inactive' }}</BaseBadge>
        </template>
        <template #cell-current_balance="{ value }">{{ Number(value ?? 0).toLocaleString() }}</template>
        <template #actions="{ row }">
          <div class="inline-flex gap-1">
            <BaseButton v-if="canEdit" variant="ghost" size="sm" @click="openEdit(row)"><Pencil :size="14" /> Edit</BaseButton>
            <BaseButton v-if="canDelete && row.is_active" variant="ghost" size="sm" @click="pendingDeactivate = row">
              <Power :size="14" /> Deactivate
            </BaseButton>
          </div>
        </template>
      </BaseTable>

      <BaseDrawer v-model="drawer" :title="editing ? `Edit ${config.title}` : `Add ${config.title}`">
        <ResourceForm
          v-model="form"
          :fields="config.fields"
          :options="options"
          :errors="errors"
          :columns="1"
        />
        <template #footer>
          <div class="flex justify-end gap-2">
            <BaseButton variant="secondary" @click="drawer = false">Cancel</BaseButton>
            <BaseButton :loading="saving" @click="save">{{ editing ? 'Save changes' : 'Save' }}</BaseButton>
          </div>
        </template>
      </BaseDrawer>

      <ConfirmDialog
        :model-value="Boolean(pendingDeactivate)"
        title="Deactivate this record?"
        :message="`${pendingDeactivate?.name ?? 'This record'} will be deactivated. It will remain available for historical transactions.`"
        confirm-label="Deactivate"
        @update:model-value="pendingDeactivate = null"
        @confirm="confirmDeactivate"
      />
    </div>
  </AppShell>
</template>
