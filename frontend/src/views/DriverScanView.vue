<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { Camera, CheckCircle2, Package, Search, ScanLine, StopCircle, Truck } from '@lucide/vue'
import AppShell from '../components/AppShell.vue'
import StatusPill from '../components/StatusPill.vue'
import { driverApi } from '../api/client'

const trackingNumber = ref('')
const shipment = ref(null)
const loading = ref(false)
const scanning = ref(false)
const actionLoading = ref(false)
const error = ref('')
const cameraError = ref('')
const notice = ref('')
let scanner

const shipmentStatus = computed(() => {
  const status = shipment.value?.current_status
  return typeof status === 'object' ? status?.value : status
})
const canPickup = computed(() => shipmentStatus.value === 'menunggu_pickup')
const pickedUp = computed(() => shipmentStatus.value === 'berhasil_pickup')
const canDeliver = computed(() => shipmentStatus.value === 'dalam_pengiriman')
const completed = computed(() => shipmentStatus.value === 'diterima')

async function stopScanner() {
  if (!scanner) return
  try {
    if (scanning.value) await scanner.stop()
    await scanner.clear()
  } catch {
    // Kamera sudah berhenti atau dibersihkan oleh browser.
  } finally {
    scanning.value = false
    scanner = null
  }
}

async function startScanner() {
  if (scanning.value) return
  cameraError.value = ''
  notice.value = ''
  try {
    const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode')
    scanner = new Html5Qrcode('driver-barcode-reader', {
      formatsToSupport: [
        Html5QrcodeSupportedFormats.QR_CODE,
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.CODE_39,
        Html5QrcodeSupportedFormats.EAN_13,
      ],
      verbose: false,
      experimentalFeatures: {
        useBarCodeDetectorIfSupported: true,
      },
    })
    await scanner.start(
      { facingMode: 'environment' },
      {
        fps: 15,
        videoConstraints: {
          width: { min: 640, ideal: 1280, max: 1920 },
          height: { min: 480, ideal: 720, max: 1080 },
          facingMode: 'environment',
        },
        qrbox: (w, h) => ({
          width: Math.floor(Math.min(w * 0.9, 450)),
          height: Math.floor(Math.min(h * 0.7, 260)),
        }),
      },
      async (decodedText) => {
        await stopScanner()
        trackingNumber.value = decodedText.trim()
        await findShipment()
      },
      () => {},
    )
    scanning.value = true
  } catch (exception) {
    cameraError.value = 'Kamera tidak dapat dibuka. Izinkan akses kamera atau gunakan input nomor resi manual.'
    await stopScanner()
    if (exception) console.warn(exception)
  }
}

async function findShipment() {
  const value = trackingNumber.value.trim()
  if (!value) {
    error.value = 'Scan barcode atau masukkan nomor resi terlebih dahulu.'
    return
  }
  loading.value = true
  error.value = ''
  notice.value = ''
  shipment.value = null
  try {
    shipment.value = await driverApi.scanShipment(value)
    // Otomatis update status sesuai tahap kurir:
    // 1. Scan Pickup: menunggu_pickup -> berhasil_pickup
    // 4. Scan Akhir: dalam_pengiriman -> diterima
    const current = typeof shipment.value.current_status === 'object' 
      ? shipment.value.current_status?.value 
      : shipment.value.current_status
    if (current === 'menunggu_pickup') {
      await updateStatus('berhasil_pickup')
    } else if (current === 'dalam_pengiriman') {
      await updateStatus('diterima')
    } else if (current === 'berhasil_pickup') {
      notice.value = 'Paket sudah berhasil di-pickup sebelumnya. Siap diserahkan ke gudang/hub.'
    } else if (current === 'diterima') {
      notice.value = 'Paket sudah selesai diantar dan telah diterima oleh penerima.'
    }
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

async function updateStatus(status) {
  if (!shipment.value) return
  actionLoading.value = true
  error.value = ''
  notice.value = ''
  try {
    const isPickup = status === 'berhasil_pickup'
    shipment.value = await driverApi.updateShipmentStatus(shipment.value.id, {
      status,
      note: isPickup ? 'Paket berhasil diambil kurir dari pengirim/merchant.' : 'Paket diserahkan kepada penerima setelah scan barcode.',
    })
    notice.value = isPickup
      ? 'Pickup berhasil dicatat! Paket berhasil diambil kurir dan siap dibawa ke gudang/hub.'
      : 'Serah terima berhasil! Paket telah diserahkan dan diterima penerima.'
  } catch (exception) {
    error.value = exception.message
  } finally {
    actionLoading.value = false
  }
}

onBeforeUnmount(stopScanner)
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-5">
      <div>
        <span class="eyebrow">OPERASIONAL KURIR</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Scan paket</h1>
        <p class="mt-2 text-sm text-slate-500">Scan barcode resi untuk mencatat pickup atau serah terima paket.</p>
      </div>
      <span class="rounded-full bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">Status tercatat langsung</span>
    </div>

    <div class="mt-8 grid gap-5 xl:grid-cols-[1.05fr_.95fr]">
      <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex items-center gap-3"><span class="section-icon"><ScanLine :size="20" /></span><div><h2 class="font-bold">Scan barcode resi</h2><p class="mt-1 text-xs text-slate-500">Arahkan kamera ke barcode Code128 pada label paket.</p></div></div>
        <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-slate-950">
          <div id="driver-barcode-reader" class="min-h-62.5 w-full" />
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
          <button v-if="!scanning" class="primary-btn" @click="startScanner"><Camera :size="17" /> Buka kamera</button>
          <button v-else class="secondary-btn" @click="stopScanner"><StopCircle :size="17" /> Hentikan kamera</button>
        </div>
        <p v-if="cameraError" class="mt-3 rounded-xl bg-amber-50 p-3 text-xs leading-5 text-amber-800">{{ cameraError }}</p>
        <div class="my-5 flex items-center gap-3 text-xs text-slate-400"><span class="h-px flex-1 bg-slate-200" />atau masukkan manual<span class="h-px flex-1 bg-slate-200" /></div>
        <form class="flex gap-2" @submit.prevent="findShipment">
          <input v-model="trackingNumber" class="input" placeholder="Nomor resi, contoh AB-20261108-XXXXX" />
          <button class="secondary-btn shrink-0 px-3" :disabled="loading" aria-label="Cari resi"><Search :size="17" /><span class="hidden sm:inline">Cari</span></button>
        </form>
      </section>

      <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex items-center gap-3"><span class="section-icon"><Package :size="20" /></span><div><h2 class="font-bold">Hasil scan</h2><p class="mt-1 text-xs text-slate-500">Pastikan paket sesuai sebelum memilih tindakan.</p></div></div>
        <p v-if="error" class="alert-error mt-5">{{ error }}</p>
        <p v-if="notice" class="alert-success mt-5">{{ notice }}</p>
        <div v-if="loading" class="mt-5 h-52 animate-pulse rounded-xl bg-slate-100" />
        <div v-else-if="shipment" class="mt-5">
          <div class="rounded-xl bg-slate-50 p-4">
            <div class="flex items-start justify-between gap-3">
              <div>
                <span class="eyebrow">NOMOR RESI</span>
                <b class="mt-2 block text-lg">{{ shipment.tracking_number }}</b>
              </div>
              <StatusPill :value="shipment.current_status" />
            </div>
            <p class="mt-4 text-sm font-semibold text-slate-800">{{ shipment.item_name || 'Paket' }}</p>
            <p class="mt-1 text-xs leading-5 text-slate-500">
              {{ shipment.destination_region?.full_name || 'Tujuan tidak tersedia' }} · {{ shipment.weight }} kg
            </p>

            <!-- Info Tagihan Ongkir COD yang Harus Diterima Kurir saat Pickup -->
            <div v-if="canPickup && shipment.shipping_cost" class="mt-3.5 rounded-xl border border-amber-200 bg-amber-50/80 p-3 text-xs">
              <span class="font-bold text-amber-900 block">💵 Tagih Ongkir Tunai (COD Pickup) ke Pengirim:</span>
              <div class="mt-1 flex items-baseline justify-between">
                <span class="text-amber-800">Jumlah yang harus diterima kurir:</span>
                <b class="text-base font-black text-amber-900">Rp {{ Number(shipment.shipping_cost).toLocaleString('id-ID') }}</b>
              </div>
              <p class="mt-1 text-[11px] text-amber-700 leading-4">Pastikan uang tunai ongkir sudah diterima sebelum mencatat pickup selesai.</p>
            </div>
          </div>
          <div class="mt-5 grid gap-3">
            <button v-if="canPickup" class="primary-btn w-full justify-center bg-amber-500 hover:bg-amber-600" :disabled="actionLoading" @click="updateStatus('berhasil_pickup')">
              <Truck :size="18" />
              {{ actionLoading ? 'Mencatat pickup & pelunasan…' : 'Terima Uang Ongkir & Catat Pickup Selesai' }}
            </button>
            <div v-if="pickedUp" class="flex items-center gap-2 rounded-xl bg-sky-50 p-4 text-sm font-semibold text-sky-800"><CheckCircle2 :size="19" /> Paket berhasil di-pickup. Bawa ke gudang/hub untuk scan penerimaan staff gudang.</div>
            <button v-if="canDeliver" class="primary-btn w-full justify-center bg-emerald-600 hover:bg-emerald-700" :disabled="actionLoading" @click="updateStatus('diterima')"><CheckCircle2 :size="18" />{{ actionLoading ? 'Mencatat serah terima…' : 'Catat Paket Diterima Penerima' }}</button>
            <div v-if="completed" class="flex items-center gap-2 rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800"><CheckCircle2 :size="19" /> Paket sudah diserahkan & diterima oleh penerima.</div>
            <p v-if="!canPickup && !pickedUp && !canDeliver && !completed" class="rounded-xl bg-slate-50 p-4 text-xs leading-5 text-slate-600">Paket sedang dalam proses gudang/hub. Status saat ini: <b>{{ shipment.current_status }}</b>.</p>
          </div>
        </div>
        <div v-else-if="!error" class="grid min-h-52 place-items-center rounded-xl bg-slate-50 p-6 text-center"><div><Package :size="28" class="mx-auto text-slate-300" /><p class="mt-3 text-sm font-semibold text-slate-600">Belum ada paket dipilih</p><p class="mt-1 text-xs text-slate-500">Scan barcode pada label paket untuk memulai.</p></div></div>
      </section>
    </div>
  </AppShell>
</template>

