<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { LoaderCircle, MapPin, Search, X } from '@lucide/vue'
import { publicApi } from '../api/client'

const props = defineProps({
  center: { type: Object, required: true },
  modelValue: { type: Object, default: null },
  address: { type: String, default: '' },
  placeholder: { type: String, default: 'Cari nama jalan, kelurahan, kecamatan, atau kota' },
})
const emit = defineEmits(['update:modelValue', 'update:address', 'select'])
const element = ref(null)
const query = ref('')
const results = ref([])
const searching = ref(false)
const searchError = ref('')
let map
let marker
let searchTimer
let searchRequest = 0

async function reverseLookup(value) {
  try {
    const result = await publicApi.geocodeReverse(value.latitude, value.longitude)
    if (result?.display_name) emit('update:address', result.display_name)
  } catch {
    // Koordinat tetap disimpan walaupun layanan alamat sedang tidak tersedia.
  }
}

function setPoint(latlng, move = true, emitModel = true, address = null) {
  const value = { latitude: Number(Number(latlng.lat).toFixed(7)), longitude: Number(Number(latlng.lng).toFixed(7)) }
  if (!marker) marker = L.marker([value.latitude, value.longitude], { draggable: true }).addTo(map)
  else marker.setLatLng([value.latitude, value.longitude])
  if (move) map.panTo([value.latitude, value.longitude])
  marker.off('dragend').on('dragend', (event) => setPoint(event.target.getLatLng(), false, true))
  if (emitModel) {
    emit('update:modelValue', value)
    if (address) emit('update:address', address)
    else reverseLookup(value)
  }
}

function handleInput() {
  results.value = []
  searchError.value = ''
  clearTimeout(searchTimer)
  const value = query.value.trim()
  if (value.length < 3) return
  searchTimer = window.setTimeout(() => searchLocations(value), 350)
}

async function searchLocations(value) {
  const requestId = ++searchRequest
  searching.value = true
  try {
    const locations = await publicApi.geocodeSearch(value)
    if (requestId !== searchRequest) return
    results.value = locations
    if (!locations.length) searchError.value = 'Lokasi tidak ditemukan.'
  } catch (exception) {
    if (requestId !== searchRequest) return
    searchError.value = exception.message
    results.value = []
  } finally {
    if (requestId === searchRequest) searching.value = false
  }
}

function chooseResult(result) {
  query.value = result.display_name
  results.value = []
  searchRequest += 1
  emit('select', result)
  setPoint({ lat: result.latitude, lng: result.longitude }, true, true, result.display_name)
}

onMounted(() => {
  const start = props.modelValue || props.center
  map = L.map(element.value, { zoomControl: true }).setView([start.latitude, start.longitude], 12)
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map)
  map.on('click', (event) => setPoint(event.latlng))
  if (props.modelValue) setPoint({ lat: props.modelValue.latitude, lng: props.modelValue.longitude }, false, false)
})

watch(() => props.modelValue, (point) => {
  if (map && point) setPoint({ lat: point.latitude, lng: point.longitude }, false, false)
})
onBeforeUnmount(() => {
  clearTimeout(searchTimer)
  map?.remove()
})
</script>

<template>
  <div class="relative">
    <div class="relative mb-3">
      <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
      <input v-model="query" class="input pl-9 pr-10" :placeholder="placeholder" aria-label="Cari lokasi di peta" @input="handleInput" />
      <LoaderCircle v-if="searching" :size="16" class="absolute right-3 top-1/2 -translate-y-1/2 animate-spin text-blue-600" />
    </div>
    <div v-if="results.length" class="absolute inset-x-0 top-12 z-[1000] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
      <button v-for="result in results" :key="result.latitude + '-' + result.longitude + result.display_name" type="button" class="flex w-full items-start gap-3 border-b border-slate-100 px-3 py-3 text-left last:border-0 hover:bg-blue-50" @click="chooseResult(result)">
        <MapPin :size="17" class="mt-0.5 shrink-0 text-blue-600" />
        <span class="min-w-0 text-xs leading-5 text-slate-700">{{ result.display_name }}</span>
      </button>
    </div>
    <p v-if="searchError" class="mb-2 flex items-center justify-between rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ searchError }}<button type="button" aria-label="Tutup pesan" @click="searchError = ''"><X :size="14" /></button></p>
    <div ref="element" class="h-75 w-full overflow-hidden rounded-xl border border-slate-200" />
    <p v-if="address" class="mt-2 text-xs text-slate-500"><span class="font-semibold text-slate-700">Alamat terpilih:</span> {{ address }}</p>
  </div>
</template>

