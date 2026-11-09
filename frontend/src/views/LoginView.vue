<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRight, Eye, EyeOff, LockKeyhole, Mail } from '@lucide/vue'
import { useAuth } from '../stores/auth'
import logoUrl from '../../../assets/PT. Antar Barang Speed Logo.png'

const router = useRouter()
const { login, state } = useAuth()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const loading = ref(false)
const error = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await login(email.value, password.value)
    const role = state.user?.role
    if (role === 'customer') router.push('/track')
    else if (role === 'kepala_gudang') router.push('/operations/admin')
    else router.push('/')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="grid min-h-screen lg:grid-cols-2">
    <!-- Left Panel: Brand & Context -->
    <section class="flex flex-col justify-between bg-slate-900 px-8 py-10 text-white sm:px-12 lg:px-16 lg:py-14">
      <div class="flex items-center gap-3">
        <span class="brand-surface flex size-10 shrink-0 items-center justify-center rounded-xl p-1 shadow-md shadow-teal-950/40">
          <img :src="logoUrl" alt="PT. Antar Barang" class="h-full w-full object-contain" />
        </span>
        <div>
          <b class="block text-sm font-bold leading-tight">PT. Antar Barang</b>
          <small class="block text-[11px] text-slate-400">Sistem Operasional</small>
        </div>
      </div>

      <div class="my-12 max-w-lg">
        <span class="eyebrow text-teal-400">OPERASIONAL PENGIRIMAN</span>
        <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-[2.6rem] lg:leading-tight">
          Satu pusat kendali untuk setiap perjalanan paket.
        </h1>
        <p class="mt-4 text-sm leading-relaxed text-slate-400 sm:text-base">
          Kelola penerimaan gudang, alokasi armada, manifest distribusi, dan pemantauan pengiriman dari DC Utama MMTC.
        </p>
      </div>

      <div class="flex items-center justify-between border-t border-slate-800 pt-6 text-xs text-slate-400">
        <span>DC Utama MMTC Medan Estate</span>
        <span>Sumatera Utara</span>
      </div>
    </section>

    <!-- Right Panel: Minimalist Login Form -->
    <section class="flex items-center justify-center bg-white px-6 py-12 sm:px-12 lg:px-16">
      <div class="w-full max-w-sm">
        <header>
          <span class="eyebrow">AUTENTIKASI</span>
          <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
            Selamat datang
          </h2>
          <p class="mt-2 text-sm text-slate-500">
            Gunakan akun PT. Antar Barang untuk melanjutkan.
          </p>
        </header>

        <form class="mt-8 space-y-4" @submit.prevent="submit">
          <div>
            <label class="block text-xs font-semibold text-slate-700" for="login-email">
              Email
            </label>
            <div class="relative mt-1.5">
              <Mail :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                id="login-email"
                v-model="email"
                type="email"
                class="input pl-9 text-sm"
                placeholder="nama@antarbarang.com"
                required
                autocomplete="email"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700" for="login-password">
              Password
            </label>
            <div class="relative mt-1.5">
              <LockKeyhole :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                id="login-password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                class="input pl-9 pr-9 text-sm"
                placeholder="Masukkan password"
                required
                autocomplete="current-password"
              />
              <button
                type="button"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 transition hover:text-slate-600"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" :size="15" />
                <Eye v-else :size="15" />
              </button>
            </div>
          </div>

          <p v-if="error" class="rounded-xl bg-rose-50 p-3 text-xs text-rose-700">
            {{ error }}
          </p>

          <button
            type="submit"
            class="primary-btn mt-2 h-11 w-full text-sm font-semibold shadow-sm"
            :disabled="loading"
          >
            <span>{{ loading ? 'Memeriksa akun…' : 'Masuk ke sistem' }}</span>
            <ArrowRight v-if="!loading" :size="16" />
          </button>
        </form>

        <div class="mt-8 border-t border-slate-100 pt-6 text-center space-y-3">
          <RouterLink
            to="/register"
            class="block text-sm font-semibold text-blue-600 transition hover:text-blue-800"
          >
            Belum punya akun? Daftar di sini
          </RouterLink>
          <RouterLink
            to="/track"
            class="block text-xs font-semibold text-slate-500 transition hover:text-blue-700"
          >
            Lacak paket tanpa masuk →
          </RouterLink>
        </div>
      </div>
    </section>
  </main>
</template>
