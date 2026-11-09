import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../stores/auth'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import DashboardView from '../views/DashboardView.vue'
import OperationsView from '../views/OperationsView.vue'
import DistributionView from '../views/DistributionView.vue'
import ShipmentFormView from '../views/ShipmentFormView.vue'
import ShipmentLabelView from '../views/ShipmentLabelView.vue'
import TrackingView from '../views/TrackingView.vue'
import DriverScanView from '../views/DriverScanView.vue'
import ProfileView from '../views/ProfileView.vue'
import ReportsView from '../views/ReportsView.vue'
import BillingView from '../views/BillingView.vue'

const routes = [
  { path: '/login', component: LoginView, meta: { public: true } },
  { path: '/register', component: RegisterView, meta: { public: true } },
  { path: '/track', component: TrackingView, meta: { public: true } },
  { path: '/', component: DashboardView, meta: { roles: ['warehouse_staff', 'supplier', 'driver'] } },
  { path: '/operations/:section', component: OperationsView, meta: { roles: ['warehouse_staff', 'kepala_gudang'] } },
  { path: '/distribution', component: DistributionView, meta: { roles: ['warehouse_staff'] } },
  { path: '/admin/billing', component: BillingView, meta: { roles: ['kepala_gudang'] } },
  { path: '/admin/reports', component: ReportsView, meta: { roles: ['kepala_gudang'] } },
  { path: '/shipments/new', component: ShipmentFormView, meta: { roles: ['supplier'] } },
  { path: '/shipments/:id/label', component: ShipmentLabelView, meta: { roles: ['supplier'] } },
  { path: '/profile', component: ProfileView, meta: { roles: ['supplier', 'customer'] } },
  { path: '/driver/scan', component: DriverScanView, meta: { roles: ['driver'] } },
  {
    path: '/:pathMatch(.*)*',
    redirect: () => {
      const { state } = useAuth()
      if (state.user?.role === 'customer') return '/track'
      if (state.user?.role === 'kepala_gudang') return '/operations/admin'
      return '/'
    },
  },
]
const router = createRouter({ history: createWebHistory(), routes })
router.beforeEach((to) => {
  const { isLoggedIn, state } = useAuth()
  if (!to.meta.public && !isLoggedIn.value) return '/login'
  if (state.user?.role === 'customer' && (to.path === '/' || to.path === '/login')) return '/track'
  if (state.user?.role === 'kepala_gudang' && (to.path === '/' || to.path === '/login')) return '/operations/admin'
  if (to.meta.roles && !to.meta.roles.includes(state.user?.role)) {
    if (state.user?.role === 'customer') return '/track'
    if (state.user?.role === 'kepala_gudang') return '/operations/admin'
    return '/'
  }
  if (to.path === '/login' && isLoggedIn.value) {
    if (state.user?.role === 'customer') return '/track'
    if (state.user?.role === 'kepala_gudang') return '/operations/admin'
    return '/'
  }
  if (to.path === '/register' && isLoggedIn.value) {
    if (state.user?.role === 'customer') return '/track'
    if (state.user?.role === 'kepala_gudang') return '/operations/admin'
    return '/'
  }
})
export default router
