<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import {
  Barcode,
  Boxes,
  Camera,
  CameraOff,
  CheckCircle2,
  CircleAlert,
  Loader2,
  Lock,
  MapPin,
  Package,
  Plus,
  RefreshCw,
  ScanLine,
  Search,
  ShieldCheck,
  ShieldAlert,
  Sparkles,
  Truck,
  Unlock,
  Upload,
  UserCheck,
  UserPlus,
  UserX,
  Users,
} from '@lucide/vue'
import { useRoute } from 'vue-router'
import AppShell from '../components/AppShell.vue'
import StatusPill from '../components/StatusPill.vue'
import { adminApi, warehouseApi } from '../api/client'

const route = useRoute()
const section = computed(() => route.params.section)
const loading = ref(true)
const error = ref('')
const notice = ref('')

const scanValue = ref('')
const users = ref([])
const vehicles = ref([])
const userFilterRole = ref('')
const userSearch = ref('')
const userActionLoading = ref(null)
const showCreateUserModal = ref(false)
const createUserData = ref({
  name: '',
  email: '',
  password: '',
  role: 'driver',
  phone: '',
})
const createUserLoading = ref(false)
const createUserError = ref('')

// Camera & Scan state
const isCameraOpen = ref(false)
const cameraLoading = ref(false)
const cameraError = ref('')
const availableCameras = ref([])
const selectedCameraId = ref('')
const fileInput = ref(null)
let html5QrScanner = null

const activeShipment = ref(null)
const actionBusy = ref(false)
const lookupLoading = ref(false)
const lastScannedResi = ref('')

const activeManifestInfo = computed(() => {
  if (!activeShipment.value) return null
  const items = activeShipment.value.manifest_items || activeShipment.value.manifestItems || []
  if (!items.length) return null
  const activeItem = items.find(i => {
    const st = i.manifest?.status?.value || i.manifest?.status
    return ['draft', 'siap_berangkat', 'dalam_perjalanan'].includes(st)
  }) || items[items.length - 1]

  if (!activeItem || !activeItem.manifest) return null
  return activeItem.manifest
})

const title = computed(() => ({
  queue: ['Scan & operasional paket', 'Pindai barcode atau masukkan nomor resi untuk update alur pengiriman paket secara otomatis.'],
  algorithm: ['Hasil penjadwalan otomatis', 'Priority scoring dan greedy allocation dijalankan sistem saat paket masuk antrean persiapan.'],
  admin: ['Manajemen Staf & Pengguna', 'Kelola akun staf warehouse, kurir, dan kontrol status aktif/nonaktif akun.'],
}[section.value] || ['Operasional', '']))

async function load() {
  loading.value = true
  error.value = ''
  try {
    if (section.value === 'admin') {
      [users.value, vehicles.value] = await Promise.all([adminApi.users(), adminApi.vehicles()])
    }
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

// Audio feedback on scan
function playBeep() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext
    if (!AudioCtx) return
    const ctx = new AudioCtx()
    const osc = ctx.createOscillator()
    const gain = ctx.createGain()
    osc.type = 'sine'
    osc.frequency.setValueAtTime(920, ctx.currentTime)
    gain.gain.setValueAtTime(0.2, ctx.currentTime)
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.14)
    osc.connect(gain)
    gain.connect(ctx.destination)
    osc.start()
    osc.stop(ctx.currentTime + 0.14)
  } catch (_) {}
}

async function loadCameras() {
  try {
    const { Html5Qrcode } = await import('html5-qrcode')
    const devices = await Html5Qrcode.getCameras()
    if (devices && devices.length) {
      availableCameras.value = devices
      if (!selectedCameraId.value) {
        // Cari kamera belakang jika ada, jika tidak pakai kamera pertama
        const backCam = devices.find(d => /back|rear|environment/i.test(d.label))
        selectedCameraId.value = backCam ? backCam.id : devices[0].id
      }
    }
  } catch (_) {}
}

async function startCamera() {
  cameraError.value = ''
  isCameraOpen.value = true
  cameraLoading.value = true
  await nextTick()

  try {
    const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode')

    await loadCameras()

    if (!html5QrScanner) {
      html5QrScanner = new Html5Qrcode('camera-stream-box', {
        formatsToSupport: [
          Html5QrcodeSupportedFormats.QR_CODE,
          Html5QrcodeSupportedFormats.CODE_128,
          Html5QrcodeSupportedFormats.CODE_39,
          Html5QrcodeSupportedFormats.EAN_13,
          Html5QrcodeSupportedFormats.UPC_A,
          Html5QrcodeSupportedFormats.ITF,
          Html5QrcodeSupportedFormats.CODABAR,
        ],
        verbose: false,
        experimentalFeatures: {
          useBarCodeDetectorIfSupported: true,
        },
      })
    }

    const cameraConstraint = selectedCameraId.value
      ? { deviceId: { exact: selectedCameraId.value } }
      : { facingMode: 'environment' }

    await html5QrScanner.start(
      cameraConstraint,
      {
        fps: 15,
        videoConstraints: {
          width: { min: 640, ideal: 1280, max: 1920 },
          height: { min: 480, ideal: 720, max: 1080 },
          ...(selectedCameraId.value ? { deviceId: { exact: selectedCameraId.value } } : {}),
        },
        qrbox: (viewfinderWidth, viewfinderHeight) => ({
          width: Math.floor(Math.min(viewfinderWidth * 0.9, 460)),
          height: Math.floor(Math.min(viewfinderHeight * 0.7, 260)),
        }),
      },
      async (decodedText) => {
        if (!decodedText || decodedText === lastScannedResi.value) return
        lastScannedResi.value = decodedText
        playBeep()
        scanValue.value = decodedText.trim()

        try {
          await html5QrScanner.pause(true)
        } catch (_) {}

        await handleScanOrSubmit()
      },
      () => {
        // Frame decoding - ignore
      }
    )
  } catch (err) {
    cameraError.value = 'Gagal mengakses kamera: ' + (err.message || 'Pastikan izin kamera diaktifkan.')
  } finally {
    cameraLoading.value = false
  }
}

async function switchCamera(deviceId) {
  selectedCameraId.value = deviceId
  if (isCameraOpen.value) {
    await stopCamera()
    await startCamera()
  }
}

function triggerFileUpload() {
  if (fileInput.value) {
    fileInput.value.click()
  }
}

async function handleFileUpload(event) {
  const file = event.target.files?.[0]
  if (!file) return

  lookupLoading.value = true
  actionBusy.value = true
  error.value = ''
  notice.value = ''

  let tempContainer = null
  let fileScanner = null

  try {
    const { Html5Qrcode, Html5QrcodeSupportedFormats } = await import('html5-qrcode')

    tempContainer = document.createElement('div')
    tempContainer.id = 'temp-scanner-' + Date.now()
    tempContainer.style.display = 'none'
    document.body.appendChild(tempContainer)

    fileScanner = new Html5Qrcode(tempContainer.id, {
      formatsToSupport: [
        Html5QrcodeSupportedFormats.QR_CODE,
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.CODE_39,
        Html5QrcodeSupportedFormats.EAN_13,
        Html5QrcodeSupportedFormats.UPC_A,
      ],
      verbose: false,
      experimentalFeatures: {
        useBarCodeDetectorIfSupported: true,
      },
    })

    const decodedText = await fileScanner.scanFile(file, false)
    if (decodedText) {
      playBeep()
      scanValue.value = decodedText.trim()
      await handleScanOrSubmit()
    } else {
      error.value = 'Tidak ada barcode atau QR code yang terdeteksi dari file gambar ini.'
    }
  } catch (err) {
    error.value = 'Gagal memindai gambar: ' + (err?.message || 'Barcode tidak terbaca. Pastikan gambar cukup terang dan tajam.')
  } finally {
    if (fileScanner) {
      try { await fileScanner.clear() } catch (_) {}
    }
    if (tempContainer && tempContainer.parentNode) {
      tempContainer.parentNode.removeChild(tempContainer)
    }
    lookupLoading.value = false
    actionBusy.value = false
    event.target.value = ''
  }
}

async function stopCamera() {
  if (html5QrScanner) {
    try {
      if (html5QrScanner.isScanning) {
        await html5QrScanner.stop()
      }
      await html5QrScanner.clear()
    } catch (_) {}
    html5QrScanner = null
  }
  isCameraOpen.value = false
  cameraLoading.value = false
}

// Otomatis eksekusi pembaruan status sesuai alur tanpa perlu memilih status manual
async function handleScanOrSubmit() {
  const resi = scanValue.value.trim()
  if (!resi) return
  lookupLoading.value = true
  actionBusy.value = true
  error.value = ''
  notice.value = ''

  try {
    const res = await warehouseApi.scanAction({
      tracking_number: resi,
      action: 'auto',
    })
    notice.value = res.message || 'Status paket berhasil diperbarui otomatis.'
    activeShipment.value = res.data

    // Bersihkan input untuk scan berikutnya
    scanValue.value = ''

    // Resume kamera jika masih aktif
    if (isCameraOpen.value && html5QrScanner) {
      setTimeout(() => {
        lastScannedResi.value = ''
        try {
          html5QrScanner.resume()
        } catch (_) {}
      }, 1500)
    }
  } catch (e) {
    error.value = e.message || `Paket dengan resi '${resi}' tidak ditemukan.`
    if (html5QrScanner) {
      setTimeout(() => {
        try {
          html5QrScanner.resume()
        } catch (_) {}
      }, 1500)
    }
  } finally {
    lookupLoading.value = false
    actionBusy.value = false
  }
}

const filteredUsers = computed(() => {
  return (users.value || []).filter((u) => {
    const roleVal = typeof u.role === 'object' ? u.role?.value : u.role
    // Hanya tampilkan staf operasional (driver dan warehouse_staff)
    if (!['driver', 'warehouse_staff'].includes(roleVal)) return false

    if (userFilterRole.value && roleVal !== userFilterRole.value) return false
    if (userSearch.value) {
      const q = userSearch.value.toLowerCase()
      return (
        (u.name && u.name.toLowerCase().includes(q)) ||
        (u.email && u.email.toLowerCase().includes(q)) ||
        (u.phone && u.phone.toLowerCase().includes(q))
      )
    }
    return true
  })
})

async function toggleUserStatus(user) {
  userActionLoading.value = user.id
  error.value = ''
  notice.value = ''
  try {
    if (user.is_active) {
      await adminApi.deactivateUser(user.id)
      user.is_active = false
      notice.value = `Akun ${user.name} (${user.email}) berhasil dinonaktifkan. Pengguna tidak dapat login.`
    } else {
      await adminApi.activateUser(user.id)
      user.is_active = true
      notice.value = `Akun ${user.name} (${user.email}) berhasil diaktifkan kembali.`
    }
  } catch (e) {
    error.value = e.message || 'Gagal mengubah status akun'
  } finally {
    userActionLoading.value = null
  }
}

async function handleCreateUser() {
  createUserError.value = ''
  createUserLoading.value = true
  try {
    const res = await adminApi.createUser(createUserData.value)
    notice.value = `Akun baru ${res.name} (${res.email}) berhasil dibuat!`
    showCreateUserModal.value = false
    createUserData.value = {
      name: '',
      email: '',
      password: '',
      role: 'driver',
      phone: '',
    }
    // Reload users
    users.value = await adminApi.users()
  } catch (e) {
    createUserError.value = e.message || 'Gagal membuat akun user'
  } finally {
    createUserLoading.value = false
  }
}

watch(section, () => {
  stopCamera()
  load()
})

onMounted(load)
onBeforeUnmount(stopCamera)
</script>

<template>
  <AppShell>
    <div>
      <span class="eyebrow">OPERASIONAL GUDANG</span>
      <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ title[0] }}</h1>
      <p class="mt-2 text-sm text-slate-500">{{ title[1] }}</p>
    </div>

    <div v-if="error" class="alert-error mt-6">{{ error }}</div>
    <div v-if="notice" class="alert-success mt-6 flex items-center gap-2">
      <CheckCircle2 :size="18" class="shrink-0" />
      <span>{{ notice }}</span>
    </div>
    <div v-if="loading" class="mt-8 h-64 animate-pulse rounded-2xl bg-slate-200" />

    <template v-else-if="section === 'queue'">
      <section class="mt-8 grid gap-6 xl:grid-cols-[1.1fr_.9fr]">
        <!-- Scanner & Search Box -->
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <span class="grid size-11 place-items-center rounded-xl bg-teal-50 text-teal-700">
                <Barcode :size="22" />
              </span>
              <div>
                <h2 class="font-bold text-slate-900">Scan Barcode / Resi Otomatis</h2>
                <p class="text-xs text-slate-500">Scan via kamera web, upload foto resi, atau input manual.</p>
              </div>
            </div>

            <!-- Action buttons: Upload File & Camera Toggle -->
            <div class="flex items-center gap-2">
              <input
                ref="fileInput"
                type="file"
                accept="image/*"
                class="hidden"
                @change="handleFileUpload"
              />
              <button
                type="button"
                @click="triggerFileUpload"
                :disabled="lookupLoading || actionBusy"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-2xs"
                title="Unggah foto atau screenshot barcode / QR code"
              >
                <Upload :size="15" />
                <span>Upload Foto/File</span>
              </button>

              <button
                type="button"
                @click="isCameraOpen ? stopCamera() : startCamera()"
                class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold transition"
                :class="isCameraOpen
                  ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100'
                  : 'border-teal-200 bg-teal-50 text-teal-800 hover:bg-teal-100'"
              >
                <CameraOff v-if="isCameraOpen" :size="15" />
                <Camera v-else :size="15" />
                <span>{{ isCameraOpen ? 'Tutup Kamera' : 'Buka Kamera' }}</span>
              </button>
            </div>
          </div>

          <!-- Camera Stream Viewport -->
          <div v-if="isCameraOpen" class="mt-5 space-y-3">
            <!-- Camera Selector Dropdown (if multiple cameras detected) -->
            <div v-if="availableCameras.length > 1" class="flex items-center justify-between gap-2 bg-slate-50 px-3 py-2 rounded-xl border border-slate-200 text-xs">
              <span class="font-medium text-slate-600">Pilih Kamera:</span>
              <select
                :value="selectedCameraId"
                @change="switchCamera($event.target.value)"
                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-800 focus:outline-teal-500 max-w-[260px] truncate"
              >
                <option v-for="cam in availableCameras" :key="cam.id" :value="cam.id">
                  {{ cam.label || 'Kamera ' + cam.id.slice(0, 8) }}
                </option>
              </select>
            </div>

            <div class="relative overflow-hidden rounded-xl border border-slate-800 bg-slate-950">
              <div id="camera-stream-box" class="min-h-64 w-full"></div>

              <div v-if="cameraLoading" class="absolute inset-0 flex flex-col items-center justify-center bg-slate-950/80 text-white">
                <Loader2 :size="26" class="animate-spin text-teal-400" />
                <p class="mt-2 text-xs font-medium">Menghubungkan ke kamera...</p>
              </div>

              <!-- Reticle overlay hint -->
              <div class="pointer-events-none absolute bottom-3 inset-x-0 text-center">
                <span class="rounded-full bg-slate-900/80 px-3.5 py-1 text-xs font-medium text-slate-200 backdrop-blur-xs">
                  Arahkan barcode atau QR code resi ke dalam area kamera
                </span>
              </div>
            </div>

            <div v-if="cameraError" class="rounded-xl bg-rose-50 p-3 text-xs text-rose-700">
              {{ cameraError }}
              <button @click="startCamera" class="ml-2 font-bold underline">Coba lagi</button>
            </div>
          </div>

          <!-- Input field for manual or scanned resi -->
          <div class="mt-5">
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">
              Nomor Resi Paket
            </label>
            <form @submit.prevent="handleScanOrSubmit" class="relative flex items-center">
              <input
                v-model="scanValue"
                class="input pr-28 text-sm"
                placeholder="Masukkan nomor resi lalu tekan Enter..."
                :disabled="actionBusy"
              />
              <button
                type="submit"
                :disabled="lookupLoading || actionBusy || !scanValue.trim()"
                class="primary-btn absolute right-1.5 top-1.5 bottom-1.5 px-4 text-xs flex items-center gap-1.5"
              >
                <Loader2 v-if="lookupLoading || actionBusy" :size="14" class="animate-spin" />
                <span v-else>Proses Resi</span>
              </button>
            </form>
          </div>
        </article>

        <!-- Right Side: Hasil Pemrosesan Terakhir -->
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex flex-col justify-between">
          <div>
            <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
              <span class="grid size-10 place-items-center rounded-xl bg-slate-100 text-slate-700">
                <Package :size="20" />
              </span>
              <div>
                <h3 class="font-bold text-slate-900">Hasil Pemrosesan Terakhir</h3>
                <p class="text-xs text-slate-500">Informasi paket yang baru saja di-scan.</p>
              </div>
            </div>

            <div v-if="activeShipment" class="mt-5 space-y-4">
              <div class="rounded-xl bg-teal-50/50 border border-teal-100 p-4">
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <span class="rounded bg-teal-100 px-2 py-0.5 font-mono text-xs font-bold text-teal-900">
                      {{ activeShipment.tracking_number }}
                    </span>
                    <h4 class="mt-2 text-base font-bold text-slate-900">{{ activeShipment.item_name || 'Paket' }}</h4>
                    <p class="mt-0.5 text-xs text-slate-600">
                      Berat: <b>{{ activeShipment.weight }} kg</b> · Layanan: <b>{{ activeShipment.service?.name || '-' }}</b>
                    </p>
                    <p class="mt-1 flex items-center gap-1 text-xs text-slate-500">
                      <MapPin :size="13" class="text-slate-400" />
                      {{ activeShipment.destination_region?.city_name || activeShipment.destination || '-' }}
                    </p>
                  </div>
                  <StatusPill :value="activeShipment.current_status" />
                </div>
              </div>

              <!-- Info Armada & Manifest Penugasan Truk -->
              <div v-if="activeManifestInfo" class="rounded-xl bg-teal-50/80 border border-teal-200 p-3.5 text-xs space-y-1.5">
                <div class="flex items-center justify-between text-teal-900 font-bold">
                  <span class="flex items-center gap-1.5">
                    <Truck :size="16" class="text-teal-700" />
                    {{ activeManifestInfo.vehicle?.vehicle_type || 'Armada Truk' }} ({{ activeManifestInfo.vehicle?.plate_number || activeManifestInfo.vehicle?.code || '-' }})
                  </span>
                  <span class="font-mono text-[11px] bg-teal-100 px-2 py-0.5 rounded text-teal-900">
                    {{ activeManifestInfo.manifest_number }}
                  </span>
                </div>
                <div class="flex items-center justify-between text-teal-800 text-[11px]">
                  <span>Driver Penanggung Jawab:</span>
                  <b class="text-slate-900">{{ activeManifestInfo.driver?.name || 'Driver' }}</b>
                </div>
              </div>

              <div class="rounded-xl bg-slate-50 p-4 border border-slate-100 text-xs space-y-2 text-slate-600">
                <div class="flex justify-between">
                  <span>Pengirim:</span>
                  <span class="font-semibold text-slate-800">{{ activeShipment.sender_name || activeShipment.supplier?.name || '-' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Penerima:</span>
                  <span class="font-semibold text-slate-800">{{ activeShipment.recipient_name || '-' }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Alamat Tujuan:</span>
                  <span class="font-semibold text-slate-800 text-right truncate max-w-xs">{{ activeShipment.destination_address || '-' }}</span>
                </div>
              </div>
            </div>

            <div v-else class="mt-12 text-center text-slate-400">
              <ScanLine :size="40" class="mx-auto text-slate-300 stroke-1" />
              <p class="mt-3 text-sm font-medium text-slate-500">Belum ada paket yang di-scan</p>
              <p class="mt-1 text-xs text-slate-400">Pindai barcode atau masukkan nomor resi di sebelah kiri.</p>
            </div>
          </div>

          <div v-if="actionBusy" class="mt-6 flex items-center justify-center gap-2 rounded-xl bg-teal-50 p-3 text-xs font-semibold text-teal-800">
            <Loader2 :size="16" class="animate-spin text-teal-600" />
            <span>Memperbarui status paket di sistem...</span>
          </div>
        </article>
      </section>
    </template>

    <template v-else-if="section === 'algorithm'">
      <section class="mt-8 rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-5">
          <div class="flex items-center gap-3">
            <span class="grid size-10 place-items-center rounded-xl bg-violet-50 text-violet-700">
              <Sparkles :size="20" />
            </span>
            <div>
              <h2 class="font-bold">Antrean prioritas</h2>
              <p class="text-xs text-slate-500">Urutan paket ditentukan oleh nilai priority score sistem.</p>
            </div>
          </div>
        </div>
      </section>
    </template>

    <template v-else-if="section === 'admin'">
      <div class="mt-8 space-y-8">
        <!-- Staff Management Card -->
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="flex items-center gap-3">
              <span class="grid size-11 place-items-center rounded-xl bg-violet-50 text-violet-700">
                <Users :size="22" />
              </span>
              <div>
                <h2 class="text-lg font-bold text-slate-900">Kelola Akun Staf & Kurir</h2>
                <p class="text-xs text-slate-500">Aktifkan atau nonaktifkan akses login akun staf gudang, kurir/driver, dan pengirim.</p>
              </div>
            </div>
            <button
              @click="showCreateUserModal = true"
              class="primary-btn flex items-center gap-2 text-xs"
            >
              <UserPlus :size="16" />
              <span>Tambah Staf / Akun Baru</span>
            </button>
          </div>

          <!-- Filters & Search -->
          <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
              <button
                @click="userFilterRole = ''"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                :class="userFilterRole === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
              >
                Semua Staf ({{ users.filter(u => ['driver', 'warehouse_staff'].includes(u.role?.value || u.role)).length }})
              </button>
              <button
                @click="userFilterRole = 'driver'"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                :class="userFilterRole === 'driver' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
              >
                Kurir / Driver ({{ users.filter(u => (u.role?.value || u.role) === 'driver').length }})
              </button>
              <button
                @click="userFilterRole = 'warehouse_staff'"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                :class="userFilterRole === 'warehouse_staff' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
              >
                Warehouse Staff ({{ users.filter(u => (u.role?.value || u.role) === 'warehouse_staff').length }})
              </button>
            </div>

            <div class="relative w-full sm:w-64">
              <Search :size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                v-model="userSearch"
                placeholder="Cari nama, email, telp..."
                class="input pl-9 text-xs"
              />
            </div>
          </div>

          <!-- User Table / List -->
          <div class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-100 bg-slate-50/70 text-slate-500">
                  <th class="px-4 py-3 font-semibold">Nama & Email</th>
                  <th class="px-4 py-3 font-semibold">Role</th>
                  <th class="px-4 py-3 font-semibold">Kontak</th>
                  <th class="px-4 py-3 font-semibold text-center">Status Login</th>
                  <th class="px-4 py-3 font-semibold text-right">Tindakan Kontrol</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr
                  v-for="user in filteredUsers"
                  :key="user.id"
                  class="hover:bg-slate-50/50 transition"
                  :class="!user.is_active ? 'bg-rose-50/20' : ''"
                >
                  <td class="px-4 py-3.5">
                    <div class="font-bold text-slate-900">{{ user.name }}</div>
                    <div class="text-slate-500 font-mono">{{ user.email }}</div>
                  </td>
                  <td class="px-4 py-3.5">
                    <span
                      class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                      :class="{
                        'bg-amber-100 text-amber-800': (user.role?.value || user.role) === 'driver',
                        'bg-sky-100 text-sky-800': (user.role?.value || user.role) === 'warehouse_staff',
                        'bg-violet-100 text-violet-800': (user.role?.value || user.role) === 'kepala_gudang',
                        'bg-emerald-100 text-emerald-800': (user.role?.value || user.role) === 'supplier',
                        'bg-slate-100 text-slate-700': (user.role?.value || user.role) === 'customer',
                      }"
                    >
                      {{
                        {
                          driver: 'Kurir / Driver',
                          warehouse_staff: 'Warehouse Staff',
                          kepala_gudang: 'Kepala Gudang',
                          supplier: 'Supplier / Pengirim',
                          customer: 'Penerima / Customer',
                        }[user.role?.value || user.role] || user.role
                      }}
                    </span>
                  </td>
                  <td class="px-4 py-3.5 text-slate-600">
                    {{ user.phone || '-' }}
                  </td>
                  <td class="px-4 py-3.5 text-center">
                    <span
                      v-if="user.is_active"
                      class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 border border-emerald-200/60"
                    >
                      <ShieldCheck :size="13" />
                      Aktif (Bisa Login)
                    </span>
                    <span
                      v-else
                      class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 border border-rose-200/60"
                    >
                      <ShieldAlert :size="13" />
                      Nonaktif (Dilarang Login)
                    </span>
                  </td>
                  <td class="px-4 py-3.5 text-right">
                    <button
                      v-if="user.is_active"
                      @click="toggleUserStatus(user)"
                      :disabled="userActionLoading === user.id"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition disabled:opacity-50"
                      title="Nonaktifkan akun ini agar tidak bisa login"
                    >
                      <Loader2 v-if="userActionLoading === user.id" :size="13" class="animate-spin" />
                      <UserX v-else :size="13" />
                      <span>Nonaktifkan</span>
                    </button>
                    <button
                      v-else
                      @click="toggleUserStatus(user)"
                      :disabled="userActionLoading === user.id"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition disabled:opacity-50"
                      title="Aktifkan kembali akun ini agar bisa login"
                    >
                      <Loader2 v-if="userActionLoading === user.id" :size="13" class="animate-spin" />
                      <UserCheck v-else :size="13" />
                      <span>Aktifkan Kembali</span>
                    </button>
                  </td>
                </tr>
                <tr v-if="filteredUsers.length === 0">
                  <td colspan="5" class="py-8 text-center text-slate-400">
                    Tidak ada staf atau akun pengguna yang cocok dengan kriteria pencarian.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </article>

        <!-- Master Armada Ringkasan -->
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
          <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
            <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700">
              <Boxes :size="20" />
            </span>
            <div>
              <h2 class="font-bold text-slate-900">Daftar Armada Terdaftar</h2>
              <p class="text-xs text-slate-500">Seluruh armada truk dan kendaraan operasional terdata di sistem.</p>
            </div>
          </div>
          <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
              v-for="vehicle in vehicles"
              :key="vehicle.id"
              class="rounded-xl border border-slate-200 p-4 bg-slate-50/50"
            >
              <div class="flex items-start justify-between">
                <div>
                  <b class="text-sm text-slate-900">{{ vehicle.plate_number }}</b>
                  <p class="text-xs text-slate-500">{{ vehicle.vehicle_type }} ({{ vehicle.code }})</p>
                </div>
                <StatusPill :value="vehicle.status" />
              </div>
              <div class="mt-3 flex justify-between text-xs text-slate-600 border-t border-slate-100 pt-2">
                <span>Kapasitas: <b>{{ vehicle.max_weight }} kg</b></span>
                <span>Driver: <b>{{ vehicle.current_driver?.name || 'Belum ditautkan' }}</b></span>
              </div>
            </div>
          </div>
        </article>
      </div>

      <!-- Modal Tambah Akun Baru -->
      <div
        v-if="showCreateUserModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
      >
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 flex items-center gap-2">
              <UserPlus :size="18" class="text-teal-600" />
              Tambah Akun Staf / Kurir
            </h3>
            <button
              @click="showCreateUserModal = false"
              class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
            >
              ✕
            </button>
          </div>

          <p v-if="createUserError" class="alert-error mt-4 text-xs">{{ createUserError }}</p>

          <form @submit.prevent="handleCreateUser" class="mt-4 space-y-3.5 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
              <input
                v-model="createUserData.name"
                class="input"
                placeholder="Contoh: Budi Santoso"
                required
              />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Alamat Email (Untuk Login)</label>
              <input
                v-model="createUserData.email"
                type="email"
                class="input"
                placeholder="budi@antarbarang.com"
                required
              />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Password Sementara</label>
              <input
                v-model="createUserData.password"
                type="password"
                class="input"
                placeholder="Minimal 6 karakter"
                required
                minlength="6"
              />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Role Akun</label>
              <select v-model="createUserData.role" class="input" required>
                <option value="driver">Kurir / Driver</option>
                <option value="warehouse_staff">Warehouse Staff (Gudang)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
              <input
                v-model="createUserData.phone"
                class="input"
                placeholder="0812xxxxxxxx"
              />
            </div>

            <div class="mt-6 flex justify-end gap-2 pt-2">
              <button
                type="button"
                @click="showCreateUserModal = false"
                class="secondary-btn"
                :disabled="createUserLoading"
              >
                Batal
              </button>
              <button
                type="submit"
                class="primary-btn"
                :disabled="createUserLoading"
              >
                <Loader2 v-if="createUserLoading" :size="14" class="animate-spin" />
                <span v-else>Simpan & Aktifkan</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </template>
  </AppShell>
</template>

<style scoped>
:deep(#camera-stream-box video) {
  width: 100% !important;
  max-height: 280px !important;
  object-fit: cover !important;
  border-radius: 0.75rem !important;
}
</style>
