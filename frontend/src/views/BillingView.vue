<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  AlertCircle,
  Calendar,
  CheckCircle2,
  Clock,
  Download,
  FileSpreadsheet,
  FileText,
  Filter,
  Loader2,
  Receipt,
  Search,
} from '@lucide/vue'
import AppShell from '../components/AppShell.vue'
import StatusPill from '../components/StatusPill.vue'
import { adminApi } from '../api/client'

const loading = ref(true)
const actionLoading = ref(null)
const error = ref('')
const notice = ref('')

// Data billings
const billings = ref([])
const statusFilter = ref('')
const searchQuery = ref('')

async function loadBillings() {
  loading.value = true
  error.value = ''
  try {
    const params = { per_page: 100 }
    if (statusFilter.value) params.status = statusFilter.value
    const res = await adminApi.billings(params)
    billings.value = res || []
  } catch (e) {
    error.value = e.message || 'Gagal memuat data tagihan'
  } finally {
    loading.value = false
  }
}

const filteredBillings = computed(() => {
  return (billings.value || []).filter((b) => {
    if (searchQuery.value) {
      const q = searchQuery.value.toLowerCase()
      const inv = (b.invoice_number || '').toLowerCase()
      const resi = (b.shipment?.tracking_number || '').toLowerCase()
      const supplier = (b.supplier?.name || '').toLowerCase()
      return inv.includes(q) || resi.includes(q) || supplier.includes(q)
    }
    return true
  })
})

async function downloadBillingCsv() {
  try {
    const params = {}
    if (statusFilter.value) params.status = statusFilter.value
    const blob = await adminApi.exportBillingsCsv(params)
    const filename = `laporan-tagihan-${new Date().toISOString().slice(0, 10)}.csv`

    const url = window.URL.createObjectURL(new Blob([blob], { type: 'text/csv;charset=utf-8;' }))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    window.URL.revokeObjectURL(url)

    notice.value = `Data tagihan berhasil diekspor ke ${filename}!`
  } catch (e) {
    error.value = e.message || 'Gagal mengunduh CSV tagihan'
  }
}

function formatRupiah(num) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num || 0)
}

function formatDate(dateStr) {
  if (!dateStr) return '-'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(dateStr))
}

onMounted(loadBillings)
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <span class="eyebrow">KEUANGAN & KAS PICKUP</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Billing & Kas Pembayaran COD Pickup</h1>
        <p class="mt-2 text-sm text-slate-500">
          Monitoring tagihan ongkir pengiriman. Pembayaran ongkir ditagih tunai (COD) oleh kurir saat menjemput paket dari pengirim dan tercatat lunas otomatis.
        </p>
      </div>

      <button
        @click="downloadBillingCsv"
        class="secondary-btn flex items-center gap-2 text-xs"
      >
        <FileSpreadsheet :size="16" class="text-emerald-600" />
        <span>Ekspor Rekap Tagihan ke CSV/Excel</span>
      </button>
    </div>

    <div v-if="error" class="alert-error mt-6">{{ error }}</div>
    <div v-if="notice" class="alert-success mt-6 flex items-center gap-2">
      <CheckCircle2 :size="18" class="shrink-0" />
      <span>{{ notice }}</span>
    </div>

    <!-- Search & Filter Controls -->
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
      <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-2">
          <button
            @click="statusFilter = ''; loadBillings()"
            class="rounded-lg px-3 py-1.5 font-semibold transition"
            :class="statusFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
          >
            Semua Invoice
          </button>
          <button
            @click="statusFilter = 'unpaid'; loadBillings()"
            class="rounded-lg px-3 py-1.5 font-semibold transition"
            :class="statusFilter === 'unpaid' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100'"
          >
            Menunggu Pembayaran (Unpaid)
          </button>
          <button
            @click="statusFilter = 'paid'; loadBillings()"
            class="rounded-lg px-3 py-1.5 font-semibold transition"
            :class="statusFilter === 'paid' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
          >
            Lunas (Paid)
          </button>
        </div>

        <div class="relative w-full sm:w-64">
          <Search :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            v-model="searchQuery"
            placeholder="Cari nomor invoice, resi, pengirim..."
            class="input pl-9 text-xs"
          />
        </div>
      </div>
    </section>

    <!-- Table -->
    <div v-if="loading" class="mt-6 h-64 animate-pulse rounded-2xl bg-slate-200" />
    <article v-else class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-slate-100 bg-slate-50/70 text-slate-500">
              <th class="px-4 py-3 font-semibold">No Invoice & Resi</th>
              <th class="px-4 py-3 font-semibold">Pengirim (Supplier)</th>
              <th class="px-4 py-3 font-semibold">Jumlah Tagihan</th>
              <th class="px-4 py-3 font-semibold text-center">Status Pembayaran</th>
              <th class="px-4 py-3 font-semibold">Referensi Bayar & Catatan Kas</th>
              <th class="px-4 py-3 font-semibold text-right">Tgl Invoice</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="b in filteredBillings"
              :key="b.id"
              class="hover:bg-slate-50/50 transition"
            >
              <td class="px-4 py-3.5">
                <span class="font-mono font-bold text-slate-900 block">{{ b.invoice_number }}</span>
                <span class="text-slate-500 font-mono text-[11px]">Resi: {{ b.shipment?.tracking_number || '-' }}</span>
              </td>
              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-900">{{ b.supplier?.name || '-' }}</div>
                <div class="text-slate-400 text-[11px]">{{ b.supplier?.email || '-' }}</div>
              </td>
              <td class="px-4 py-3.5 font-bold text-slate-900">
                {{ formatRupiah(b.amount) }}
              </td>
              <td class="px-4 py-3.5 text-center">
                <span
                  class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                  :class="b.status === 'paid' || b.status?.value === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                >
                  {{ (b.status === 'paid' || b.status?.value === 'paid') ? 'Lunas (COD)' : 'Menunggu Pickup' }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-slate-600">
                <div class="font-mono font-semibold text-emerald-700" v-if="b.payment_reference">{{ b.payment_reference }}</div>
                <div v-else class="text-slate-400 font-mono">-</div>
                <div v-if="b.notes" class="text-[11px] text-slate-500 mt-0.5 truncate max-w-sm" :title="b.notes">{{ b.notes }}</div>
              </td>
              <td class="px-4 py-3.5 text-slate-500 text-right">
                {{ formatDate(b.created_at) }}
              </td>
            </tr>
            <tr v-if="filteredBillings.length === 0">
              <td colspan="6" class="py-8 text-center text-slate-400">
                Tidak ada data tagihan yang sesuai dengan filter.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </article>
  </AppShell>
</template>
