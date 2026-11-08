<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Bell, Boxes, ChartNoAxesCombined, ChevronRight, ClipboardCheck, LayoutDashboard, LogOut, MapPin, PackagePlus, ScanLine, Truck, Users } from '@lucide/vue'
import { useAuth } from '../stores/auth'

defineProps({ minimal: { type: Boolean, default: false } })
const route = useRoute(); const router = useRouter(); const { state, logout } = useAuth()
const roleName = { kepala_gudang: 'Kepala Gudang', warehouse_staff: 'Warehouse Staff', supplier: 'Pengirim', driver: 'Kurir', customer: 'Penerima' }
const roleMenus = {
  kepala_gudang: [
    { label: 'Dashboard', to: '/', icon: LayoutDashboard }, { label: 'Operasional gudang', to: '/operations/queue', icon: ClipboardCheck },
    { label: 'Distribusi kendaraan', to: '/distribution', icon: Truck }, { label: 'Monitoring algoritma', to: '/operations/algorithm', icon: ChartNoAxesCombined }, { label: 'Pengguna & armada', to: '/operations/admin', icon: Users },
  ],
  warehouse_staff: [
    { label: 'Dashboard', to: '/', icon: LayoutDashboard }, { label: 'Scan & antrean', to: '/operations/queue', icon: ScanLine },
    { label: 'Distribusi kendaraan', to: '/distribution', icon: Truck }, { label: 'Hasil algoritma', to: '/operations/algorithm', icon: ChartNoAxesCombined },
  ],
  supplier: [
    { label: 'Dashboard', to: '/', icon: LayoutDashboard }, { label: 'Buat pengiriman', to: '/shipments/new', icon: PackagePlus }, { label: 'Lacak resi', to: '/track', icon: MapPin },
  ],
  driver: [{ label: 'Dashboard tugas', to: '/', icon: LayoutDashboard }, { label: 'Scan paket', to: '/driver/scan', icon: ScanLine }],
  customer: [{ label: 'Lacak kiriman', to: '/track', icon: MapPin }],
}
const menus = computed(() => roleMenus[state.user?.role] || [])
const portalName = computed(() => ({ kepala_gudang: 'Pusat kendali', warehouse_staff: 'Operasional gudang', supplier: 'Portal pengirim', driver: 'Operasional kurir', customer: 'Pelacakan kiriman' }[state.user?.role] || 'Portal operasional'))
const roleContext = computed(() => ({
  kepala_gudang: { title: 'Pusat kendali gudang', description: 'Operasional Sumatera Utara', icon: ChartNoAxesCombined, tone: 'text-violet-600', background: 'bg-violet-50' },
  warehouse_staff: { title: 'DC Utama MMTC', description: 'Medan Estate, Deli Serdang', icon: MapPin, tone: 'text-emerald-600', background: 'bg-emerald-50' },
  supplier: { title: 'Akun pengirim', description: 'Kelola dan lacak pengiriman', icon: PackagePlus, tone: 'text-blue-600', background: 'bg-blue-50' },
  driver: { title: 'Panel kurir', description: 'Tugas pickup dan pengantaran', icon: Truck, tone: 'text-amber-600', background: 'bg-amber-50' },
  customer: { title: 'Pelacakan paket', description: 'Pantau status kiriman Anda', icon: MapPin, tone: 'text-blue-600', background: 'bg-blue-50' },
}[state.user?.role] || null))
const initials = computed(() => state.user?.name?.split(' ').map((word) => word[0]).slice(0, 2).join('') || 'AB')
async function signOut() { await logout(); router.push('/login') }
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-800">
    <aside v-if="!minimal" class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200 bg-white px-4 py-6 lg:flex">
      <RouterLink to="/" class="flex items-center gap-3 px-2"><span class="grid size-10 place-items-center rounded-xl bg-blue-700 text-white shadow-lg shadow-blue-200"><Boxes :size="21" /></span><span><b class="block text-sm">PT. Antar Barang</b><small class="block text-[11px] text-slate-500">Sistem Operasional</small></span></RouterLink>
      <nav class="mt-10 space-y-1"><RouterLink v-for="item in menus" :key="item.label" :to="item.to" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-blue-700" :class="route.path === item.to || (item.to !== '/' && route.path.startsWith(item.to)) ? 'bg-blue-50 text-blue-700' : ''"><component :is="item.icon" :size="18" />{{ item.label }}</RouterLink></nav>
      <div v-if="roleContext" class="mt-auto flex items-start gap-3 rounded-xl p-3" :class="roleContext.background"><component :is="roleContext.icon" :size="18" class="mt-0.5 shrink-0" :class="roleContext.tone" /><span><b class="block text-xs">{{ roleContext.title }}</b><small class="mt-0.5 block text-[10px] leading-relaxed text-slate-500">{{ roleContext.description }}</small></span></div>
    </aside>
    <main class="min-h-screen" :class="{ 'lg:ml-64': !minimal }">
      <header v-if="!minimal" class="sticky top-0 z-20 flex h-18 items-center justify-between border-b border-slate-200 bg-white/95 px-5 backdrop-blur lg:px-9"><div class="flex items-center gap-2 text-sm text-slate-500"><span class="font-medium text-slate-700">{{ portalName }}</span><ChevronRight :size="16" /><span>{{ roleName[state.user?.role] }}</span></div><div class="flex items-center gap-4"><button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Notifikasi"><Bell :size="19" /></button><div class="hidden text-right sm:block"><b class="block max-w-40 truncate text-xs">{{ state.user?.name }}</b><small class="text-[10px] text-slate-500">{{ roleName[state.user?.role] }}</small></div><span class="grid size-9 place-items-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ initials }}</span><button @click="signOut" class="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600" title="Keluar"><LogOut :size="18" /></button></div></header>
      <div class="mx-auto max-w-[1540px]" :class="{ 'p-5 lg:p-9': !minimal }"><slot /></div>
    </main>
  </div>
</template>
