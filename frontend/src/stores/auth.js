import { computed, reactive } from 'vue'
import { authApi } from '../api/client'

const state = reactive({ user: JSON.parse(localStorage.getItem('antar-barang-user') || 'null'), ready: false })
export const useAuth = () => {
  const isLoggedIn = computed(() => Boolean(state.user && localStorage.getItem('antar-barang-token')))
  async function login(email, password) {
    const data = await authApi.login({ email, password, device_name: 'PT Antar Barang Web' })
    localStorage.setItem('antar-barang-token', data.token)
    localStorage.setItem('antar-barang-user', JSON.stringify(data.user))
    state.user = data.user
    return data.user
  }
  async function register(payload) {
    const data = await authApi.register({ ...payload, device_name: 'PT Antar Barang Web' })
    localStorage.setItem('antar-barang-token', data.token)
    localStorage.setItem('antar-barang-user', JSON.stringify(data.user))
    state.user = data.user
    return data.user
  }
  async function restore() {
    if (!localStorage.getItem('antar-barang-token')) { state.ready = true; return }
    try {
      state.user = await authApi.me()
      localStorage.setItem('antar-barang-user', JSON.stringify(state.user))
    } catch { await logout() } finally { state.ready = true }
  }
  async function logout() {
    try { if (localStorage.getItem('antar-barang-token')) await authApi.logout() } catch { /* local session still must end */ }
    localStorage.removeItem('antar-barang-token'); localStorage.removeItem('antar-barang-user'); state.user = null
  }
  return { state, isLoggedIn, login, register, restore, logout }
}
