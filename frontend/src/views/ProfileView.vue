<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Check, LockKeyhole, Mail, Phone, Save, ShieldCheck, UserRound } from '@lucide/vue'
import AppShell from '../components/AppShell.vue'
import { authApi, customerApi, supplierApi } from '../api/client'
import { useAuth } from '../stores/auth'

const { state } = useAuth()
const isCustomer = computed(() => state.user?.role === 'customer')
const accountApi = computed(() => isCustomer.value ? customerApi : supplierApi)
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const success = ref('')
const showPassword = ref(false)
const form = reactive({
  name: '',
  email: '',
  phone: '',
  current_password: '',
  password: '',
  password_confirmation: '',
})

const initials = computed(() => form.name?.split(' ').map((word) => word[0]).slice(0, 2).join('').toUpperCase() || 'AB')
const passwordChangeRequested = computed(() => Boolean(form.password || form.password_confirmation || form.email !== state.user?.email))

function fill(data) {
  const user = data?.user || data || state.user || {}
  form.name = user.name || ''
  form.email = user.email || ''
  form.phone = user.phone || data?.profile?.phone || ''
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    fill(await accountApi.value.profile())
  } catch (exception) {
    error.value = exception.message
    fill(state.user)
  } finally {
    loading.value = false
  }
}

async function save() {
  error.value = ''
  success.value = ''
  if (passwordChangeRequested.value && !form.current_password) {
    error.value = 'Masukkan password saat ini untuk mengubah email atau password.'
    return
  }
  if (form.password && form.password.length < 8) {
    error.value = 'Password baru minimal 8 karakter.'
    return
  }
  if (form.password !== form.password_confirmation) {
    error.value = 'Konfirmasi password baru belum sama.'
    return
  }

  saving.value = true
  try {
    const data = await accountApi.value.updateProfile({
      name: form.name,
      email: form.email,
      phone: form.phone || null,
      current_password: form.current_password || null,
      password: form.password || null,
      password_confirmation: form.password_confirmation || null,
    })
    const updatedUser = data?.user || await authApi.me()
    state.user = updatedUser
    localStorage.setItem('antar-barang-user', JSON.stringify(updatedUser))
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
    success.value = 'Profil berhasil diperbarui.'
  } catch (exception) {
    error.value = exception.message
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <AppShell>
    <div class="flex flex-wrap items-end justify-between gap-5">
      <div>
        <span class="eyebrow">{{ isCustomer ? 'AKUN PENERIMA' : 'AKUN PENGIRIM' }}</span>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Kelola profil</h1>
        <p class="mt-2 text-sm text-slate-500">Perbarui identitas akun yang digunakan untuk {{ isCustomer ? 'melacak dan menerima pengiriman.' : 'membuat dan melacak pengiriman.' }}</p>
      </div>
      <div class="grid size-14 place-items-center rounded-2xl bg-blue-100 text-lg font-extrabold text-blue-700">{{ initials }}</div>
    </div>

    <p v-if="error" class="alert-error mt-6">{{ error }}</p>
    <p v-if="success" class="alert-success mt-6 flex items-center gap-2"><Check :size="17" /> {{ success }}</p>

    <div v-if="loading" class="mt-8 grid gap-5 lg:grid-cols-[1.1fr_.9fr]">
      <div class="h-88 animate-pulse rounded-2xl bg-slate-200" />
      <div class="h-88 animate-pulse rounded-2xl bg-slate-200" />
    </div>

    <form v-else class="mt-8 grid gap-5 lg:grid-cols-[1.1fr_.9fr]" @submit.prevent="save">
      <section class="form-card">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-5">
          <span class="section-icon"><UserRound :size="20" /></span>
          <div><h2>Informasi akun</h2><p class="mt-1 text-xs text-slate-500">Data ini tampil di header dan digunakan saat {{ isCustomer ? 'menerima pengiriman.' : 'membuat pengiriman.' }}</p></div>
        </div>
        <div class="mt-6 grid gap-5">
          <label class="field">Nama akun<input v-model.trim="form.name" class="input" type="text" autocomplete="name" required /></label>
          <label class="field">Email login<div class="relative"><Mail :size="17" class="pointer-events-none absolute left-3 top-3 text-slate-400" /><input v-model.trim="form.email" class="input pl-10" type="email" autocomplete="email" required /></div></label>
          <label class="field">Nomor telepon<div class="relative"><Phone :size="17" class="pointer-events-none absolute left-3 top-3 text-slate-400" /><input v-model.trim="form.phone" class="input pl-10" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" /></div></label>
        </div>
      </section>

      <section class="form-card">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-5">
          <span class="section-icon"><LockKeyhole :size="20" /></span>
          <div><h2>Keamanan akun</h2><p class="mt-1 text-xs text-slate-500">Kosongkan password baru jika tidak ingin mengubahnya.</p></div>
        </div>
        <div class="mt-6 grid gap-5">
          <label class="field">Password saat ini<input v-model="form.current_password" class="input" type="password" autocomplete="current-password" placeholder="Wajib saat mengubah email/password" /></label>
          <label class="field">Password baru<input v-model="form.password" class="input" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Minimal 8 karakter" /></label>
          <label class="field">Konfirmasi password baru<input v-model="form.password_confirmation" class="input" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Ulangi password baru" /></label>
          <label class="flex items-center gap-2 text-xs font-semibold text-slate-500"><input v-model="showPassword" type="checkbox" class="size-4 accent-blue-700" /> Tampilkan password</label>
        </div>
        <div class="mt-6 flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-500"><ShieldCheck :size="16" class="mt-0.5 shrink-0 text-emerald-600" /> Password saat ini diperlukan untuk perubahan email atau password.</div>
      </section>

      <div class="flex justify-end lg:col-span-2"><button class="primary-btn" type="submit" :disabled="saving"><Save :size="17" /> {{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}</button></div>
    </form>
  </AppShell>
</template>
