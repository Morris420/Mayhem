<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'

// Full-screen "can't connect" message for the phone app (see lib/nativeShell.js).
const props = defineProps({
  reason: { type: String, default: 'checking' }, // checking | offline | unreachable | not-mayhem
  server: { type: String, default: '' },
  checking: { type: Boolean, default: false },
})
defineEmits(['retry', 'change-server'])

const text = computed(
  () =>
    ({
      checking: { title: 'Connecting…', body: 'Reaching your Mayhem server.' },
      offline: { title: 'No internet', body: 'Mayhem needs an internet connection. Turn on Wi-Fi or mobile data.' },
      unreachable: {
        title: "Can't reach your server",
        body: 'You are online, but your Mac does not answer. Check that Tailscale is on (on the phone and the Mac), the Mac is awake, and the Mayhem server script is running.',
      },
      'not-mayhem': { title: 'Wrong address', body: 'Something answered at this address, but it is not Mayhem. Check the server address.' },
    })[props.reason] ?? { title: 'Connecting…', body: '' },
)
</script>

<template>
  <div class="safe-area flex min-h-screen flex-col items-center justify-center bg-[#0b0e14] px-8 text-center text-slate-100">
    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-800 bg-slate-900">
      <AppIcon :name="reason === 'checking' ? 'activity' : 'alert'" class="h-7 w-7" :class="reason === 'checking' ? 'animate-pulse text-cyan-400' : 'text-amber-300'" />
    </div>
    <h1 class="text-lg font-semibold">{{ text.title }}</h1>
    <p class="mt-2 max-w-sm text-sm text-slate-400">{{ text.body }}</p>
    <p v-if="server && reason !== 'offline' && reason !== 'checking'" class="mt-3 break-all text-xs text-slate-500">{{ server }}</p>
    <div v-if="reason !== 'checking'" class="mt-6 flex flex-col items-center gap-3">
      <button type="button" :disabled="checking" class="flex items-center gap-2 rounded-lg bg-cyan-500 px-5 py-2.5 text-sm font-semibold text-slate-950 disabled:opacity-60" @click="$emit('retry')">
        <AppIcon name="repeat" class="h-4 w-4" :class="checking && 'animate-spin'" /> {{ checking ? 'Checking…' : 'Try again' }}
      </button>
      <button v-if="reason !== 'offline'" type="button" class="text-xs text-slate-500 underline" @click="$emit('change-server')">Change server address</button>
    </div>
  </div>
</template>
