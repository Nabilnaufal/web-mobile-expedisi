<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Check, CheckCircle2, MapPin, Navigation, Printer, Send, Truck, WalletCards } from '@lucide/vue'
import { useRouter } from 'vue-router'
import AppShell from '../components/AppShell.vue'
import MapPicker from '../components/MapPicker.vue'
import { publicApi, supplierApi } from '../api/client'

const router = useRouter()
const step = ref(1)
const steps = ['Data paket', 'Alamat tujuan', 'Lokasi pickup', 'Pilih tarif']
const loading = ref(true); const loadingCities = ref(false); const loadingDistricts = ref(false); const quoteLoading = ref(false); const sending = ref(false)
const error = ref(''); const quoteError = ref(''); const success = ref(null)
const services = ref([]); const provinces = ref([]); const cities = ref([]); const districts = ref([]); const regions = ref([]); const config = ref(null); const quoteOptions = ref([])
const form = ref({ service_id: '', origin_region_id: '', destination_region_id: '', province_id: '', province_name: '', city_id: '', city_name: '', district_id: '', district_name: '', item_name: '', quantity: 1, weight: '', length: '', width: '', height: '', sender_name: '', sender_phone: '', pickup_address: '', delivery_address: '', recipient_name: '', recipient_phone: '', pickup: null, delivery: null })
const selectedServiceId = computed(() => Number(form.value.service_id) || null)
const selectedProvince = computed(() => provinces.value.find((item) => String(item.id) === String(form.value.province_id)))
const selectedCity = computed(() => cities.value.find((item) => String(item.id) === String(form.value.city_id)))
const selectedDistrict = computed(() => districts.value.find((item) => String(item.id) === String(form.value.district_id)))
const selectedQuote = computed(() => quoteOptions.value.find((item) => Number(item.service?.id) === selectedServiceId.value))
const pickupDistance = computed(() => { if (!form.value.pickup || !config.value) return null; const toRad = (value) => value * Math.PI / 180; const hub = config.value.distribution_center; const dLat = toRad(form.value.pickup.latitude - Number(hub.latitude)); const dLng = toRad(form.value.pickup.longitude - Number(hub.longitude)); const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(Number(hub.latitude))) * Math.cos(toRad(Number(form.value.pickup.latitude))) * Math.sin(dLng / 2) ** 2; return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)) })
const validPickup = computed(() => pickupDistance.value !== null && pickupDistance.value <= Number(config.value?.pickup_max_distance_km || 30))
const canQuote = computed(() => Boolean(form.value.origin_region_id && form.value.destination_region_id && form.value.weight))

async function load() { loading.value = true; try { const [serviceData, regionData, operationalConfig, provinceData] = await Promise.all([publicApi.services(), publicApi.regions(), publicApi.config(), publicApi.rajaProvinces()]); services.value = serviceData; regions.value = regionData; config.value = operationalConfig; provinces.value = provinceData; form.value.origin_region_id = regions.value.find((region) => region.zone_code === 'MMTC')?.id || '' } catch (exception) { error.value = exception.message } finally { loading.value = false } }
async function chooseProvince() { const province = selectedProvince.value; form.value.province_name = province?.name || ''; form.value.city_id = ''; form.value.city_name = ''; form.value.district_id = ''; form.value.district_name = ''; form.value.destination_region_id = ''; cities.value = []; districts.value = []; quoteOptions.value = []; if (!province) return; loadingCities.value = true; try { cities.value = await publicApi.rajaCities(province.id, province.name) } catch (exception) { error.value = exception.message } finally { loadingCities.value = false } }
async function chooseCity() { const city = selectedCity.value; form.value.city_name = city?.name || ''; form.value.district_id = ''; form.value.district_name = ''; form.value.destination_region_id = ''; districts.value = []; quoteOptions.value = []; if (!city) return; loadingDistricts.value = true; try { districts.value = await publicApi.rajaDistricts(city.id) } catch (exception) { error.value = exception.message } finally { loadingDistricts.value = false } }
async function chooseDistrict() { const district = selectedDistrict.value; form.value.district_name = district?.name || ''; form.value.destination_region_id = ''; quoteOptions.value = []; if (!district || !selectedProvince.value || !selectedCity.value) return; try { const region = await supplierApi.resolveRegion({ raja_destination_id: district.id, province_name: selectedProvince.value.name, city_name: selectedCity.value.name, district_name: district.name }); form.value.destination_region_id = region.id; await calculateQuotes() } catch (exception) { error.value = exception.message } }
function normalizeLocationName(value) { return String(value || '').toUpperCase().replace(/[^A-Z0-9]+/g, ' ').replace(/\b(PROVINSI|PROVINCE|KOTA|KABUPATEN|KAB|REGENCY|CITY)\b/g, '').replace(/\s+/g, ' ').trim() }
function findLocationOption(options, candidates) {
  const names = candidates.filter(Boolean).map(normalizeLocationName).filter(Boolean)
  return options.find((option) => names.includes(normalizeLocationName(option.name))) || options.find((option) => {
    const optionName = normalizeLocationName(option.name)
    return names.some((name) => name.length > 4 && (name.includes(optionName) || optionName.includes(name)))
  })
}
async function selectDeliveryLocation(place) {
  const address = place.address || {}
  error.value = ''
  const province = findLocationOption(provinces.value, [address.state, address.province, address.region])
  if (!province) { error.value = 'Provinsi dari lokasi terpilih belum termasuk wilayah layanan.'; return }
  form.value.province_id = province.id
  await chooseProvince()
  const city = findLocationOption(cities.value, [address.city, address.town, address.municipality, address.county, address.city_district, address.state_district])
  if (!city) { error.value = 'Kota atau kabupaten belum dapat dicocokkan. Silakan pilih dari dropdown.'; return }
  form.value.city_id = city.id
  await chooseCity()
  const district = findLocationOption(districts.value, [address.district, address.city_district, address.suburb, address.neighbourhood, address.village])
  if (!district) { error.value = 'Kecamatan belum dapat dicocokkan. Silakan pilih dari dropdown.'; return }
  form.value.district_id = district.id
  await chooseDistrict()
}
async function calculateQuotes() { if (!canQuote.value) return; quoteLoading.value = true; quoteError.value = ''; quoteOptions.value = []; try { const payload = { origin_region_id: Number(form.value.origin_region_id), destination_region_id: Number(form.value.destination_region_id), weight: Number(form.value.weight), length: form.value.length ? Number(form.value.length) : undefined, width: form.value.width ? Number(form.value.width) : undefined, height: form.value.height ? Number(form.value.height) : undefined }; const results = await Promise.all(services.value.map((service) => publicApi.quote({ ...payload, service_id: Number(service.id) }))); quoteOptions.value = results.sort((first, second) => Number(first.shipping_cost) - Number(second.shipping_cost)) } catch (exception) { quoteError.value = exception.message } finally { quoteLoading.value = false } }
function chooseService(quote) { form.value.service_id = quote.service.id }
function nextStep() {
  error.value = ''
  if (step.value === 1 && (!form.value.item_name || !form.value.weight || !form.value.quantity)) { error.value = 'Lengkapi nama barang, berat, dan jumlah paket terlebih dahulu.'; return }
  if (step.value === 2 && (!form.value.destination_region_id || !form.value.recipient_name || !form.value.recipient_phone || !form.value.delivery_address || !form.value.delivery)) { error.value = 'Lengkapi pilihan wilayah, data penerima, alamat, dan titik lokasi penerima.'; return }
  if (step.value === 3 && (!form.value.sender_name || !form.value.sender_phone || !form.value.pickup_address || !validPickup.value)) { error.value = 'Lengkapi nama, nomor telepon pengirim, alamat pickup, dan titik pickup dalam radius layanan DC MMTC.'; return }
  if (step.value < steps.length) step.value += 1
}
function previousStep() { error.value = ''; if (step.value > 1) step.value -= 1 }
function openLabel() { if (success.value?.id) router.push(`/shipments/${success.value.id}/label`) }
async function submit() { error.value = ''; success.value = null; if (!selectedQuote.value) { error.value = 'Pilih satu layanan pengiriman sebelum mengonfirmasi pickup.'; return } if (!validPickup.value) { error.value = 'Pilih titik pickup dalam radius layanan DC MMTC terlebih dahulu.'; return } if (!form.value.delivery) { error.value = 'Pilih titik lokasi penerima pada peta.'; return } sending.value = true; try { success.value = await supplierApi.create({ ...form.value, service_id: Number(form.value.service_id), origin_region_id: Number(form.value.origin_region_id), destination_region_id: Number(form.value.destination_region_id), quantity: Number(form.value.quantity), weight: Number(form.value.weight), length: form.value.length ? Number(form.value.length) : null, width: form.value.width ? Number(form.value.width) : null, height: form.value.height ? Number(form.value.height) : null, pickup_latitude: form.value.pickup.latitude, pickup_longitude: form.value.pickup.longitude, delivery_latitude: form.value.delivery.latitude, delivery_longitude: form.value.delivery.longitude }) } catch (exception) { error.value = exception.message } finally { sending.value = false } }
watch(() => [form.value.weight, form.value.length, form.value.width, form.value.height], () => { if (form.value.destination_region_id) calculateQuotes() })
onMounted(load)
</script>

<template>
  <AppShell>
    <span class="eyebrow">PENGIRIMAN BARU</span>
    <h1 class="mt-2 text-3xl font-bold tracking-tight">Kirim paket dari rumah</h1>
    <p class="mt-2 text-sm text-slate-500">Lengkapi alamat tujuan, lihat pilihan tarif, lalu konfirmasi agar kurir menjemput paket.</p>
    <div class="mt-7 grid max-w-5xl grid-cols-4 gap-2 sm:gap-4">
      <div v-for="(label, index) in steps" :key="label" class="flex items-center gap-2 text-xs font-bold" :class="step >= index + 1 ? 'text-blue-700' : 'text-slate-400'">
        <span class="step" :class="step >= index + 1 ? 'step-active' : ''">{{ index + 1 }}</span><span class="hidden sm:inline">{{ label }}</span>
      </div>
    </div>
    <div v-if="loading" class="mt-8 h-100 animate-pulse rounded-2xl bg-slate-200" />
    <template v-else>
      <div v-if="error" class="alert-error mt-6">{{ error }}</div>
      <section v-if="success" class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
        <CheckCircle2 :size="28" class="text-emerald-600" /><h2 class="mt-3 text-lg font-bold">Pickup berhasil dikonfirmasi</h2>
        <p class="mt-1 text-sm text-emerald-800">Nomor resi: <b>{{ success.tracking_number }}</b>. Permintaan penjemputan sudah masuk ke antrean operasional.</p>
        <div class="mt-4 flex flex-wrap gap-3"><button class="primary-btn" @click="openLabel"><Printer :size="17" /> Cetak resi</button><button class="secondary-btn" @click="router.push('/')">Kembali ke dashboard</button></div>
      </section>
      <form v-else class="mt-8 max-w-4xl" @submit.prevent="step === 4 ? submit() : nextStep()">
        <section v-if="step === 1" class="form-card">
          <div class="flex items-center gap-3"><span class="section-icon"><WalletCards :size="19" /></span><div><h2>Data paket</h2><p class="mt-1 text-xs text-slate-500">Informasi barang yang akan dijemput.</p></div></div>
          <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="field sm:col-span-2">Nama barang<input v-model="form.item_name" class="input" required /></label>
            <label class="field">Berat (kg)<input v-model="form.weight" class="input" type="number" min="0.1" step="0.1" required /></label>
            <label class="field">Jumlah<input v-model="form.quantity" class="input" type="number" min="1" required /></label>
            <label class="field">Panjang (cm)<input v-model="form.length" class="input" type="number" min="1" /></label>
            <label class="field">Lebar (cm)<input v-model="form.width" class="input" type="number" min="1" /></label>
            <label class="field">Tinggi (cm)<input v-model="form.height" class="input" type="number" min="1" /></label>
          </div>
        </section>
        <section v-if="step === 2" class="form-card">
          <div class="flex items-center gap-3"><span class="section-icon"><MapPin :size="19" /></span><div><h2>Alamat tujuan</h2><p class="mt-1 text-xs text-slate-500">Pengiriman saat ini tersedia untuk Pulau Sumatera.</p></div></div>
          <div class="mt-5 grid gap-4">
            <label class="field">Provinsi<select v-model="form.province_id" class="input" required @change="chooseProvince"><option value="">Pilih provinsi</option><option v-for="province in provinces" :key="province.id" :value="province.id">{{ province.name }}</option></select></label>
            <label class="field">Kota / kabupaten<select v-model="form.city_id" class="input" :disabled="!cities.length || loadingCities" required @change="chooseCity"><option value="">{{ loadingCities ? 'Memuat kota…' : 'Pilih kota atau kabupaten' }}</option><option v-for="city in cities" :key="city.id" :value="city.id">{{ city.name }}</option></select></label>
            <label class="field">Kecamatan<select v-model="form.district_id" class="input" :disabled="!districts.length || loadingDistricts" required @change="chooseDistrict"><option value="">{{ loadingDistricts ? 'Memuat kecamatan…' : 'Pilih kecamatan' }}</option><option v-for="district in districts" :key="district.id" :value="district.id">{{ district.name }}{{ district.zip_code && district.zip_code !== '0' ? ' · ' + district.zip_code : '' }}</option></select></label>
            <div class="grid gap-4 sm:grid-cols-2"><label class="field">Nama penerima<input v-model="form.recipient_name" class="input" required /></label><label class="field">Nomor telepon<input v-model="form.recipient_phone" class="input" required /></label></div>
            <div v-if="config" class="order-first"><p class="mb-2 text-xs font-bold text-slate-600">Cari atau tentukan titik lokasi penerima</p><MapPicker v-model="form.delivery" v-model:address="form.delivery_address" :center="{ latitude: Number(config.distribution_center.latitude), longitude: Number(config.distribution_center.longitude) }" placeholder="Cari alamat penerima di peta" @select="selectDeliveryLocation" /></div>
            <label class="field">Alamat lengkap penerima<textarea v-model="form.delivery_address" class="input min-h-22 py-3" required placeholder="Alamat akan terisi otomatis setelah memilih titik peta" /></label>
          </div>
        </section>
        <section v-if="step === 3" class="form-card">
          <div class="flex items-center gap-3"><span class="section-icon"><MapPin :size="19" /></span><div><h2>Lokasi pickup</h2><p class="mt-1 text-xs text-slate-500">Pin pickup wajib berada maksimal 30 km dari DC MMTC.</p></div></div>
          <div class="mt-5 grid gap-4 sm:grid-cols-2"><label class="field">Nama pengirim<input v-model="form.sender_name" class="input" required placeholder="Nama orang yang menyerahkan paket" /></label><label class="field">Nomor telepon pengirim<input v-model="form.sender_phone" class="input" type="tel" required placeholder="08xxxxxxxxxx" /></label></div>
          <div v-if="config" class="mt-4"><MapPicker v-model="form.pickup" v-model:address="form.pickup_address" :center="{ latitude: Number(config.distribution_center.latitude), longitude: Number(config.distribution_center.longitude) }" placeholder="Cari alamat pickup di peta" /></div>
          <label class="field mt-4">Alamat pickup<textarea v-model="form.pickup_address" class="input min-h-20 py-3" required placeholder="Alamat akan terisi otomatis setelah memilih titik peta" /></label>
          <div v-if="pickupDistance !== null" class="mt-3 flex items-center gap-2 rounded-xl p-3 text-xs" :class="validPickup ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800'"><Navigation :size="17" />{{ pickupDistance.toFixed(1) }} km dari DC MMTC · {{ validPickup ? 'Dalam jangkauan pickup' : 'Di luar radius layanan' }}</div>
        </section>
        <section v-if="step === 4" class="form-card">
          <div class="flex items-center justify-between gap-4"><div><h2>Pilih layanan pengiriman</h2><p class="mt-1 text-xs text-slate-500">Bandingkan tarif sebelum mengonfirmasi pickup.</p></div><Truck :size="20" class="text-blue-700" /></div>
          <div v-if="quoteLoading" class="mt-4 grid gap-3"><div v-for="n in 3" :key="n" class="h-20 animate-pulse rounded-xl bg-slate-100" /></div>
          <div v-else-if="quoteOptions.length" class="mt-4 grid gap-3"><button v-for="quote in quoteOptions" :key="quote.service.id" type="button" class="tariff-option" :class="selectedServiceId === Number(quote.service.id) ? 'tariff-selected' : ''" @click="chooseService(quote)"><span class="grid size-9 place-items-center rounded-lg" :class="selectedServiceId === Number(quote.service.id) ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700'"><Check v-if="selectedServiceId === Number(quote.service.id)" :size="18" /><Truck v-else :size="18" /></span><span class="min-w-0 flex-1 text-left"><b class="block text-sm">{{ quote.service.name }}</b><small class="mt-1 block text-xs text-slate-500">{{ quote.service.estimated_days || 'Estimasi waktu mengikuti rute' }}</small></span><b class="text-sm text-slate-900">Rp{{ Number(quote.shipping_cost).toLocaleString('id-ID') }}</b></button></div>
          <p v-else-if="quoteError" class="alert-error mt-4">{{ quoteError }}</p><p v-else class="mt-4 rounded-xl bg-slate-50 p-4 text-sm leading-6 text-slate-500">Pilih kecamatan dan isi berat paket untuk melihat daftar tarif.</p>
        </section>
        <div class="mt-5 flex items-center justify-between gap-3"><button v-if="step > 1" type="button" class="secondary-btn" @click="previousStep">Kembali</button><span v-else></span><button class="primary-btn" :disabled="sending || (step === 4 && !selectedQuote)">{{ step === 4 ? (sending ? 'Mengonfirmasi pickup…' : 'Konfirmasi & minta pickup') : 'Lanjutkan' }}<Send v-if="step === 4" :size="18" /></button></div>
      </form>
    </template>
  </AppShell>
</template>

