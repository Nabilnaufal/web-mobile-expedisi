<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Bell, ChartNoAxesCombined, CheckCircle2, ChevronRight, ClipboardCheck, Clock3, FileSpreadsheet, LayoutDashboard, LogOut, MapPin, PackageCheck, PackagePlus, Receipt, RefreshCw, ScanLine, Truck, UserRound, Users } from '@lucide/vue'
import { supplierApi } from '../api/client'
import { useAuth } from '../stores/auth'
import logoUrl from '../../../assets/PT. Antar Barang Speed Logo.png'

defineProps({ minimal: { type: Boolean, default: false } })
const route = useRoute(); const router = useRouter(); const { state, logout } = useAuth()
const notifications = ref([])
const notificationsLoading = ref(false)
const notificationOpen = ref(false)
const notificationReadLoading = ref(null)
const roleName = { kepala_gudang: 'Kepala Gudang', warehouse_staff: 'Warehouse Staff', supplier: 'Pengirim', driver: 'Kurir', customer: 'Penerima' }
const roleMenus = {
  kepala_gudang: [
    { label: 'Dashboard', to: '/', icon: LayoutDashboard },
    { label: 'Kelola Staf & Akun', to: '/operations/admin', icon: Users },
    { label: 'Billing & Invoice', to: '/admin/billing', icon: Receipt },
    { label: 'Laporan & Ekspor', to: '/admin/reports', icon: FileSpreadsheet },
    { label: 'Distribusi kendaraan', to: '/distribution', icon: Truck },
    { label: 'Operasional gudang', to: '/operations/queue', icon: ClipboardCheck },
  ],
  warehouse_staff: [
    { label: 'Dashboard', to: '/', icon: LayoutDashboard }, { label: 'Scan & antrean', to: '/operations/queue', icon: ScanLine },
    { label: 'Distribusi kendaraan', to: '/distribution', icon: Truck },
  ],
  supplier: [
    { label: 'Dashboard', to: '/', icon: LayoutDashboard }, { label: 'Buat pengiriman', to: '/shipments/new', icon: PackagePlus }, { label: 'Lacak resi', to: '/track', icon: MapPin }, { label: 'Profil', to: '/profile', icon: UserRound },
  ],
  driver: [{ label: 'Dashboard tugas', to: '/', icon: LayoutDashboard }, { label: 'Scan paket', to: '/driver/scan', icon: ScanLine }],
  customer: [{ label: 'Lacak kiriman', to: '/track', icon: MapPin }, { label: 'Profil', to: '/profile', icon: UserRound }],
}
const menus = computed(() => roleMenus[state.user?.role] || [])
const homePath = computed(() => state.user?.role === 'customer' ? '/track' : '/')
const portalName = computed(() => ({ kepala_gudang: 'Pusat kendali', warehouse_staff: 'Operasional gudang', supplier: 'Portal pengirim', driver: 'Operasional kurir', customer: 'Pelacakan kiriman' }[state.user?.role] || 'Portal operasional'))
const roleContext = computed(() => ({
  kepala_gudang: { title: 'Pusat kendali gudang', description: 'Operasional Sumatera Utara', icon: ChartNoAxesCombined, tone: 'text-violet-600', background: 'bg-violet-50' },
  warehouse_staff: { title: 'DC Utama MMTC', description: 'Medan Estate, Deli Serdang', icon: MapPin, tone: 'text-emerald-600', background: 'bg-emerald-50' },
  supplier: { title: 'Akun pengirim', description: 'Kelola dan lacak pengiriman', icon: PackagePlus, tone: 'text-blue-600', background: 'bg-blue-50' },
  driver: { title: 'Panel kurir', description: 'Tugas pickup dan pengantaran', icon: Truck, tone: 'text-amber-600', background: 'bg-amber-50' },
  customer: { title: 'Pelacakan paket', description: 'Pantau status kiriman Anda', icon: MapPin, tone: 'text-blue-600', background: 'bg-blue-50' },
}[state.user?.role] || null))
const initials = computed(() => state.user?.name?.split(' ').map((word) => word[0]).slice(0, 2).join('') || 'AB')
const notificationIcon = (status) => ({ menunggu_pickup: Clock3, berhasil_pickup: Truck, dalam_pengiriman: Truck, diterima: CheckCircle2 }[status] || PackageCheck)
const notificationIconClass = (status) => ({
  menunggu_pickup: 'bg-amber-50 text-amber-600',
  berhasil_pickup: 'bg-sky-50 text-sky-600',
  dalam_pengiriman: 'bg-blue-50 text-blue-600',
  diterima: 'bg-emerald-50 text-emerald-600',
}[status] || 'bg-slate-100 text-slate-600')
function formatNotificationTime(value) {
  if (!value) return ''
  return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(value))
}
async function loadNotifications() {
  if (state.user?.role !== 'supplier') return
  notificationsLoading.value = true
  try { notifications.value = await supplierApi.notifications() } catch { notifications.value = [] } finally { notificationsLoading.value = false }
}
async function toggleNotifications() {
  notificationOpen.value = !notificationOpen.value
  if (notificationOpen.value) await loadNotifications()
}
async function markNotificationRead(notification) {
  if (notificationReadLoading.value) return
  notificationReadLoading.value = notification.id
  try {
    await supplierApi.markNotificationRead(notification.id)
    notifications.value = notifications.value.filter((item) => item.id !== notification.id)
  } catch {
    // Keep the notification visible when the server could not record the read state.
  } finally {
    notificationReadLoading.value = null
  }
}
async function signOut() { await logout(); router.push('/login') }
onMounted(loadNotifications)
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-800">
    <aside v-if="!minimal" class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200 bg-white px-4 py-6 lg:flex">
      <RouterLink :to="homePath" class="flex items-center gap-3 px-2"><span class="brand-surface flex size-10 shrink-0 items-center justify-center rounded-xl p-1 shadow-md shadow-teal-900/10"><img :src="logoUrl" alt="PT. Antar Barang" class="h-full w-full object-contain" /></span><div class="min-w-0"><b class="block truncate text-sm font-bold leading-tight text-slate-800">PT. Antar Barang</b><small class="block text-[11px] text-slate-500">Sistem Operasional</small></div></RouterLink>
      <nav class="mt-10 space-y-1"><RouterLink v-for="item in menus" :key="item.label" :to="item.to" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-blue-700" :class="route.path === item.to || (item.to !== '/' && route.path.startsWith(item.to)) ? 'bg-blue-50 text-blue-700' : ''"><component :is="item.icon" :size="18" />{{ item.label }}</RouterLink></nav>
      <div v-if="roleContext" class="mt-auto flex items-start gap-3 rounded-xl p-3" :class="roleContext.background"><component :is="roleContext.icon" :size="18" class="mt-0.5 shrink-0" :class="roleContext.tone" /><span><b class="block text-xs">{{ roleContext.title }}</b><small class="mt-0.5 block text-[10px] leading-relaxed text-slate-500">{{ roleContext.description }}</small></span></div>
    </aside>
    <main class="min-h-screen" :class="{ 'lg:ml-64': !minimal }">
      <header v-if="!minimal" class="sticky top-0 z-20 flex h-18 items-center justify-between border-b border-slate-200 bg-white/95 px-5 backdrop-blur lg:px-9"><div class="flex items-center gap-2 text-sm text-slate-500"><span class="font-medium text-slate-700">{{ portalName }}</span><ChevronRight :size="16" /><span>{{ roleName[state.user?.role] }}</span></div><div class="flex items-center gap-4"><div v-if="state.user?.role === 'supplier'" class="relative"><button class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Notifikasi" @click="toggleNotifications"><Bell :size="19" /><span v-if="notifications.length" class="absolute -right-0.5 -top-0.5 grid min-w-4 place-items-center rounded-full bg-blue-700 px-1 text-[9px] font-bold text-white">{{ notifications.length > 9 ? '9+' : notifications.length }}</span></button><div v-if="notificationOpen" class="absolute right-0 top-12 z-50 w-[min(23rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10"><div class="flex items-center justify-between border-b border-slate-100 px-4 py-3"><div><b class="block text-sm">Notifikasi</b><small class="text-[11px] text-slate-500">3 aktivitas penting pengiriman</small></div><button class="rounded-lg p-1.5 text-blue-700 hover:bg-blue-50" aria-label="Muat ulang notifikasi" title="Muat ulang notifikasi" @click="loadNotifications"><RefreshCw :size="16" /></button></div><div v-if="notificationsLoading" class="p-6 text-center text-xs text-slate-500">Memuat notifikasi…</div><div v-else-if="notifications.length" class="max-h-105 divide-y divide-slate-100 overflow-y-auto"><button v-for="notification in notifications" :key="notification.id" type="button" class="flex w-full gap-3 p-4 text-left transition hover:bg-slate-50" :disabled="notificationReadLoading === notification.id" @click="markNotificationRead(notification)"><span class="grid size-9 shrink-0 place-items-center rounded-xl" :class="notificationIconClass(notification.status)"><component :is="notificationIcon(notification.status)" :size="17" /></span><span class="min-w-0"><b class="block text-xs text-slate-800">{{ notification.title }}</b><span class="mt-1 block text-[11px] leading-5 text-slate-500">{{ notification.message }}</span><small class="mt-1 block truncate text-[10px] font-semibold text-blue-700">{{ notification.tracking_number }} · {{ formatNotificationTime(notification.changed_at) }}</small></span></button></div><p v-else class="p-6 text-center text-xs text-slate-500">Semua notifikasi sudah dibaca.</p></div></div><div class="hidden text-right sm:block"><b class="block max-w-40 truncate text-xs">{{ state.user?.name }}</b><small class="text-[10px] text-slate-500">{{ roleName[state.user?.role] }}</small></div><span class="grid size-9 place-items-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ initials }}</span><button @click="signOut" class="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600" title="Keluar"><LogOut :size="18" /></button></div></header>
      <div class="mx-auto max-w-[1540px]" :class="{ 'p-5 lg:p-9': !minimal }"><slot /></div>
    </main>
  </div>
</template>
