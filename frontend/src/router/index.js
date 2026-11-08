import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../stores/auth'
import LoginView from '../views/LoginView.vue'
import DashboardView from '../views/DashboardView.vue'
import OperationsView from '../views/OperationsView.vue'
import DistributionView from '../views/DistributionView.vue'
import ShipmentFormView from '../views/ShipmentFormView.vue'
import ShipmentLabelView from '../views/ShipmentLabelView.vue'
import TrackingView from '../views/TrackingView.vue'
import DriverScanView from '../views/DriverScanView.vue'

const routes = [
  { path: '/login', component: LoginView, meta: { public: true } },
  { path: '/track', component: TrackingView, meta: { public: true } },
  { path: '/', component: DashboardView },
  { path: '/operations/:section', component: OperationsView, meta: { roles: ['warehouse_staff', 'kepala_gudang'] } },
  { path: '/distribution', component: DistributionView, meta: { roles: ['warehouse_staff', 'kepala_gudang'] } },
  { path: '/shipments/new', component: ShipmentFormView, meta: { roles: ['supplier'] } },
  { path: '/shipments/:id/label', component: ShipmentLabelView, meta: { roles: ['supplier'] } },
  { path: '/driver/scan', component: DriverScanView, meta: { roles: ['driver'] } },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]
const router = createRouter({ history: createWebHistory(), routes })
router.beforeEach((to) => {
  const { isLoggedIn, state } = useAuth()
  if (!to.meta.public && !isLoggedIn.value) return '/login'
  if (to.meta.roles && !to.meta.roles.includes(state.user?.role)) return '/'
  if (to.path === '/login' && isLoggedIn.value) return '/'
})
export default router
