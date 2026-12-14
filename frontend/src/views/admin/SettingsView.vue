<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Save, Settings2 } from '@lucide/vue'
import { adminApi } from '../../api/admin'
import { useUiStore } from '../../stores/ui'
import AppShell from '../../components/layout/AppShell.vue'
import BaseAlert from '../../components/ui/BaseAlert.vue'
import BaseButton from '../../components/ui/BaseButton.vue'
import BaseCard from '../../components/ui/BaseCard.vue'
import BaseInput from '../../components/ui/BaseInput.vue'

const props = defineProps({ section: { type: String, required: true } })
const ui = useUiStore()

const form = ref({})
const sequences = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')

const titles = {
  company: 'Company Profile',
  invoice: 'Invoice Configuration',
  tax: 'Tax / VAT Configuration',
  numbering: 'Numbering Configuration',
}
const title = computed(() => titles[props.section] ?? 'Configuration')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await adminApi.setting(props.section)
    if (props.section === 'numbering') sequences.value = data.data
    else form.value = { ...(data.data ?? {}) }
  } catch (e) {
    error.value = e.message || 'Unable to load configuration.'
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  error.value = ''
  success.value = ''
  try {
    if (props.section === 'numbering') {
      await adminApi.saveSetting('numbering', {
        sequences: sequences.value.map((s) => ({
          id: s.id, prefix: s.prefix, suffix: s.suffix, padding: Number(s.padding), next_value: Number(s.next_value),
        })),
      })
    } else {
      const payload = { ...form.value }
      delete payload.id; delete payload.tenant_id; delete payload.created_at; delete payload.updated_at
      await adminApi.saveSetting(props.section, payload)
    }
    success.value = 'Configuration saved.'
    await load()
  } catch (e) {
    error.value = e.message || 'Unable to save configuration.'
  } finally {
    saving.value = false
  }
}

onMounted(load)
watch(() => props.section, load)
watch(() => ui.tenantVersion, load)
</script>

<template>
  <AppShell>
    <div class="mx-auto max-w-4xl space-y-4">
      <div>
        <h1 class="text-xl font-semibold tracking-tight text-ink-900">{{ title }}</h1>
        <p class="mt-1 text-xs text-ink-500">Changes apply only to the selected company.</p>
      </div>

      <BaseAlert v-if="error" tone="danger" dismissible>{{ error }}</BaseAlert>
      <BaseAlert v-if="success" tone="success" dismissible>{{ success }}</BaseAlert>

      <BaseCard v-if="loading" title="Loading configuration…"><p class="text-xs text-ink-400">Please wait.</p></BaseCard>

      <BaseCard v-else :title="title">
        <div v-if="section === 'numbering'" class="space-y-3">
          <div v-for="sequence in sequences" :key="sequence.id" class="grid grid-cols-1 gap-3 rounded-lg border border-ink-100 p-3 sm:grid-cols-4">
            <div>
              <p class="text-[11px] font-medium text-ink-500">Document</p>
              <p class="mt-1 text-sm capitalize">{{ sequence.key.replaceAll('_', ' ') }}</p>
            </div>
            <BaseInput v-model="sequence.prefix" label="Prefix" />
            <BaseInput v-model="sequence.padding" label="Padding" type="number" />
            <BaseInput v-model="sequence.next_value" label="Next value" type="number" />
          </div>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2">
          <template v-if="section === 'company'">
            <BaseInput v-model="form.legal_name" label="Legal name" />
            <BaseInput v-model="form.trading_name" label="Trading name" />
            <BaseInput v-model="form.phone" label="Phone" />
            <BaseInput v-model="form.email" label="Email" type="email" />
            <BaseInput v-model="form.tax_id" label="Tax / VAT registration" />
            <BaseInput v-model="form.currency" label="Currency" />
            <BaseInput v-model="form.fiscal_year_start_month" label="Fiscal year start month" type="number" />
            <div class="sm:col-span-2">
              <BaseInput v-model="form.address" label="Address" />
            </div>
          </template>

          <template v-else-if="section === 'invoice'">
            <BaseInput v-model="form.company_name" label="Company name on invoice" />
            <BaseInput v-model="form.phone" label="Phone" />
            <BaseInput v-model="form.email" label="Email" type="email" />
            <BaseInput v-model="form.tax_id" label="Tax ID" />
            <div class="sm:col-span-2">
              <BaseInput v-model="form.address" label="Address" />
              <div class="mt-4">
                <BaseInput v-model="form.footer_note" label="Footer note" />
              </div>
              <div class="mt-4">
                <BaseInput v-model="form.terms" label="Terms & conditions" />
              </div>
              <label class="mt-4 flex items-center gap-2 text-xs text-ink-700">
                <input v-model="form.show_tax" type="checkbox" class="h-4 w-4 rounded border-ink-300 text-primary-600" />
                Show tax columns on invoices
              </label>
            </div>
          </template>

          <template v-else-if="section === 'tax'">
            <label class="flex items-center gap-2 text-xs text-ink-700">
              <input v-model="form.enabled" type="checkbox" class="h-4 w-4 rounded border-ink-300 text-primary-600" />
              Enable VAT / tax
            </label>
            <BaseInput v-model="form.name" label="Tax name" />
            <BaseInput v-model="form.rate" label="Default rate (%)" type="number" />
            <BaseInput v-model="form.registration_no" label="Registration number" />
            <p class="sm:col-span-2 text-xs text-ink-400">Tax is disabled by default. When enabled, sales and purchases post tax liability entries.</p>
          </template>
        </div>

        <template #actions>
          <BaseButton :loading="saving" @click="save"><Save :size="15" /> Save changes</BaseButton>
        </template>
      </BaseCard>

      <p class="flex items-center gap-2 text-[11px] text-ink-400"><Settings2 :size="13" /> Administrative settings are tenant-isolated and audit-tracked.</p>
    </div>
  </AppShell>
</template>
