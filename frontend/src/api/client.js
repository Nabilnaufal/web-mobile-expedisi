import axios from 'axios'

const api = axios.create({
  baseURL: (import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1').replace(/\/$/, ''),
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('antar-barang-token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (response) => response.data?.data ?? response.data,
  (error) => Promise.reject(new Error(error.response?.data?.message || error.response?.data?.errors?.[Object.keys(error.response?.data?.errors || {})[0]]?.[0] || 'Terjadi kesalahan saat menghubungi server.')),
)

export const authApi = {
  login: (payload) => api.post('/auth/login', payload),
  register: (payload) => api.post('/auth/register', payload),
  me: () => api.get('/auth/me'),
  logout: () => api.post('/auth/logout'),
}
export const publicApi = {
  config: () => api.get('/public/operational-config'),
  services: () => api.get('/public/services'),
  regions: (q = '') => api.get('/public/regions/search', { params: { q } }),
  quote: (payload) => api.post('/public/tariffs/quote', payload),
  track: (trackingNumber) => api.get(`/public/tracking/${encodeURIComponent(trackingNumber)}`),
  rajaProvinces: () => api.get('/public/raja/provinces'),
  rajaCities: (provinceId, provinceName) => api.get(`/public/raja/provinces/${provinceId}/cities`, { params: { province_name: provinceName } }),
  rajaDistricts: (cityId) => api.get(`/public/raja/cities/${cityId}/districts`),
  geocodeSearch: (query) => api.get('/public/geocode/search', { params: { q: query } }),
  geocodeReverse: (latitude, longitude) => api.get('/public/geocode/reverse', { params: { lat: latitude, lon: longitude } }),
}
export const warehouseApi = {
  incoming: () => api.get('/warehouse/incoming-shipments', { params: { per_page: 100 } }),
  sorting: () => api.get('/warehouse/sorting-queue'),
  preparation: () => api.get('/warehouse/preparation-queue'),
  resources: () => api.get('/warehouse/resources'),
  createVehicle: (payload) => api.post('/warehouse/vehicles', payload),
  manifests: () => api.get('/warehouse/manifests', { params: { per_page: 100 } }),
  manifest: (id) => api.get(`/warehouse/manifests/${id}`),
  history: () => api.get('/warehouse/scan-history', { params: { per_page: 100 } }),
  lookup: (resi) => api.get(`/warehouse/shipments/lookup/${encodeURIComponent(resi)}`),
  scanAction: (payload) => api.post('/warehouse/shipments/scan-action', payload),
  receive: (id) => api.post(`/warehouse/shipments/${id}/receive`, { note: 'Scan penerimaan melalui web' }),
  sort: (id) => api.post(`/warehouse/shipments/${id}/sort`, { note: 'Paket masuk proses sortir' }),
  prepare: (id) => api.post(`/warehouse/shipments/${id}/prepare`, { note: 'Siap dialokasikan sistem' }),
  ready: (id) => api.post(`/warehouse/manifests/${id}/ready`),
  dispatch: (id, payload = {}) => api.post(`/warehouse/manifests/${id}/dispatch`, payload),
}
export const supplierApi = {
  profile: () => api.get('/supplier/profile'),
  updateProfile: (payload) => api.put('/supplier/profile', payload),
  notifications: () => api.get('/supplier/notifications', { params: { limit: 20 } }),
  markNotificationRead: (historyId) => api.post(`/supplier/notifications/${historyId}/read`),
  shipments: () => api.get('/supplier/shipments', { params: { per_page: 100 } }),
  show: (id) => api.get(`/supplier/shipments/${id}`),
  resolveRegion: (payload) => api.post('/supplier/regions/resolve', payload),
  create: (payload) => api.post('/supplier/shipments', payload),
}
export const customerApi = {
  profile: () => api.get('/customer/profile'),
  updateProfile: (payload) => api.put('/customer/profile', payload),
  track: (resi) => api.get(`/customer/tracking/${resi}`),
  confirmReceipt: (resi, payload = {}) => api.post(`/customer/tracking/${resi}/confirm-receipt`, payload),
}
export const adminApi = {
  users: (params = { per_page: 100 }) => api.get('/admin/users', { params }),
  createUser: (payload) => api.post('/admin/users', payload),
  updateUser: (id, payload) => api.put(`/admin/users/${id}`, payload),
  activateUser: (id) => api.patch(`/admin/users/${id}/activate`),
  deactivateUser: (id) => api.patch(`/admin/users/${id}/deactivate`),
  vehicles: () => api.get('/admin/vehicles', { params: { per_page: 100 } }),
  drivers: () => api.get('/admin/drivers'),
  billings: (params = { per_page: 50 }) => api.get('/admin/billings', { params }),
  confirmPayment: (id, payload = {}) => api.patch(`/admin/billings/${id}/confirm-payment`, payload),
  shipmentReport: (params) => api.get('/admin/reports/shipments', { params }),
  billingReport: (params) => api.get('/admin/reports/billings', { params }),
  deliveryPerformanceReport: (params) => api.get('/admin/reports/delivery-performance', { params }),
  exportShipmentsCsv: (params) => api.get('/admin/reports/shipments/export-csv', { params, responseType: 'blob' }),
  exportBillingsCsv: (params) => api.get('/admin/reports/billings/export-csv', { params, responseType: 'blob' }),
}
export const driverApi = {
  assignments: () => api.get('/driver/assignments'),
  scanShipment: (trackingNumber) => api.get(`/driver/shipments/scan/${encodeURIComponent(trackingNumber)}`),
  updateShipmentStatus: (id, payload) => api.post(`/driver/shipments/${id}/status`, payload),
}
export default api
