<script setup>
import { computed, ref } from 'vue'
import { ArrowLeft, Check, CheckCircle2, ClipboardCopy, Clock3, MapPin, Package, Search, Truck, Warehouse } from '@lucide/vue'
import { customerApi, publicApi } from '../api/client'
import AppShell from '../components/AppShell.vue'
import StatusPill from '../components/StatusPill.vue'
import { useAuth } from '../stores/auth'
import logoUrl from '../../../assets/PT. Antar Barang Speed Logo.png'

const { state } = useAuth()
const trackingNumber = ref('')
const result = ref(null)
const error = ref('')
const loading = ref(false)
const copied = ref(false)
const confirmingReceipt = ref(false)
const confirmSuccess = ref('')

const progressSteps = [
  { label: 'Pesanan dibuat', statuses: ['menunggu_pickup'], icon: Package },
  { label: 'Berhasil di-pickup', statuses: ['berhasil_pickup'], icon: Truck },
  { label: 'Diproses di gudang', statuses: ['diterima_di_gudang', 'dalam_sortir', 'dalam_persiapan', 'dijadwalkan'], icon: Warehouse },
  { label: 'Dalam pengiriman', statuses: ['dalam_pengiriman'], icon: Truck },
  { label: 'Sampai di tujuan', statuses: ['diterima'], icon: CheckCircle2 },
]

const currentStatus = computed(() => result.value?.current_status || '')
const currentStep = computed(() => {
  const index = progressSteps.findIndex((step) => step.statuses.includes(currentStatus.value))
  if (index >= 0) return index
  if (currentStatus.value === 'gagal_antar') return 2
  if (currentStatus.value === 'dibatalkan') return 0
  return -1
})
const backPath = computed(() => state.user ? (state.user?.role === 'customer' ? '/track' : '/') : '/login')

async function track() {
  const value = trackingNumber.value.trim()
  if (!value) {
    error.value = 'Masukkan nomor resi terlebih dahulu.'
    return
  }
  loading.value = true
  error.value = ''
  confirmSuccess.value = ''
  result.value = null
  copied.value = false
  try {
    result.value = await publicApi.track(value)
    trackingNumber.value = result.value.tracking_number || value
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

async function confirmReceipt() {
  if (!result.value?.tracking_number || confirmingReceipt.value) return
  confirmingReceipt.value = true
  error.value = ''
  confirmSuccess.value = ''
  try {
    await customerApi.confirmReceipt(result.value.tracking_number, {
      note: 'Penerima mengonfirmasi barang telah sampai dan diterima dengan baik.',
    })
    confirmSuccess.value = 'Terima kasih! Penerimaan paket berhasil dikonfirmasi.'
    await track()
  } catch (exception) {
    error.value = exception.message
  } finally {
    confirmingReceipt.value = false
  }
}

async function copyTracking() {
  if (!result.value?.tracking_number) return
  try {
    await navigator.clipboard.writeText(result.value.tracking_number)
    copied.value = true
    window.setTimeout(() => { copied.value = false }, 1800)
  } catch {
    copied.value = false
  }
}

function statusOf(entry) {
  return entry.status || entry.new_status?.value || entry.new_status || entry.current_status
}

function labelOf(status) {
  return String(status || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
}

function formatDate(value, withTime = false) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  }).format(new Date(value))
}

function historyForStep(step) {
  return [...(result.value?.history || [])].reverse().find((entry) => step.statuses.includes(statusOf(entry)))
}
</script>

<template>
  <AppShell :minimal="!state.user">
  <main class="min-h-screen bg-slate-50 px-4 py-6 text-slate-800 sm:px-8 sm:py-10">
    <div class="mx-auto max-w-5xl">
      <header v-if="!state.user" class="flex items-center justify-between">
        <RouterLink to="/login" class="inline-flex items-center gap-2.5 text-sm font-bold text-slate-700 transition hover:text-blue-700">
          <ArrowLeft :size="18" />
          <span class="brand-surface flex size-8 shrink-0 items-center justify-center rounded-lg p-1"><img :src="logoUrl" alt="PT. Antar Barang" class="h-full w-full object-contain" /></span>
          <span>PT. Antar Barang</span>
        </RouterLink>
        <RouterLink to="/login" class="text-xs font-semibold text-slate-500 hover:text-blue-700">Masuk</RouterLink>
      </header>

      <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="max-w-2xl">
          <span class="eyebrow">PELACAKAN PENGIRIMAN</span>
          <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Lacak paket Anda</h1>
          <p class="mt-2 text-sm text-slate-500">Masukkan nomor resi untuk melihat status dan perjalanan paket secara real-time.</p>
        </div>
        <form class="mt-6 flex flex-col gap-3 sm:flex-row" @submit.prevent="track">
          <div class="relative min-w-0 flex-1">
            <Search :size="18" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input v-model="trackingNumber" class="input h-12 pl-10 uppercase" placeholder="Contoh: AB-20261108-XXXXX" aria-label="Nomor resi" />
          </div>
          <button class="primary-btn h-12 px-6" :disabled="loading"><Search :size="18" />{{ loading ? 'Mencari…' : 'Lacak resi' }}</button>
        </form>
      </section>

      <p v-if="error" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ error }}</p>

      <template v-if="result">
        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
          <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
              <span class="eyebrow">DETAIL PENGIRIMAN</span>
              <div class="mt-2 flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ result.tracking_number }}</h2>
                <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-500 hover:border-blue-300 hover:text-blue-700" @click="copyTracking">
                  <Check v-if="copied" :size="14" />
                  <ClipboardCopy v-else :size="14" />
                  {{ copied ? 'Tersalin' : 'Salin' }}
                </button>
              </div>
            </div>
            <StatusPill :value="result.current_status" />
          </div>

          <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-4"><span class="flex items-center gap-2 text-xs text-slate-500"><Package :size="16" /> Barang</span><b class="mt-3 block truncate text-sm text-slate-800">{{ result.item_name || 'Paket' }}</b></div>
            <div class="rounded-xl bg-slate-50 p-4"><span class="flex items-center gap-2 text-xs text-slate-500"><Clock3 :size="16" /> Berat</span><b class="mt-3 block text-sm text-slate-800">{{ result.weight }} kg · {{ result.quantity }} paket</b></div>
            <div class="rounded-xl bg-slate-50 p-4"><span class="flex items-center gap-2 text-xs text-slate-500"><Truck :size="16" /> Layanan</span><b class="mt-3 block truncate text-sm text-slate-800">{{ result.service?.name || 'Layanan pengiriman' }}</b></div>
            <div class="rounded-xl bg-slate-50 p-4"><span class="flex items-center gap-2 text-xs text-slate-500"><MapPin :size="16" /> Tujuan</span><b class="mt-3 block truncate text-sm text-slate-800">{{ result.destination || 'Tujuan pengiriman' }}</b></div>
          </div>
        </section>

        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
          <div class="flex items-start justify-between gap-4">
            <div><span class="eyebrow">STATUS PENGIRIMAN</span><h2 class="mt-2 text-lg font-bold text-slate-900">{{ result.current_status_label || labelOf(currentStatus) }}</h2><p class="mt-1 text-sm text-slate-500">Perjalanan paket dari pickup sampai tujuan.</p></div>
            <CheckCircle2 v-if="currentStatus === 'diterima'" :size="25" class="text-emerald-500" />
            <Truck v-else :size="25" class="text-blue-600" />
          </div>

          <div class="mt-8 grid grid-cols-5 gap-1 sm:gap-2">
            <div v-for="(step, index) in progressSteps" :key="step.label" class="relative text-center">
              <div v-if="index < progressSteps.length - 1" class="absolute left-1/2 top-5 h-0.5 w-full" :class="index < currentStep ? 'bg-teal-700' : 'bg-slate-200'" />
              <span class="relative z-10 mx-auto grid size-10 place-items-center rounded-full border-4 border-white shadow-sm" :class="index <= currentStep ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-400'"><component :is="step.icon" :size="17" /></span>
              <b class="mt-2 block text-[10px] leading-4 text-slate-700 sm:text-xs font-semibold">{{ step.label }}</b>
              <small v-if="historyForStep(step)" class="mt-1 hidden text-[10px] text-slate-400 sm:block">{{ formatDate(historyForStep(step).changed_at) }}</small>
            </div>
          </div>

          <div v-if="result.failed_delivery" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"><b>Catatan pengantaran:</b> {{ result.failed_delivery.reason }}<span v-if="result.failed_delivery.note"> — {{ result.failed_delivery.note }}</span></div>

          <div v-if="state.user?.role === 'customer' && currentStatus === 'dalam_pengiriman'" class="mt-6 rounded-2xl border border-blue-200 bg-blue-50/80 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
              <div>
                <b class="block text-sm text-blue-950">Paket sedang dalam perjalanan kurir</b>
                <p class="mt-1 text-xs text-blue-700">Jika paket fisik telah sampai di tangan Anda, klik tombol di samping untuk mengonfirmasi penerimaan barang.</p>
              </div>
              <button type="button" class="primary-btn shrink-0" :disabled="confirmingReceipt" @click="confirmReceipt">
                <CheckCircle2 :size="17" />
                {{ confirmingReceipt ? 'Mengonfirmasi…' : 'Konfirmasi barang diterima' }}
              </button>
            </div>
          </div>
          <p v-if="confirmSuccess" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800">{{ confirmSuccess }}</p>
        </section>

        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
          <div class="flex items-center justify-between"><div><span class="eyebrow">RIWAYAT PERJALANAN</span><h2 class="mt-2 text-lg font-bold text-slate-900">Pembaruan status</h2></div><span class="text-xs text-slate-400">{{ result.history?.length || 0 }} pembaruan</span></div>
          <div v-if="result.history?.length" class="mt-6">
            <article v-for="(entry, index) in result.history" :key="entry.changed_at + '-' + index" class="relative flex gap-4 pb-7 last:pb-0">
              <div class="flex w-5 shrink-0 flex-col items-center"><span class="grid size-5 place-items-center rounded-full" :class="index === 0 ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-700'"><CheckCircle2 :size="12" /></span><span v-if="index < result.history.length - 1" class="mt-1 h-full w-px bg-slate-200" /></div>
              <div class="min-w-0 flex-1 border-b border-slate-100 pb-5 last:border-0">
                <div class="flex flex-wrap items-center justify-between gap-2"><b class="text-sm text-slate-800">{{ entry.status_label || labelOf(statusOf(entry)) }}</b><time class="text-xs text-slate-400">{{ formatDate(entry.changed_at, true) }}</time></div>
                <p class="mt-1 text-sm text-slate-500">{{ entry.note || 'Status pengiriman diperbarui.' }}</p>
                <small v-if="entry.vehicle" class="mt-2 inline-flex items-center gap-1 text-xs text-blue-700"><Truck :size="13" />{{ entry.vehicle.code }} · {{ entry.vehicle.plate_number }}</small>
              </div>
            </article>
          </div>
          <p v-else class="py-8 text-center text-sm text-slate-500">Belum ada riwayat status.</p>
        </section>
      </template>
    </div>
  </main>
  </AppShell>
</template>

