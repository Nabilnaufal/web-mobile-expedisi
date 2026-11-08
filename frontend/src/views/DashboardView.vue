<script setup>
import { computed, onMounted, ref } from 'vue'
import { Boxes, CalendarClock, CheckCircle2, PackageCheck, Printer, ScanLine, Truck } from '@lucide/vue'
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
const role = computed(() => state.user?.role)
function statusValue(item) {
  return typeof item.current_status === 'object' ? item.current_status?.value : item.current_status
}

async function load() {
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
      { label: 'Sedang dikirim', value: shipments.filter((item) => statusValue(item) === 'dalam_pengiriman').length, description: 'Paket sedang menuju penerima', icon: Truck, tone: 'blue' },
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
const listTitle = computed(() => role.value === 'supplier' ? 'Total pengiriman' : 'Aktivitas operasional')
const listDescription = computed(() => role.value === 'supplier' ? 'Daftar seluruh pengiriman yang tercatat di akun Anda.' : 'Riwayat aktivitas operasional terbaru.')
function trackingNumber(item) {
  return item.tracking_number || item.shipment?.tracking_number || item.manifest_number || 'Pengiriman'
}
function itemTitle(item) {
  return item.item_name || item.shipment?.item_name || item.note || item.destination_zone || 'Detail pengiriman'
}
function itemDescription(item) {
  return item.destination_region?.full_name || item.destination_zone || item.service?.name || item.changed_at || 'Informasi pengiriman'
}
function itemStatus(item) {
  return item.current_status || item.new_status || item.status || item.shipment?.current_status
}
function printLabel(item) {
  if (item.id) router.push(`/shipments/${item.id}/label`)
}

onMounted(load)
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-5">
      <div>
        <span class="eyebrow">DASHBOARD {{ role?.replaceAll('_', ' ') }}</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Selamat datang, {{ state.user?.name?.split(' ')[0] }}.</h1>
        <p class="mt-2 text-sm text-slate-500">Ringkasan aktivitas pengiriman PT. Antar Barang hari ini.</p>
      </div>
      <div class="flex flex-wrap gap-2"><button v-if="role === 'driver'" class="primary-btn" @click="router.push('/driver/scan')"><ScanLine :size="17" /> Scan paket</button><button @click="load" class="secondary-btn">Muat ulang data</button></div>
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
          <div class="flex items-start justify-between gap-4">
            <div>
              <h2 class="font-bold">{{ listTitle }}</h2>
              <p class="mt-1 text-xs text-slate-500">{{ listDescription }}</p>
            </div>
            <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700">{{ listItems.length }}</span>
          </div>

          <div v-if="listItems.length" class="mt-4 divide-y divide-slate-100">
            <div v-for="item in listItems" :key="item.id || trackingNumber(item)" class="flex flex-wrap items-center justify-between gap-4 py-4">
              <div class="min-w-0">
                <b class="block truncate text-sm text-slate-800">{{ trackingNumber(item) }}</b>
                <span class="mt-1 block truncate text-sm text-slate-600">{{ itemTitle(item) }}</span>
                <small class="mt-1 block truncate text-xs text-slate-500">{{ itemDescription(item) }}</small>
              </div>
              <div class="flex shrink-0 items-center gap-3"><StatusPill v-if="itemStatus(item)" :value="itemStatus(item)" /><button v-if="role === 'supplier'" type="button" class="secondary-btn px-3 py-2 text-xs" @click="printLabel(item)"><Printer :size="14" /> <span class="hidden sm:inline">Cetak resi</span></button></div>
            </div>
          </div>
          <p v-else class="py-10 text-center text-sm text-slate-500">{{ role === 'supplier' ? 'Belum ada pengiriman yang tercatat.' : 'Belum ada aktivitas pengiriman.' }}</p>
        </article>
      </section>
    </template>
  </AppShell>
</template>

