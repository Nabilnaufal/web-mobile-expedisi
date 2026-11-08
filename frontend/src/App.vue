<script setup>
import { onMounted } from 'vue'
import { RouterView } from 'vue-router'
import { useAuth } from './stores/auth'

const { state, restore } = useAuth()
onMounted(restore)
</script>

<template>
  <div v-if="!state.ready" class="grid min-h-screen place-items-center bg-slate-50 text-sm font-semibold text-slate-500">Memuat sesi…</div>
  <RouterView v-else />
</template>
