<script setup>
import { nextTick, onMounted, ref } from 'vue'
import { ArrowLeft, CheckCircle2, Printer, QrCode } from '@lucide/vue'
import JsBarcode from 'jsbarcode'
import * as ZXing from 'html5-qrcode/third_party/zxing-js.umd.js'
import { useRoute, useRouter } from 'vue-router'
import AppShell from '../components/AppShell.vue'
import { supplierApi } from '../api/client'
import logoUrl from '../../../assets/PT. Antar Barang Speed Logo.png'

const route = useRoute()
const router = useRouter()
const shipment = ref(null)
const loading = ref(true)
const error = ref('')
const barcodeElement = ref(null)
const qrElement = ref(null)

function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(value))
}

function formatCurrency(value) {
  return value ? 'Rp' + Number(value).toLocaleString('id-ID') : '—'
}

function printLabel() {
  window.print()
}

function renderBarcodeAndQr() {
  if (!shipment.value?.tracking_number) return

  // Render 1D Code 128 Barcode
  if (barcodeElement.value) {
    JsBarcode(barcodeElement.value, shipment.value.tracking_number, {
      format: 'CODE128',
      displayValue: false,
      height: 56,
      width: 1.8,
      margin: 4,
    })
  }

  // Render 2D QR Code
  if (qrElement.value) {
    try {
      const WriterClass = ZXing.BrowserQRCodeSvgWriter || ZXing.default?.BrowserQRCodeSvgWriter
      if (WriterClass) {
        const qrWriter = new WriterClass()
        const svg = qrWriter.write(shipment.value.tracking_number, 84, 84)
        svg.setAttribute('style', 'width: 100%; height: 100%; display: block;')
        qrElement.value.innerHTML = ''
        qrElement.value.appendChild(svg)
      }
    } catch (e) {
      console.warn('QR code render error:', e)
    }
  }
}

async function load() {
  try {
    shipment.value = await supplierApi.show(route.params.id)
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
    await nextTick()
    renderBarcodeAndQr()
  }
}

onMounted(load)
</script>

<template>
  <AppShell>
    <div class="print-toolbar mb-6 flex flex-wrap items-center justify-between gap-3">
      <button class="secondary-btn" @click="router.back"><ArrowLeft :size="17" /> Kembali</button>
      <button v-if="shipment" class="primary-btn" @click="printLabel"><Printer :size="17" /> Cetak resi</button>
    </div>

    <div v-if="loading" class="mx-auto h-160 max-w-[440px] animate-pulse rounded-2xl bg-slate-200" />
    <p v-else-if="error" class="alert-error">{{ error }}</p>

    <article v-else-if="shipment" class="printable-label mx-auto max-w-[440px] overflow-hidden rounded-2xl border border-slate-300 bg-white text-slate-900 shadow-sm">
      <header class="flex items-start justify-between border-b-2 border-slate-900 p-5">
        <div class="flex items-center gap-2.5"><span class="print-brand-mark flex size-10 shrink-0 items-center justify-center rounded-lg p-1"><img :src="logoUrl" alt="PT. Antar Barang" class="h-full w-full object-contain" /></span><div><b class="block text-sm font-bold leading-tight">PT. Antar Barang</b><small class="block text-[10px] text-slate-500">LABEL PENGIRIMAN</small></div></div>
        <div class="text-right"><small class="block text-[10px] font-bold uppercase text-slate-500">Layanan</small><b class="text-xs">{{ shipment.service?.name || 'Pengiriman' }}</b></div>
      </header>

      <section class="border-b border-slate-300 p-5">
        <div class="flex items-center justify-between gap-3">
          <div>
            <small class="block text-[10px] font-bold uppercase text-slate-500">Nomor resi</small>
            <h1 class="mt-1 text-xl font-extrabold tracking-wide font-mono">{{ shipment.tracking_number }}</h1>
          </div>
          <!-- QR Code Container for fast multi-angle webcam & mobile scan -->
          <div
            ref="qrElement"
            class="size-20 shrink-0 overflow-hidden rounded-lg border border-slate-300 bg-white p-1 shadow-xs"
            title="Scan QR Code / Barcode Resi"
          />
        </div>
        <svg ref="barcodeElement" class="mt-4 h-14 w-full" aria-label="Barcode resi" />
        <p class="mt-2 text-center font-mono text-[11px] font-semibold tracking-[.22em] text-slate-700">{{ shipment.tracking_number }}</p>
      </section>

      <section class="grid grid-cols-2 border-b border-slate-300 text-xs">
        <div class="border-r border-slate-300 p-5"><small class="block font-bold uppercase text-slate-500">Pengirim</small><b class="mt-2 block">{{ shipment.sender_name || 'Pengirim paket' }}</b><p v-if="shipment.sender_phone" class="mt-1 text-slate-600">{{ shipment.sender_phone }}</p><p class="mt-1 leading-5 text-slate-600">{{ shipment.pickup_address || 'Alamat pickup sesuai permintaan pengiriman' }}</p></div>
        <div class="p-5"><small class="block font-bold uppercase text-slate-500">Penerima</small><b class="mt-2 block">{{ shipment.recipient_name || 'Penerima paket' }}</b><p class="mt-1 leading-5 text-slate-600">{{ shipment.delivery_address || shipment.destination_region?.full_name || 'Alamat tujuan' }}</p><p v-if="shipment.recipient_phone" class="mt-2 text-slate-600">{{ shipment.recipient_phone }}</p></div>
      </section>

      <section class="grid grid-cols-3 border-b border-slate-300 text-center text-xs">
        <div class="border-r border-slate-300 p-4"><small class="block text-slate-500">Tujuan</small><b class="mt-1 block">{{ shipment.destination_region?.city_name || shipment.destination_region?.full_name || '—' }}</b></div>
        <div class="border-r border-slate-300 p-4"><small class="block text-slate-500">Berat</small><b class="mt-1 block">{{ shipment.weight }} kg</b></div>
        <div class="p-4"><small class="block text-slate-500">Jumlah</small><b class="mt-1 block">{{ shipment.quantity || 1 }} paket</b></div>
      </section>

      <section class="p-5">
        <div class="flex items-center justify-between text-xs"><span class="text-slate-500">Nama barang</span><b>{{ shipment.item_name || 'Paket' }}</b></div>
        <div class="mt-2 flex items-center justify-between text-xs"><span class="text-slate-500">Tarif pengiriman</span><b>{{ formatCurrency(shipment.shipping_cost) }}</b></div>
        <div class="mt-2 flex items-center justify-between text-xs"><span class="text-slate-500">Dibuat</span><b>{{ formatDate(shipment.requested_at) }}</b></div>
        <div class="mt-5 flex items-center gap-2 rounded-lg bg-teal-50 p-3 text-[10px] leading-4 text-teal-800">
          <CheckCircle2 :size="15" class="shrink-0 text-teal-600" />
          <span>Tempelkan label ini pada paket. Barcode & QR Code dapat dipindai langsung dengan kamera scanner gudang atau kurir.</span>
        </div>
      </section>
    </article>
  </AppShell>
</template>

