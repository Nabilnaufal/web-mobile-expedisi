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
  RefreshCw,
  Search,
  TrendingUp,
  Truck,
} from '@lucide/vue'
import AppShell from '../components/AppShell.vue'
import StatusPill from '../components/StatusPill.vue'
import { adminApi } from '../api/client'

const loading = ref(true)
const exportLoading = ref(false)
const error = ref('')
const notice = ref('')

const activeTab = ref('shipments') // 'shipments' | 'billings' | 'performance'

// Filters
const startDate = ref('')
const endDate = ref('')
const statusFilter = ref('')

// Data
const shipmentReport = ref(null)
const billingReport = ref(null)
const performanceReport = ref(null)

async function loadReports() {
  loading.value = true
  error.value = ''
  try {
    const params = {}
    if (startDate.value) params.start_date = startDate.value
    if (endDate.value) params.end_date = endDate.value

    const [shipments, billings, performance] = await Promise.all([
      adminApi.shipmentReport(params),
      adminApi.billingReport(params),
      adminApi.deliveryPerformanceReport(params),
    ])

    shipmentReport.value = shipments
    billingReport.value = billings
    performanceReport.value = performance
  } catch (e) {
    error.value = e.message || 'Gagal memuat data laporan.'
  } finally {
    loading.value = false
  }
}

async function downloadCsv(type) {
  exportLoading.value = true
  error.value = ''
  notice.value = ''
  try {
    const params = {}
    if (startDate.value) params.start_date = startDate.value
    if (endDate.value) params.end_date = endDate.value
    if (statusFilter.value) params.status = statusFilter.value

    let blob
    let defaultFilename = ''

    if (type === 'shipments') {
      blob = await adminApi.exportShipmentsCsv(params)
      defaultFilename = `laporan-pengiriman-${new Date().toISOString().slice(0, 10)}.csv`
    } else {
      blob = await adminApi.exportBillingsCsv(params)
      defaultFilename = `laporan-tagihan-${new Date().toISOString().slice(0, 10)}.csv`
    }

    // Trigger browser download
    const url = window.URL.createObjectURL(new Blob([blob], { type: 'text/csv;charset=utf-8;' }))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', defaultFilename)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    window.URL.revokeObjectURL(url)

    notice.value = `File ${defaultFilename} berhasil diunduh!`
  } catch (e) {
    error.value = e.message || 'Gagal mengunduh laporan CSV/Excel.'
  } finally {
    exportLoading.value = false
  }
}

function formatRupiah(num) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num || 0)
}

onMounted(loadReports)
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <span class="eyebrow">PUSAT KENDALI KEPALA GUDANG</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Laporan & Ekspor Data</h1>
        <p class="mt-2 text-sm text-slate-500">
          Analisis ringkasan pengiriman, performa ketepatan kurir, serta ekspor file CSV/Excel untuk pembukuan.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          @click="downloadCsv('shipments')"
          :disabled="exportLoading"
          class="secondary-btn flex items-center gap-2 text-xs"
          title="Unduh data seluruh pengiriman ke CSV / Excel"
        >
          <FileSpreadsheet :size="16" class="text-emerald-600" />
          <span>{{ exportLoading ? 'Memproses...' : 'Download CSV Pengiriman' }}</span>
        </button>

        <button
          @click="downloadCsv('billings')"
          :disabled="exportLoading"
          class="primary-btn flex items-center gap-2 text-xs"
          title="Unduh seluruh tagihan & invoice ke CSV / Excel"
        >
          <Download :size="16" />
          <span>{{ exportLoading ? 'Memproses...' : 'Download CSV Tagihan' }}</span>
        </button>
      </div>
    </div>

    <div v-if="error" class="alert-error mt-6">{{ error }}</div>
    <div v-if="notice" class="alert-success mt-6 flex items-center gap-2">
      <CheckCircle2 :size="18" class="shrink-0" />
      <span>{{ notice }}</span>
    </div>

    <!-- Filter Bar -->
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
      <form @submit.prevent="loadReports" class="flex flex-wrap items-center gap-3 text-xs">
        <div class="flex items-center gap-2">
          <Calendar :size="16" class="text-slate-400" />
          <span class="font-semibold text-slate-700">Periode:</span>
        </div>
        <input
          v-model="startDate"
          type="date"
          class="input w-auto text-xs py-1.5"
          placeholder="Mulai tanggal"
        />
        <span class="text-slate-400">s/d</span>
        <input
          v-model="endDate"
          type="date"
          class="input w-auto text-xs py-1.5"
          placeholder="Sampai tanggal"
        />

        <button type="submit" :disabled="loading" class="primary-btn py-1.5 text-xs">
          <Filter :size="14" />
          <span>Terapkan Filter</span>
        </button>

        <button
          type="button"
          @click="startDate = ''; endDate = ''; loadReports()"
          class="secondary-btn py-1.5 text-xs"
        >
          Reset Filter
        </button>
      </form>
    </section>

    <!-- Navigation Tabs -->
    <div class="mt-6 flex border-b border-slate-200 text-xs font-semibold">
      <button
        @click="activeTab = 'shipments'"
        class="border-b-2 px-5 py-3 transition flex items-center gap-2"
        :class="activeTab === 'shipments' ? 'border-teal-600 text-teal-800 font-bold' : 'border-transparent text-slate-500 hover:text-slate-800'"
      >
        <Truck :size="16" />
        Ringkasan Pengiriman Paket
      </button>

      <button
        @click="activeTab = 'billings'"
        class="border-b-2 px-5 py-3 transition flex items-center gap-2"
        :class="activeTab === 'billings' ? 'border-teal-600 text-teal-800 font-bold' : 'border-transparent text-slate-500 hover:text-slate-800'"
      >
        <FileText :size="16" />
        Pendapatan & Tagihan Invoice
      </button>

      <button
        @click="activeTab = 'performance'"
        class="border-b-2 px-5 py-3 transition flex items-center gap-2"
        :class="activeTab === 'performance' ? 'border-teal-600 text-teal-800 font-bold' : 'border-transparent text-slate-500 hover:text-slate-800'"
      >
        <TrendingUp :size="16" />
        Performa Pengantaran Kurir
      </button>
    </div>

    <div v-if="loading" class="mt-8 h-64 animate-pulse rounded-2xl bg-slate-200" />

    <!-- TAB 1: SHIPMENTS REPORT -->
    <div v-else-if="activeTab === 'shipments' && shipmentReport" class="mt-6 space-y-6">
      <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Total Pengiriman Tercatat</span>
          <div class="mt-2 text-2xl font-black text-slate-900">
            {{ shipmentReport.summary?.total_shipments || 0 }} <span class="text-sm font-normal text-slate-500">paket</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Total Berat Tonase</span>
          <div class="mt-2 text-2xl font-black text-teal-700">
            {{ shipmentReport.summary?.total_weight_kg || 0 }} <span class="text-sm font-normal text-slate-500">kg</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Total Omzet / Biaya Ongkir</span>
          <div class="mt-2 text-2xl font-black text-emerald-700">
            {{ formatRupiah(shipmentReport.summary?.total_shipping_cost) }}
          </div>
        </div>
      </div>

      <!-- Breakdown by status -->
      <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="font-bold text-slate-900 text-sm">Distribusi Paket Berdasarkan Status</h3>
        <p class="text-xs text-slate-500 mt-0.5">Jumlah kuantiti paket pada setiap tahapan rantai distribusi.</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-xs">
          <div
            v-for="(count, st) in shipmentReport.by_status"
            :key="st"
            class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 p-3.5"
          >
            <StatusPill :value="st" />
            <span class="text-base font-bold text-slate-800">{{ count }} paket</span>
          </div>
        </div>
      </article>
    </div>

    <!-- TAB 2: BILLINGS REPORT -->
    <div v-else-if="activeTab === 'billings' && billingReport" class="mt-6 space-y-6">
      <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Total Faktur / Invoice</span>
          <div class="mt-2 text-2xl font-black text-slate-900">
            {{ billingReport.summary?.total_invoices || 0 }}
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Nilai Tagihan Bruto</span>
          <div class="mt-2 text-xl font-black text-slate-900">
            {{ formatRupiah(billingReport.summary?.total_amount) }}
          </div>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-xs">
          <span class="text-xs font-semibold text-emerald-800">Tagihan Sudah Dibayar (Lunas)</span>
          <div class="mt-2 text-xl font-black text-emerald-700">
            {{ formatRupiah(billingReport.summary?.total_paid) }}
          </div>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-5 shadow-xs">
          <span class="text-xs font-semibold text-amber-800">Tagihan Belum Lunas</span>
          <div class="mt-2 text-xl font-black text-amber-700">
            {{ formatRupiah(billingReport.summary?.total_unpaid) }}
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 3: PERFORMANCE REPORT -->
    <div v-else-if="activeTab === 'performance' && performanceReport" class="mt-6 space-y-6">
      <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Tingkat Keberhasilan (SLA)</span>
          <div class="mt-2 text-3xl font-black text-teal-700">
            {{ performanceReport.success_rate_percent }}%
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Paket Sukses Terkirim</span>
          <div class="mt-2 text-2xl font-black text-emerald-700">
            {{ performanceReport.total_delivered }} <span class="text-xs font-normal text-slate-500">paket</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Paket Sedang Berjalan (Truk)</span>
          <div class="mt-2 text-2xl font-black text-blue-700">
            {{ performanceReport.total_in_transit }} <span class="text-xs font-normal text-slate-500">paket</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
          <span class="text-xs font-semibold text-slate-500">Paket Gagal Antar</span>
          <div class="mt-2 text-2xl font-black text-rose-700">
            {{ performanceReport.total_failed }} <span class="text-xs font-normal text-slate-500">paket</span>
          </div>
        </div>
      </div>
    </div>
  </AppShell>
</template>
