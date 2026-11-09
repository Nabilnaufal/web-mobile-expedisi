<script setup>
import { computed } from 'vue'
const props = defineProps({ value: { type: [String, Object], default: '' } })
const status = computed(() => typeof props.value === 'object' ? props.value?.value : props.value)
const labels = { menunggu_pickup: 'Menunggu pickup', berhasil_pickup: 'Berhasil pickup', diterima_di_gudang: 'Tiba di gudang', dalam_sortir: 'Dalam sortir', dalam_persiapan: 'Menunggu alokasi', dijadwalkan: 'Terjadwal', siap_berangkat: 'Siap berangkat', dalam_perjalanan: 'Dalam pengiriman', dalam_pengiriman: 'Dalam pengiriman', diterima: 'Diterima', gagal_antar: 'Gagal antar', tersedia: 'Tersedia' }
const tones = { menunggu_pickup: 'amber', berhasil_pickup: 'sky', diterima_di_gudang: 'sky', dalam_sortir: 'amber', dalam_persiapan: 'violet', dijadwalkan: 'blue', siap_berangkat: 'emerald', dalam_perjalanan: 'blue', dalam_pengiriman: 'blue', diterima: 'emerald', gagal_antar: 'rose', tersedia: 'emerald' }
</script>
<template><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="`pill-${tones[status] || 'slate'}`">{{ labels[status] || String(status || 'Tidak diketahui').replaceAll('_', ' ') }}</span></template>
