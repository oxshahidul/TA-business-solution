<script setup>
import { computed } from 'vue'

const props = defineProps({ invoice: { type: Object, required: true } })

const sale = computed(() => props.invoice.sale ?? {})
const company = computed(() => props.invoice.company ?? {})
const settings = computed(() => props.invoice.invoice_settings ?? {})
const money = (value) => Number(value ?? 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

function print() { window.print() }
</script>

<template>
  <div>
    <div class="mb-4 flex justify-end no-print">
      <button type="button" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700" @click="print">
        Print invoice
      </button>
    </div>

    <div class="print-area mx-auto max-w-3xl bg-white p-8 text-ink-900">
      <div class="flex items-start justify-between border-b border-ink-200 pb-5">
        <div class="flex items-center gap-3">
          <img v-if="settings.logo_path || company.logo_path" :src="`/storage/${settings.logo_path || company.logo_path}`" alt="Logo" class="h-14 w-14 object-contain" />
          <div>
            <h1 class="text-xl font-semibold">{{ settings.company_name || company.trading_name || company.legal_name || 'Company' }}</h1>
            <p class="mt-1 whitespace-pre-line text-xs text-ink-500">{{ settings.address || company.address }}</p>
            <p class="text-xs text-ink-500">{{ settings.phone || company.phone }} · {{ settings.email || company.email }}</p>
            <p v-if="settings.tax_id || company.tax_id" class="text-xs text-ink-500">Tax ID: {{ settings.tax_id || company.tax_id }}</p>
          </div>
        </div>
        <div class="text-right">
          <h2 class="text-lg font-semibold uppercase tracking-wide text-primary-700">Invoice</h2>
          <p class="mt-1 font-medium">{{ sale.invoice_no }}</p>
          <p class="text-xs text-ink-500">Date: {{ sale.sale_date }}</p>
          <p v-if="sale.warehouse" class="text-xs text-ink-500">Warehouse: {{ sale.warehouse.name }}</p>
        </div>
      </div>

      <div class="mt-5 grid grid-cols-2 gap-6">
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Bill to</p>
          <p class="mt-1 text-sm font-medium">{{ sale.customer?.name }}</p>
        </div>
        <div v-if="sale.courier_enabled" class="text-right">
          <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Courier</p>
          <p class="mt-1 text-sm">{{ sale.courier?.name }}</p>
          <p class="text-xs text-ink-500">Tracking: {{ sale.shipments?.[0]?.tracking_no || '—' }}</p>
        </div>
      </div>

      <table class="mt-6 w-full text-left text-sm">
        <thead>
          <tr class="border-y border-ink-200 bg-ink-50 text-[11px] uppercase tracking-wide text-ink-500">
            <th class="px-2 py-2">#</th>
            <th class="px-2 py-2">Product</th>
            <th class="px-2 py-2 text-right">Qty</th>
            <th class="px-2 py-2 text-right">Unit price</th>
            <th class="px-2 py-2 text-right">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in sale.items" :key="item.id" class="border-b border-ink-100">
            <td class="px-2 py-2 text-ink-400">{{ index + 1 }}</td>
            <td class="px-2 py-2">{{ item.product_name }}</td>
            <td class="px-2 py-2 text-right">{{ Number(item.quantity).toLocaleString() }}</td>
            <td class="px-2 py-2 text-right">{{ money(item.unit_price) }}</td>
            <td class="px-2 py-2 text-right">{{ money(item.line_total) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="mt-5 ml-auto w-full max-w-xs space-y-1 text-sm">
        <div class="flex justify-between"><span class="text-ink-500">Subtotal</span><span>{{ money(sale.subtotal) }}</span></div>
        <div class="flex justify-between"><span class="text-ink-500">Discount</span><span>- {{ money(sale.discount_amount) }}</span></div>
        <div v-if="settings.show_tax" class="flex justify-between"><span class="text-ink-500">Tax</span><span>{{ money(sale.tax_amount) }}</span></div>
        <div class="flex justify-between border-t border-ink-200 pt-2 text-base font-semibold"><span>Total</span><span>{{ money(sale.total_amount) }}</span></div>
        <div class="flex justify-between text-emerald-700"><span>Received</span><span>{{ money(sale.received_amount) }}</span></div>
        <div class="flex justify-between text-red-600"><span>Due</span><span>{{ money(sale.due_amount) }}</span></div>
      </div>

      <p v-if="settings.footer_note" class="mt-8 whitespace-pre-line border-t border-ink-100 pt-4 text-xs text-ink-500">{{ settings.footer_note }}</p>
      <p v-if="settings.terms" class="mt-2 whitespace-pre-line text-xs text-ink-400">{{ settings.terms }}</p>
    </div>
  </div>
</template>

<style scoped>
@media print {
  body * { visibility: hidden; }
  .print-area, .print-area * { visibility: visible; }
  .print-area { position: absolute; left: 0; top: 0; width: 100%; padding: 0; }
  .no-print { display: none; }
  @page { size: A4; margin: 15mm; }
}
</style>
