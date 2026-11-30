<script setup>
import AppIcon from './AppIcon.vue'
import { useToastStore } from '@/stores/toasts'
import { isNative } from '@/lib/native'

const toasts = useToastStore()

const styles = {
  info: 'border-slate-700 text-slate-100',
  success: 'border-emerald-500/40 text-emerald-200',
  level: 'border-violet-400/50 text-violet-200',
  achievement: 'border-amber-400/50 text-amber-200',
  error: 'border-red-500/50 text-red-200',
}
</script>

<template>
  <!-- Phone app: at the top, under the header, so the tab bar stays usable. -->
  <div
    class="pointer-events-none fixed z-50 flex w-[min(22rem,calc(100vw-2rem))] flex-col gap-2"
    :class="isNative ? 'top-[calc(env(safe-area-inset-top)+4.25rem)] left-1/2 -translate-x-1/2' : 'right-4 bottom-4'"
    aria-live="polite"
  >
    <button
      v-for="t in toasts.items"
      :key="t.id"
      type="button"
      class="toast-in pointer-events-auto flex items-center gap-3 rounded-lg border bg-slate-900 p-3 text-left shadow-lg"
      :class="styles[t.kind] ?? styles.info"
      @click="toasts.dismiss(t.id)"
    >
      <span class="rounded-md bg-white/5 p-2"><AppIcon :name="t.icon" class="h-4 w-4" /></span>
      <span class="min-w-0">
        <span class="block text-sm font-semibold">{{ t.title }}</span>
        <span v-if="t.message" class="block truncate text-xs text-slate-400">{{ t.message }}</span>
      </span>
    </button>
  </div>
</template>
