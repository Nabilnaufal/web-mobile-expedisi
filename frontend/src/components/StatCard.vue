<script setup>
defineProps({ label: String, value: [String, Number], description: String, icon: Object, tone: { type: String, default: 'blue' } })
</script>
<template><article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><div><p class="text-xs font-medium text-slate-500">{{ label }}</p><b class="mt-2 block text-3xl tracking-tight text-slate-900">{{ value }}</b></div><span class="grid size-11 place-items-center rounded-xl" :class="`icon-${tone}`"><component :is="icon" :size="21" /></span></div><p class="mt-3 text-xs text-slate-500">{{ description }}</p></article></template>
