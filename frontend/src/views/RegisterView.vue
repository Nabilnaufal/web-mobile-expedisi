<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRight, ArrowLeft, Eye, EyeOff, LockKeyhole, Mail, Phone, User, Building2, MapPin, Package, Truck } from '@lucide/vue'
import { useAuth } from '../stores/auth'
import logoUrl from '../../../assets/PT. Antar Barang Speed Logo.png'

const router = useRouter()
const { register } = useAuth()

const step = ref(1)
const loading = ref(false)
const error = ref('')

const form = ref({
  role: '',
  name: '',
  email: '',
  password: '',
  phone: '',
  address: '',
  company_name: '',
})
const showPassword = ref(false)

const roleLabel = computed(() => form.value.role === 'supplier' ? 'Pengirim' : form.value.role === 'customer' ? 'Penerima' : '')

function selectRole(role) {
  form.value.role = role
  step.value = 2
  error.value = ''
}

function goBack() {
  if (step.value === 2) {
    step.value = 1
    error.value = ''
  }
}

async function submit() {
  loading.value = true
  error.value = ''
  try {
    const user = await register(form.value)
    if (user.role === 'supplier') {
      router.push('/')
    } else if (user.role === 'customer') {
      router.push('/track')
    } else {
      router.push('/')
    }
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
        <span class="eyebrow text-teal-400">DAFTAR AKUN BARU</span>
        <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-[2.6rem] lg:leading-tight">
          Bergabung dan kirim atau terima paket dengan mudah.
        </h1>
        <p class="mt-4 text-sm leading-relaxed text-slate-400 sm:text-base">
          Daftarkan akun sebagai Pengirim untuk mengirim barang, atau sebagai Penerima untuk melacak dan mengonfirmasi paket Anda.
        </p>
      </div>

      <div class="flex items-center justify-between border-t border-slate-800 pt-6 text-xs text-slate-400">
        <span>DC Utama MMTC Medan Estate</span>
        <span>Sumatera Utara</span>
      </div>
    </section>

    <!-- Right Panel: Register Form -->
    <section class="flex items-center justify-center bg-white px-6 py-12 sm:px-12 lg:px-16">
      <div class="w-full max-w-sm">
        <!-- STEP 1: Pilih Role -->
        <template v-if="step === 1">
          <header>
            <span class="eyebrow">LANGKAH 1 DARI 2</span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
              Pilih jenis akun
            </h2>
            <p class="mt-2 text-sm text-slate-500">
              Tentukan peran Anda dalam sistem PT. Antar Barang.
            </p>
          </header>

          <div class="mt-8 grid gap-3">
            <button
              type="button"
              class="flex items-center gap-4 rounded-2xl border-2 border-slate-200 p-5 text-left transition hover:border-blue-500 hover:bg-blue-50/40 focus:outline-none focus:ring-2 focus:ring-blue-500"
              @click="selectRole('supplier')"
            >
              <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-700">
                <Package :size="22" />
              </span>
              <div class="min-w-0 flex-1">
                <b class="block text-sm text-slate-900">Pengirim (Supplier)</b>
                <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Buat pengiriman, pantau resi, dan kelola tagihan paket Anda.</p>
              </div>
              <ArrowRight :size="18" class="shrink-0 text-slate-300" />
            </button>

            <button
              type="button"
              class="flex items-center gap-4 rounded-2xl border-2 border-slate-200 p-5 text-left transition hover:border-emerald-500 hover:bg-emerald-50/40 focus:outline-none focus:ring-2 focus:ring-emerald-500"
              @click="selectRole('customer')"
            >
              <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700">
                <Truck :size="22" />
              </span>
              <div class="min-w-0 flex-1">
                <b class="block text-sm text-slate-900">Penerima (Customer)</b>
                <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Lacak status paket dan konfirmasi penerimaan barang Anda.</p>
              </div>
              <ArrowRight :size="18" class="shrink-0 text-slate-300" />
            </button>
          </div>

        </template>

        <!-- STEP 2: Isi Data -->
        <template v-if="step === 2">
          <header>
            <span class="eyebrow">LANGKAH 2 DARI 2</span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
              Data akun {{ roleLabel }}
            </h2>
            <p class="mt-2 text-sm text-slate-500">
              Lengkapi identitas Anda untuk membuat akun.
            </p>
          </header>

          <form class="mt-6 space-y-3.5" @submit.prevent="submit">
            <!-- Nama -->
            <div>
              <label class="block text-xs font-semibold text-slate-700" for="reg-name">Nama lengkap</label>
              <div class="relative mt-1.5">
                <User :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  id="reg-name"
                  v-model="form.name"
                  type="text"
                  class="input pl-9 text-sm"
                  :placeholder="form.role === 'supplier' ? 'Nama penanggung jawab' : 'Nama lengkap penerima'"
                  required
                  autocomplete="name"
                />
              </div>
            </div>

            <!-- Nama Perusahaan (Supplier only) -->
            <div v-if="form.role === 'supplier'">
              <label class="block text-xs font-semibold text-slate-700" for="reg-company">Nama perusahaan / usaha</label>
              <div class="relative mt-1.5">
                <Building2 :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  id="reg-company"
                  v-model="form.company_name"
                  type="text"
                  class="input pl-9 text-sm"
                  placeholder="PT. / CV. / UD. / Toko ..."
                  autocomplete="organization"
                />
              </div>
            </div>

            <!-- Email -->
            <div>
              <label class="block text-xs font-semibold text-slate-700" for="reg-email">Email</label>
              <div class="relative mt-1.5">
                <Mail :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  id="reg-email"
                  v-model="form.email"
                  type="email"
                  class="input pl-9 text-sm"
                  placeholder="nama@email.com"
                  required
                  autocomplete="email"
                />
              </div>
            </div>

            <!-- Phone -->
            <div>
              <label class="block text-xs font-semibold text-slate-700" for="reg-phone">Nomor telepon</label>
              <div class="relative mt-1.5">
                <Phone :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  id="reg-phone"
                  v-model="form.phone"
                  type="tel"
                  class="input pl-9 text-sm"
                  placeholder="08xxxxxxxxxx"
                  required
                  autocomplete="tel"
                />
              </div>
            </div>

            <!-- Alamat -->
            <div>
              <label class="block text-xs font-semibold text-slate-700" for="reg-address">Alamat</label>
              <div class="relative mt-1.5">
                <MapPin :size="16" class="pointer-events-none absolute left-3 top-3 text-slate-400" />
                <textarea
                  id="reg-address"
                  v-model="form.address"
                  class="input min-h-18 pl-9 pt-2.5 text-sm"
                  :placeholder="form.role === 'supplier' ? 'Alamat kantor / gudang pengirim' : 'Alamat rumah / kantor penerima'"
                  autocomplete="street-address"
                />
              </div>
            </div>

            <!-- Password -->
            <div>
              <label class="block text-xs font-semibold text-slate-700" for="reg-password">Password</label>
              <div class="relative mt-1.5">
                <LockKeyhole :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  id="reg-password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  class="input pl-9 pr-9 text-sm"
                  placeholder="Minimal 6 karakter"
                  required
                  minlength="6"
                  autocomplete="new-password"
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

            <div class="flex items-center gap-3 pt-1">
              <button
                type="button"
                class="secondary-btn h-11 text-sm"
                @click="goBack"
              >
                <ArrowLeft :size="16" />
                Kembali
              </button>
              <button
                type="submit"
                class="primary-btn h-11 flex-1 text-sm font-semibold shadow-sm"
                :disabled="loading"
              >
                <span>{{ loading ? 'Mendaftarkan…' : 'Daftar akun' }}</span>
                <ArrowRight v-if="!loading" :size="16" />
              </button>
            </div>
          </form>
        </template>

        <!-- Footer links -->
        <div class="mt-8 border-t border-slate-100 pt-6 text-center">
          <RouterLink
            to="/login"
            class="text-xs font-semibold text-slate-500 transition hover:text-blue-700"
          >
            Sudah punya akun? Masuk di sini →
          </RouterLink>
        </div>
      </div>
    </section>
  </main>
</template>
