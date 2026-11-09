<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Boxes, CalendarClock, CheckCircle2, ChevronLeft, ChevronRight, PackageCheck, Printer, RefreshCw, ScanLine, Search, Truck, X } from '@lucide/vue'
import { useRouter } from 'vue-router'
import AppShell from '../components/AppShell.vue'
import StatCard from '../components/StatCard.vue'
import StatusPill from '../components/StatusPill.vue'
import { adminApi, driverApi, supplierApi, warehouseApi } from '../api/client'
import { useAuth } from '../stores/auth'

const { state } = useAuth()
const router = useRouter()
const loading = ref(true)
const error = ref('')
const data = ref({})
const currentPage = ref(1)
const pageSize = 8
const searchQuery = ref('')
const role = computed(() => state.user?.role)
function statusValue(item) {
  return typeof item.current_status === 'object' ? item.current_status?.value : item.current_status
}

async function load() {
  if (role.value === 'customer') {
    router.replace('/track')
    return
  }
  loading.value = true
  error.value = ''
  try {
    if (['warehouse_staff', 'kepala_gudang'].includes(role.value)) {
      const [incoming, sorting, preparation, resources, manifests, history] = await Promise.all([
        warehouseApi.incoming(),
        warehouseApi.sorting(),
        warehouseApi.preparation(),
        warehouseApi.resources(),
        warehouseApi.manifests(),
        warehouseApi.history(),
      ])
      data.value = { incoming, sorting: Object.values(sorting || {}).flat(), preparation, resources, manifests, history }
      if (role.value === 'kepala_gudang') data.value.report = await adminApi.shipmentReport()
    } else if (role.value === 'supplier') {
      data.value = { shipments: await supplierApi.shipments() }
    } else if (role.value === 'driver') {
      data.value = { assignments: await driverApi.assignments() }
    }
    currentPage.value = 1
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

const cards = computed(() => {
  if (role.value === 'supplier') {
    const shipments = data.value.shipments || []
    return [
      { label: 'Total pengiriman', value: shipments.length, description: 'Semua pengiriman yang tercatat di akun Anda', icon: PackageCheck },
      { label: 'Menunggu pickup', value: shipments.filter((item) => statusValue(item) === 'menunggu_pickup').length, description: 'Menunggu kurir menjemput', icon: CalendarClock, tone: 'amber' },
      { label: 'Sedang proses', value: shipments.filter((item) => ['berhasil_pickup', 'diterima_di_gudang', 'dalam_sortir', 'dalam_persiapan', 'dijadwalkan', 'dalam_pengiriman'].includes(statusValue(item))).length, description: 'Diproses & dalam perjalanan', icon: Truck, tone: 'blue' },
      { label: 'Sudah selesai', value: shipments.filter((item) => statusValue(item) === 'diterima').length, description: 'Paket telah diterima tujuan', icon: CheckCircle2, tone: 'emerald' },
    ]
  }
  if (role.value === 'driver') return [{ label: 'Tugas pengiriman', value: data.value.assignments?.length || 0, description: 'Manifest ditugaskan kepada Anda', icon: Truck }]
  return [
    { label: 'Paket masuk', value: data.value.incoming?.length || 0, description: 'Menunggu diterima atau disortir', icon: PackageCheck, tone: 'amber' },
    { label: 'Menunggu alokasi', value: data.value.preparation?.length || 0, description: 'Diproses priority scoring', icon: CalendarClock, tone: 'violet' },
    { label: 'Armada tersedia', value: data.value.resources?.vehicles?.length || 0, description: 'Siap untuk distribusi', icon: Truck, tone: 'emerald' },
    { label: 'Manifest aktif', value: data.value.manifests?.length || 0, description: 'Manifest distribusi terdaftar', icon: Boxes },
  ]
})

const listItems = computed(() => {
  if (role.value === 'supplier') return data.value.shipments || []
  return data.value.history || data.value.assignments || []
})
const listTitle = computed(() => {
  if (role.value === 'supplier') return 'Total pengiriman'
  if (role.value === 'driver') return 'Tugas pengantaran aktif'
  return 'Aktivitas terbaru operasional'
})
const listDescription = computed(() => {
  if (role.value === 'supplier') return 'Daftar seluruh pengiriman yang tercatat di akun Anda.'
  if (role.value === 'driver') return 'Daftar penugasan pengiriman aktif yang harus diantar.'
  return 'Riwayat pemindaian dan pembaruan status paket di Hub DC MMTC.'
})
const filteredListItems = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()
  if (!query) return listItems.value
  return listItems.value.filter((item) => {
    const fields = [
      item.tracking_number,
      item.recipient_name,
      item.sender_name,
      item.item_name,
      item.customer?.name,
      item.destination_zone,
      item.shipment?.tracking_number,
      item.shipment?.recipient_name,
      item.shipment?.sender_name,
      item.shipment?.item_name,
      item.shipment?.customer?.name,
      item.shipment?.destination_zone,
      item.shipment?.destination_region?.full_name,
      item.shipment?.service?.name,
      item.note,
      item.status,
      item.new_status,
      item.user?.name,
    ]
    return fields.some((value) => String(value || '').toLowerCase().includes(query))
  })
})
const totalPages = computed(() => Math.max(1, Math.ceil(filteredListItems.value.length / pageSize)))
const pagedListItems = computed(() => filteredListItems.value.slice((currentPage.value - 1) * pageSize, currentPage.value * pageSize))
const pageStart = computed(() => filteredListItems.value.length ? (currentPage.value - 1) * pageSize + 1 : 0)
const pageEnd = computed(() => Math.min(currentPage.value * pageSize, filteredListItems.value.length))
function trackingNumber(item) {
  return item.tracking_number || item.shipment?.tracking_number || item.manifest_number || 'Pengiriman'
}
function itemTitle(item) {
  return item.item_name || item.shipment?.item_name || item.note || item.destination_zone || 'Paket Pengiriman'
}
function itemSender(item) {
  return item.shipment?.sender_name || item.sender_name || item.shipment?.supplier?.name || '—'
}
function itemRecipient(item) {
  return item.shipment?.recipient_name || item.recipient_name || item.customer?.name || item.shipment?.customer?.name || '—'
}
function itemTime(item) {
  const time = item.changed_at || item.created_at || item.requested_at
  if (!time) return ''
  try {
    return new Intl.DateTimeFormat('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    }).format(new Date(time))
  } catch {
    return String(time)
  }
}
function itemStatus(item) {
  return item.current_status || item.new_status || item.status || item.shipment?.current_status
}
function printLabel(item) {
  if (item.id) router.push(`/shipments/${item.id}/label`)
}
function goToPage(page) {
  currentPage.value = Math.min(Math.max(page, 1), totalPages.value)
}
watch(searchQuery, () => { currentPage.value = 1 })

onMounted(() => {
  if (role.value === 'customer') {
    router.replace('/track')
    return
  }
  load()
})
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-5">
      <div>
        <span class="eyebrow">DASHBOARD {{ role?.replaceAll('_', ' ') }}</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Selamat datang, {{ state.user?.name?.split(' ')[0] }}.</h1>
        <p class="mt-2 text-sm text-slate-500">Ringkasan aktivitas pengiriman PT. Antar Barang hari ini.</p>
      </div>
      <div class="flex flex-wrap gap-2"><button v-if="role === 'driver'" class="primary-btn" @click="router.push('/driver/scan')"><ScanLine :size="17" /> Scan paket</button><button @click="load" class="secondary-btn" aria-label="Muat ulang data" title="Muat ulang data"><RefreshCw :size="17" /></button></div>
    </div>

    <p v-if="error" class="mt-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">{{ error }}</p>
    <div v-else-if="loading" class="mt-8 grid gap-4 md:grid-cols-4">
      <div v-for="n in 4" :key="n" class="h-35 animate-pulse rounded-2xl bg-slate-200" />
    </div>

    <template v-else>
      <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard v-for="card in cards" :key="card.label" v-bind="card" />
      </section>

      <section class="mt-7">
        <article class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
              <h2 class="font-bold">{{ listTitle }}</h2>
              <p class="mt-1 text-xs text-slate-500">{{ listDescription }}</p>
            </div>
            <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700">{{ filteredListItems.length }}</span>
          </div>

          <div class="relative mt-5 max-w-xl">
            <Search :size="17" class="pointer-events-none absolute left-3 top-3 text-slate-400" />
            <input
              v-model="searchQuery"
              class="input pl-10 pr-10"
              type="search"
              placeholder="Cari resi, nama penerima, pengirim, atau nama barang…"
              aria-label="Cari pengiriman"
            />
            <button
              v-if="searchQuery"
              type="button"
              class="absolute right-2 top-2 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
              aria-label="Hapus pencarian"
              @click="searchQuery = ''"
            >
              <X :size="16" />
            </button>
          </div>

          <div v-if="filteredListItems.length" class="mt-4 divide-y divide-slate-100">
            <div v-for="item in pagedListItems" :key="item.id || trackingNumber(item)" class="flex flex-wrap items-center justify-between gap-4 py-4">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <b class="truncate text-sm font-bold text-slate-800">{{ trackingNumber(item) }}</b>
                  <span v-if="item.shipment?.service?.name || item.service?.name" class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                    {{ item.shipment?.service?.name || item.service?.name }}
                  </span>
                </div>
                <span class="mt-1 block truncate text-sm font-medium text-slate-700">{{ itemTitle(item) }}</span>
                <small class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                  <span>Pengirim: <b class="font-medium text-slate-700">{{ itemSender(item) }}</b></span>
                  <span>•</span>
                  <span>Penerima: <b class="font-medium text-slate-700">{{ itemRecipient(item) }}</b></span>
                  <template v-if="itemTime(item)">
                    <span>•</span>
                    <span>{{ itemTime(item) }}</span>
                  </template>
                  <template v-if="item.user?.name">
                    <span>•</span>
                    <span class="text-slate-400">Petugas: {{ item.user.name }}</span>
                  </template>
                </small>
              </div>
              <div class="flex shrink-0 items-center gap-3">
                <StatusPill v-if="itemStatus(item)" :value="itemStatus(item)" />
                <button v-if="role === 'supplier' && item.id" type="button" class="secondary-btn px-3 py-2 text-xs" @click="printLabel(item)">
                  <Printer :size="14" /> <span class="hidden sm:inline">Cetak resi</span>
                </button>
              </div>
            </div>
          </div>
          <p v-else class="py-10 text-center text-sm text-slate-500">
            {{ searchQuery ? `Tidak ada data yang cocok dengan pencarian "${searchQuery}".` : (role === 'supplier' ? 'Belum ada pengiriman yang tercatat.' : 'Belum ada aktivitas operasional.') }}
          </p>
          <div v-if="filteredListItems.length > pageSize" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <p class="text-xs text-slate-500">Menampilkan {{ pageStart }}–{{ pageEnd }} dari {{ filteredListItems.length }} {{ role === 'supplier' ? 'pengiriman' : 'aktivitas' }}</p>
            <div class="flex items-center gap-2">
              <button type="button" class="secondary-btn px-3 py-2 text-xs" :disabled="currentPage === 1" aria-label="Halaman sebelumnya" @click="goToPage(currentPage - 1)">
                <ChevronLeft :size="15" /> Sebelumnya
              </button>
              <span class="min-w-18 text-center text-xs font-bold text-slate-600">{{ currentPage }} / {{ totalPages }}</span>
              <button type="button" class="secondary-btn px-3 py-2 text-xs" :disabled="currentPage === totalPages" aria-label="Halaman berikutnya" @click="goToPage(currentPage + 1)">
                Berikutnya <ChevronRight :size="15" />
              </button>
            </div>
          </div>
        </article>
      </section>
    </template>
  </AppShell>
</template>

