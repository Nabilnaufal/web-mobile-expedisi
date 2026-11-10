<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  AlertCircle,
  CheckCircle2,
  ChevronRight,
  Loader2,
  Package,
  Plus,
  ShieldCheck,
  Truck,
  User,
  Weight,
  X,
} from '@lucide/vue'
import AppShell from '../components/AppShell.vue'
import StatusPill from '../components/StatusPill.vue'
import { warehouseApi } from '../api/client'

const manifests = ref([])
const resources = ref({ vehicles: [], all_vehicles: [], drivers: [] })
const selected = ref(null)
const selectedDriverId = ref('')
const loading = ref(true)
const error = ref('')
const notice = ref('')
const actionError = ref('')
const busy = ref(false)

const isDispatched = computed(() => {
  const st = selected.value?.status?.value || selected.value?.status
  return st === 'dalam_perjalanan' || st === 'selesai'
})

// Modal tambah armada
const isAddVehicleOpen = ref(false)
const addVehicleLoading = ref(false)
const addVehicleError = ref('')

const formVehicle = ref({
  code: '',
  plate_number: '',
  vehicle_type: 'Mobil Pickup',
  max_weight: 1000,
  max_volume: 5.0,
  current_driver_id: '',
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [manifestsData, resourcesData] = await Promise.all([
      warehouseApi.manifests(),
      warehouseApi.resources(),
    ])
    manifests.value = manifestsData || []
    resources.value = resourcesData || { vehicles: [], all_vehicles: [], drivers: [] }
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

async function open(manifest) {
  actionError.value = ''
  try {
    selected.value = await warehouseApi.manifest(manifest.id)
    selectedDriverId.value = selected.value.driver_id || selected.value.driver?.id || resources.value.drivers?.[0]?.id || ''
  } catch (e) {
    actionError.value = e.message
  }
}

async function ready() {
  if (!selected.value) return
  busy.value = true
  actionError.value = ''
  try {
    await warehouseApi.ready(selected.value.id)
    await load()
    selected.value = await warehouseApi.manifest(selected.value.id)
    notice.value = `Manifest ${selected.value.manifest_number} berhasil dikonfirmasi siap berangkat.`
  } catch (e) {
    actionError.value = e.message
  } finally {
    busy.value = false
  }
}

async function dispatch() {
  if (!selected.value) return
  busy.value = true
  actionError.value = ''
  notice.value = ''
  try {
    const payload = {}
    if (selectedDriverId.value) {
      payload.driver_id = selectedDriverId.value
    }
    const res = await warehouseApi.dispatch(selected.value.id, payload)
    await load()
    selected.value = await warehouseApi.manifest(selected.value.id)
    notice.value = res.message || `Manifest ${selected.value.manifest_number} berhasil diberangkatkan! Driver telah ditugaskan dan seluruh paket kini berstatus Dalam Pengiriman.`
  } catch (e) {
    actionError.value = e.message
  } finally {
    busy.value = false
  }
}

function openAddVehicleModal() {
  addVehicleError.value = ''
  const nextNum = (resources.value.all_vehicles?.length || resources.value.vehicles?.length || 0) + 1
  formVehicle.value = {
    code: `PKP-${String(nextNum).padStart(2, '0')}`,
    plate_number: '',
    vehicle_type: 'Mobil Pickup',
    max_weight: 1000,
    max_volume: 5.0,
    current_driver_id: resources.value.drivers?.[0]?.id || '',
  }
  isAddVehicleOpen.value = true
}

function onVehicleTypeChange() {
  if (formVehicle.value.vehicle_type === 'Blind Van') {
    formVehicle.value.max_weight = 800
    formVehicle.value.max_volume = 4.0
  } else if (formVehicle.value.vehicle_type.includes('Pickup')) {
    formVehicle.value.max_weight = 1000
    formVehicle.value.max_volume = 5.0
  } else if (formVehicle.value.vehicle_type === 'CDE Box') {
    formVehicle.value.max_weight = 2000
    formVehicle.value.max_volume = 9.0
  } else if (formVehicle.value.vehicle_type === 'CDD Box') {
    formVehicle.value.max_weight = 4000
    formVehicle.value.max_volume = 14.0
  }
}

async function submitVehicle() {
  addVehicleError.value = ''
  if (!formVehicle.value.current_driver_id) {
    addVehicleError.value = 'Silakan pilih driver untuk ditautkan langsung dengan armada ini.'
    return
  }

  addVehicleLoading.value = true
  try {
    await warehouseApi.createVehicle(formVehicle.value)
    notice.value = `Armada ${formVehicle.value.plate_number.toUpperCase()} berhasil ditambahkan dan ditautkan ke driver.`
    isAddVehicleOpen.value = false
    await load()
  } catch (e) {
    addVehicleError.value = e.message
  } finally {
    addVehicleLoading.value = false
  }
}

const weightPercent = computed(() => {
  const max = Number(selected.value?.vehicle?.max_weight || 0)
  return max ? Math.min(100, Math.round((Number(selected.value?.total_weight || 0) / max) * 100)) : 0
})

const displayVehicles = computed(() => {
  return resources.value.all_vehicles?.length ? resources.value.all_vehicles : resources.value.vehicles || []
})

onMounted(load)
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <span class="eyebrow">MANAJEMEN DISTRIBUSI</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Distribusi & Armada Kendaraan</h1>
        <p class="mt-2 text-sm text-slate-500">
          Setiap armada tertaut langsung dengan 1 akun driver dan dapat memuat banyak paket dalam satu kali jadwal pengiriman.
        </p>
      </div>

      <!-- Tombol Tambah Armada -->
      <button
        type="button"
        @click="openAddVehicleModal"
        class="primary-btn flex items-center gap-2 shadow-xs"
      >
        <Plus :size="16" />
        <span>Tambah Armada Baru</span>
      </button>
    </div>

    <p v-if="error" class="alert-error mt-6">{{ error }}</p>
    <div v-if="notice" class="alert-success mt-6 flex items-center gap-2">
      <CheckCircle2 :size="18" class="shrink-0" />
      <span>{{ notice }}</span>
    </div>

    <div v-if="loading" class="mt-8 h-80 animate-pulse rounded-2xl bg-slate-200" />

    <section v-else class="mt-8 grid gap-6 xl:grid-cols-[1.05fr_1.15fr]">
      <!-- Manifest List Card -->
      <article class="rounded-2xl border border-slate-200 bg-white shadow-xs">
        <header class="flex items-center justify-between border-b border-slate-100 p-5">
          <div>
            <h2 class="font-bold text-slate-900">Manifest Distribusi Aktif</h2>
            <p class="mt-1 text-xs text-slate-500">Klik manifest untuk melihat rincian paket yang diangkut truk.</p>
          </div>
          <b class="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-bold text-teal-800">
            {{ manifests.length }} Manifest
          </b>
        </header>

        <div class="divide-y divide-slate-100">
          <button
            v-for="manifest in manifests"
            :key="manifest.id"
            class="flex w-full items-center gap-3.5 p-4 text-left transition hover:bg-slate-50"
            :class="selected?.id === manifest.id ? 'bg-teal-50/40 border-l-4 border-l-teal-600' : ''"
            @click="open(manifest)"
          >
            <span class="grid size-11 place-items-center rounded-xl bg-teal-50 text-teal-700 shrink-0">
              <Truck :size="20" />
            </span>
            <span class="min-w-0 flex-1">
              <b class="block truncate text-sm text-slate-900">{{ manifest.manifest_number }}</b>
              <small class="mt-0.5 block truncate text-xs text-slate-500">
                {{ manifest.vehicle?.vehicle_type }} ({{ manifest.vehicle?.plate_number || 'Belum ada truk' }})
                · Driver: {{ manifest.driver?.name || 'Belum ditugaskan' }}
              </small>
              <small class="mt-0.5 block text-[11px] text-teal-700 font-medium">
                Mengangkut {{ manifest.package_count || manifest.items?.length || 0 }} paket ({{ manifest.total_weight || 0 }} kg)
              </small>
            </span>
            <StatusPill :value="manifest.status" />
            <ChevronRight :size="17" class="text-slate-400 shrink-0" />
          </button>

          <p v-if="!manifests.length" class="p-10 text-center text-sm text-slate-500">
            Tidak ada manifest distribusi aktif saat ini.
          </p>
        </div>
      </article>

      <!-- Detail Manifest Terpilih -->
      <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <template v-if="selected">
          <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
              <span class="eyebrow">DETAIL MANIFEST & ARMADA</span>
              <h2 class="mt-1 text-xl font-bold text-slate-900">
                {{ selected.vehicle?.vehicle_type }} — {{ selected.vehicle?.plate_number }}
              </h2>
              <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-600 font-medium">
                <User :size="14" class="text-teal-600" />
                Driver Penanggung Jawab: <span class="font-bold text-slate-900">{{ selected.driver?.name || 'Belum ditugaskan' }}</span>
              </p>
            </div>
            <StatusPill :value="selected.status" />
          </div>

          <!-- Metrik Kapasitas & Paket -->
          <div class="mt-5 grid grid-cols-3 gap-3">
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
              <small class="text-xs text-slate-500">Kapasitas Truk</small>
              <b class="mt-1 block text-base text-slate-900">{{ selected.vehicle?.max_weight || 0 }} kg</b>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
              <small class="text-xs text-slate-500">Muatan Saat Ini</small>
              <b class="mt-1 block text-base text-slate-900">{{ selected.total_weight || 0 }} kg</b>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
              <small class="text-xs text-slate-500">Jumlah Paket</small>
              <b class="mt-1 block text-base text-teal-800">{{ selected.package_count || selected.items?.length || 0 }} Resi</b>
            </div>
          </div>

          <!-- Progress Bar Kapasitas Muatan -->
          <div class="mt-5">
            <div class="flex justify-between text-xs font-semibold">
              <span class="text-slate-600">Kapasitas Terpakai</span>
              <span :class="weightPercent > 90 ? 'text-amber-600' : 'text-teal-700'">{{ weightPercent }}%</span>
            </div>
            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100">
              <div
                class="h-full rounded-full transition-all duration-300"
                :class="weightPercent > 90 ? 'bg-amber-500' : 'bg-teal-600'"
                :style="{ width: `${weightPercent}%` }"
              />
            </div>
          </div>

          <!-- Daftar Paket yang Dimuat dalam Truk Ini -->
          <div class="mt-6">
            <div class="flex items-center justify-between mb-2">
              <h3 class="font-bold text-slate-900 text-sm">
                Paket Diangkut ({{ selected.items?.length || 0 }} Resi)
              </h3>
              <span class="text-[11px] text-slate-400">Diurutkan berdasarkan prioritas</span>
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 rounded-xl border border-slate-200">
              <div
                v-for="item in selected.items || []"
                :key="item.id"
                class="flex items-center gap-3 p-3 text-xs hover:bg-slate-50 transition"
              >
                <span class="grid size-7 place-items-center rounded-lg bg-teal-50 text-teal-700 shrink-0">
                  <Package :size="15" />
                </span>
                <div class="min-w-0 flex-1">
                  <b class="block text-slate-900 font-mono">{{ item.shipment?.tracking_number }}</b>
                  <p class="truncate text-slate-500 mt-0.5">
                    {{ item.shipment?.item_name || 'Paket' }} · {{ item.weight }} kg
                  </p>
                  <p class="text-[11px] text-slate-400 mt-0.5">
                    Tujuan: {{ item.shipment?.destination_region?.city_name || item.destination_zone || '-' }}
                  </p>
                </div>
                <div class="text-right shrink-0">
                  <span class="rounded bg-teal-100 px-2 py-0.5 font-bold text-[10px] text-teal-800">
                    Urutan #{{ item.priority_order }}
                  </span>
                  <span class="block mt-1 text-[11px] font-medium" :class="item.loaded_at ? 'text-emerald-600' : 'text-slate-400'">
                    {{ item.loaded_at ? '✓ Dimuat' : 'Siap' }}
                  </span>
                </div>
              </div>

              <div v-if="!(selected.items || []).length" class="p-6 text-center text-xs text-slate-400">
                Belum ada paket yang dimuat pada manifest ini.
              </div>
            </div>
          </div>

          <p v-if="actionError" class="alert-error mt-4">{{ actionError }}</p>

          <!-- Penugasan Kurir / Driver -->
          <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <label class="block text-xs font-bold text-slate-800">Tugaskan ke Kurir / Driver:</label>
                <p class="text-[11px] text-slate-500">Pilih kurir yang akan membawa armada dan mengantarkan paket.</p>
              </div>
              <select
                v-model="selectedDriverId"
                :disabled="isDispatched || busy"
                class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:outline-teal-600 max-w-[220px]"
              >
                <option v-for="d in resources.drivers || []" :key="d.id" :value="d.id">
                  {{ d.name }} ({{ d.phone || 'Driver' }})
                </option>
              </select>
            </div>
          </div>

          <!-- Tombol Aksi Berangkatkan -->
          <div v-if="(selected.status?.value || selected.status) === 'draft' || (selected.status?.value || selected.status) === 'siap_berangkat'">
            <button
              type="button"
              class="primary-btn mt-4 w-full justify-center flex items-center gap-2 py-3 text-sm font-bold shadow-xs bg-teal-700 hover:bg-teal-800 text-white rounded-xl"
              :disabled="busy || !(selected.items || []).length"
              @click="dispatch"
            >
              <Loader2 v-if="busy" :size="18" class="animate-spin" />
              <Truck v-else :size="18" />
              <span>{{ busy ? 'Menugaskan & memberangkatkan kurir...' : 'Tugaskan Kurir & Berangkatkan Armada' }}</span>
            </button>
            <p class="mt-2 text-center text-[11px] text-slate-500">
              Setelah tombol ditekan, status seluruh paket berubah menjadi <b>Dalam Pengiriman</b> dan kurir menerima daftar tugas serta peta rute di aplikasi mobile.
            </p>
          </div>

          <!-- Status Dalam Perjalanan -->
          <div v-else-if="(selected.status?.value || selected.status) === 'dalam_perjalanan'" class="mt-4 rounded-xl bg-blue-50 border border-blue-200 p-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs text-blue-900 font-semibold">
              <Truck :size="18" class="text-blue-600 shrink-0" />
              <span>Armada sedang dalam perjalanan pengantaran oleh <b>{{ selected.driver?.name }}</b>.</span>
            </div>
            <button
              type="button"
              @click="dispatch"
              :disabled="busy"
              class="text-xs font-bold text-blue-700 underline hover:text-blue-900 shrink-0"
              title="Perbarui penugasan driver jika berganti kurir"
            >
              Update Driver
            </button>
          </div>

          <!-- Status Selesai -->
          <div v-else-if="(selected.status?.value || selected.status) === 'selesai'" class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-center gap-2.5 text-xs text-emerald-900 font-semibold">
            <CheckCircle2 :size="18" class="text-emerald-600 shrink-0" />
            <span>Seluruh paket pada manifest ini telah selesai diantarkan kepada pelanggan.</span>
          </div>
        </template>

        <template v-else>
          <div class="grid min-h-100 place-items-center text-center">
            <div>
              <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                <Weight :size="26" />
              </span>
              <h2 class="mt-4 font-bold text-slate-900">Pilih Manifest Distribusi</h2>
              <p class="mt-2 max-w-xs text-sm leading-6 text-slate-500">
                Pilih manifest di sebelah kiri untuk melihat rincian armada, driver tertaut, dan daftar paket yang diangkut.
              </p>
            </div>
          </div>
        </template>
      </article>
    </section>

    <!-- Daftar Semua Armada Terdaftar & Driver Tertaut -->
    <section v-if="!loading" class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
      <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div>
          <h2 class="font-bold text-slate-900">Daftar Armada & Driver Tertaut</h2>
          <p class="mt-1 text-xs text-slate-500">
            Setiap 1 armada tertaut langsung dengan 1 akun driver untuk operasional pengiriman.
          </p>
        </div>
        <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
          {{ displayVehicles.length }} Armada Terdaftar
        </span>
      </div>

      <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div
          v-for="vehicle in displayVehicles"
          :key="vehicle.id"
          class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 transition hover:border-slate-300"
        >
          <div class="flex items-start justify-between gap-3">
            <div>
              <span class="rounded bg-slate-200 px-2 py-0.5 text-[11px] font-mono font-bold text-slate-700">
                {{ vehicle.code }}
              </span>
              <b class="block text-sm text-slate-900 mt-1.5">{{ vehicle.vehicle_type }}</b>
              <p class="text-xs font-mono font-semibold text-teal-800">{{ vehicle.plate_number }}</p>
            </div>
            <StatusPill :value="vehicle.status" />
          </div>

          <div class="mt-4 border-t border-slate-200/80 pt-3 text-xs space-y-1.5 text-slate-600">
            <div class="flex justify-between">
              <span class="text-slate-400">Driver Tertaut:</span>
              <span class="font-bold text-slate-900 flex items-center gap-1">
                <User :size="12" class="text-teal-600" />
                {{ vehicle.current_driver?.name || 'Belum ada driver' }}
              </span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-400">Kapasitas Maksimal:</span>
              <span class="font-semibold text-slate-800">{{ vehicle.max_weight }} kg</span>
            </div>
          </div>
        </div>

        <p v-if="!displayVehicles.length" class="text-sm text-slate-500 py-6 text-center col-span-full">
          Belum ada armada terdaftar. Silakan tambahkan armada baru.
        </p>
      </div>
    </section>

    <!-- Modal Dialog Tambah Armada Baru -->
    <div
      v-if="isAddVehicleOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
      @click.self="isAddVehicleOpen = false"
    >
      <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl transition">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
          <div class="flex items-center gap-3">
            <span class="grid size-10 place-items-center rounded-xl bg-teal-50 text-teal-700">
              <Truck :size="20" />
            </span>
            <div>
              <h3 class="font-bold text-slate-900">Tambah Armada Kendaraan</h3>
              <p class="text-xs text-slate-500">Tautkan langsung 1 armada dengan 1 akun driver.</p>
            </div>
          </div>

          <button
            @click="isAddVehicleOpen = false"
            class="grid size-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
          >
            <X :size="18" />
          </button>
        </div>

        <p v-if="addVehicleError" class="alert-error mt-4">{{ addVehicleError }}</p>

        <form @submit.prevent="submitVehicle" class="mt-4 space-y-4 text-xs">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Kode Armada</label>
              <input
                v-model="formVehicle.code"
                required
                class="input text-xs uppercase font-mono"
                placeholder="Contoh: PKP-11"
              />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Nomor Polisi (Plat)</label>
              <input
                v-model="formVehicle.plate_number"
                required
                class="input text-xs uppercase font-mono"
                placeholder="Contoh: BK 8111 AB"
              />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Tipe Kendaraan</label>
              <select v-model="formVehicle.vehicle_type" class="input text-xs" @change="onVehicleTypeChange">
                <option value="Mobil Pickup">Mobil Pickup (1.000 kg)</option>
                <option value="Mobil Pickup Box">Mobil Pickup Box (1.000 kg)</option>
                <option value="Mobil Pickup Bak">Mobil Pickup Bak (1.000 kg)</option>
                <option value="Blind Van">Blind Van (800 kg)</option>
                <option value="CDE Box">CDE Box (2.000 kg)</option>
                <option value="CDD Box">CDD Box (4.000 kg)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Kapasitas Maksimal (kg)</label>
              <input
                v-model.number="formVehicle.max_weight"
                type="number"
                min="100"
                required
                class="input text-xs"
              />
            </div>
          </div>

          <!-- Driver Tertaut -->
          <div class="rounded-xl border border-teal-200 bg-teal-50/50 p-3.5">
            <label class="block font-bold text-teal-900 mb-1 flex items-center gap-1.5">
              <User :size="14" class="text-teal-700" />
              Tautkan Akun Driver
            </label>
            <p class="text-[11px] text-slate-500 mb-2">
              1 armada tertaut langsung dengan 1 akun driver penanggung jawab.
            </p>
            <select
              v-model="formVehicle.current_driver_id"
              required
              class="input text-xs bg-white"
            >
              <option value="" disabled>-- Pilih Akun Driver --</option>
              <option
                v-for="driver in resources.drivers || []"
                :key="driver.id"
                :value="driver.id"
              >
                {{ driver.name }} ({{ driver.phone || 'Driver' }})
              </option>
            </select>
          </div>

          <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <button
              type="button"
              @click="isAddVehicleOpen = false"
              class="secondary-btn text-xs"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="addVehicleLoading"
              class="primary-btn text-xs flex items-center gap-1.5"
            >
              <Loader2 v-if="addVehicleLoading" :size="14" class="animate-spin" />
              <span>{{ addVehicleLoading ? 'Menyimpan...' : 'Simpan Armada' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>
