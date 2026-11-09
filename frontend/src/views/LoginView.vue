<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRight, LockKeyhole, Mail } from '@lucide/vue'
import { useAuth } from '../stores/auth'
import logoUrl from '../../../assets/PT. Antar Barang Speed Logo.png'
const router = useRouter(); const { login, state } = useAuth()
const email = ref('staff1@antarbarang.com'); const password = ref('password'); const loading = ref(false); const error = ref('')
async function submit() {
  loading.value = true;
  error.value = '';
  try {
    await login(email.value, password.value);
    router.push(state.user?.role === 'customer' ? '/track' : '/')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>
<template><main class="grid min-h-screen lg:grid-cols-[1.15fr_.85fr]"><section class="flex min-h-105 flex-col justify-between bg-slate-950 px-7 py-9 text-white lg:px-[11%] lg:py-12"><div class="flex items-center gap-3.5"><div class="brand-surface flex size-12 shrink-0 items-center justify-center rounded-2xl p-1.5 shadow-lg shadow-teal-950/30"><img :src="logoUrl" alt="PT. Antar Barang" class="h-full w-full object-contain" /></div><div><b class="block text-base font-bold text-white">PT. Antar Barang</b><small class="block text-xs text-slate-400">Sistem Operasional</small></div></div><div><span class="eyebrow text-blue-300">OPERASIONAL PENGIRIMAN</span><h1 class="mt-4 max-w-xl text-4xl font-bold tracking-tight sm:text-5xl">Satu pusat kendali untuk setiap perjalanan paket.</h1><p class="mt-6 max-w-xl text-sm leading-7 text-slate-300">Kelola pickup, penerimaan gudang, alokasi kendaraan, manifest, dan status pengiriman dari DC Utama MMTC.</p></div><div class="flex flex-wrap gap-5 text-xs text-slate-300"><span>• Satu DC MMTC</span><span>• Alokasi otomatis</span><span>• Data real-time</span></div></section><section class="grid place-items-center bg-slate-50 p-6"><form class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-200/50 sm:p-9" @submit.prevent="submit"><span class="eyebrow">MASUK KE SISTEM</span><h2 class="mt-2 text-2xl font-bold">Selamat datang</h2><p class="mt-2 text-sm text-slate-500">Gunakan akun PT. Antar Barang untuk melanjutkan.</p><label class="mt-7 block text-xs font-semibold text-slate-700">Email<div class="relative mt-2"><Mail :size="17" class="absolute left-3 top-3 text-slate-400" /><input v-model="email" type="email" class="input pl-10" required /></div></label><label class="mt-4 block text-xs font-semibold text-slate-700">Password<div class="relative mt-2"><LockKeyhole :size="17" class="absolute left-3 top-3 text-slate-400" /><input v-model="password" type="password" class="input pl-10" required /></div></label><p v-if="error" class="mt-4 rounded-lg bg-rose-50 p-3 text-xs text-rose-700">{{ error }}</p><button class="primary-btn mt-6 w-full" :disabled="loading">{{ loading ? 'Memeriksa akun…' : 'Masuk ke dashboard' }}<ArrowRight :size="18" /></button><RouterLink to="/track" class="mt-5 block text-center text-xs font-semibold text-blue-700">Lacak paket tanpa masuk</RouterLink></form></section></main></template>
