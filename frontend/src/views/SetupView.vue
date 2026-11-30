<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import AmbientBackground from '@/components/AmbientBackground.vue'
import AppIcon from '@/components/AppIcon.vue'
import { ApiError } from '@/lib/api'
import { checkConnection, nativeSetting, normalizeServer } from '@/lib/native'
import { useAuthStore } from '@/stores/auth'

// Phone app, first launch: where is your server, and which account is this?
//   "Link account" - paste the account key from the web app (Account page). Same data everywhere.
//   "New hunter"   - one tap: the server makes a fresh account and gives this phone its key.
const auth = useAuthStore()
const router = useRouter()

const server = ref(nativeSetting('server') || '')
const mode = ref('link')
const key = ref(nativeSetting('key') || '')
const username = ref('')
const busy = ref(false)
const error = ref('')
const newKey = ref('') // shown once after "New hunter"
const copied = ref(false)

const canSubmit = computed(() => server.value.trim() && (mode.value === 'create' || key.value.trim()) && !busy.value)

const CONNECTION = {
  offline: 'This phone is offline. Turn on Wi-Fi or mobile data.',
  unreachable: 'Nothing answers at that address. Check the address, that Tailscale is on (phone and Mac), and that the Mayhem server script runs on your Mac.',
  'not-mayhem': 'Something answered, but it is not Mayhem. Check the address (it should end in .ts.net).',
}

async function submit() {
  error.value = ''
  busy.value = true
  const url = normalizeServer(server.value)
  try {
    const conn = await checkConnection(url)
    if (!conn.ok) {
      error.value = CONNECTION[conn.reason]
      return
    }
    if (mode.value === 'link') {
      await auth.linkDevice(url, key.value)
      await router.replace({ name: 'dashboard' })
    } else {
      await auth.createDevice(url, username.value.trim())
      newKey.value = nativeSetting('key')
    }
  } catch (e) {
    error.value = e instanceof ApiError ? (e.errors.key?.[0] ?? e.errors.username?.[0] ?? e.message) : 'Could not reach the server. Try again.'
  } finally {
    busy.value = false
  }
}

async function copyKey() {
  try {
    await navigator.clipboard.writeText(newKey.value)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    copied.value = false
  }
}

const input =
  'w-full rounded-xl border border-cyan-500/30 bg-slate-950/80 px-4 py-3 font-mono text-sm text-cyan-100 placeholder:text-cyan-900 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400 focus:outline-none'
const tab = 'flex items-center justify-center gap-2 rounded-lg border px-3 py-2.5 font-mono text-xs font-bold tracking-wider uppercase transition-all'
const tabOn = 'border-cyan-500/40 bg-cyan-500/20 text-cyan-300'
const tabOff = 'border-transparent text-slate-400'
</script>

<template>
  <div class="safe-area relative flex min-h-screen items-center justify-center overflow-hidden bg-[#05070c] p-4 text-slate-100">
    <AmbientBackground />

    <div class="relative z-10 w-full max-w-md rounded-2xl border border-cyan-500/40 bg-[#0a0e17]/90 p-6 shadow-[0_0_50px_rgba(6,182,212,0.2)] backdrop-blur-2xl">
      <!-- after "New hunter": show the key once -->
      <div v-if="newKey" class="space-y-5 text-center">
        <div class="inline-flex rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-emerald-300"><AppIcon name="key-round" class="h-7 w-7" /></div>
        <h1 class="font-mono text-xl font-black tracking-wider text-cyan-200 uppercase">Your account key</h1>
        <p class="text-sm text-slate-400">This key is your account. Keep it somewhere safe: you need it to open this account on another phone or in the browser. You can always see it again under Account.</p>
        <p class="rounded-xl border border-cyan-500/30 bg-slate-950 px-3 py-4 font-mono text-lg tracking-wider break-all text-cyan-100 select-all">{{ newKey }}</p>
        <button type="button" class="w-full rounded-xl border border-cyan-500/40 px-4 py-3 font-mono text-xs font-bold tracking-wider text-cyan-300 uppercase" @click="copyKey">{{ copied ? 'Copied' : 'Copy key' }}</button>
        <button type="button" class="w-full rounded-xl bg-cyan-400 px-4 py-3.5 font-mono text-sm font-black tracking-widest text-slate-950 uppercase" @click="router.replace({ name: 'dashboard' })">Enter the system</button>
      </div>

      <form v-else class="space-y-5" @submit.prevent="submit">
        <div class="text-center">
          <div class="mb-3 inline-flex rounded-xl border border-cyan-500/30 bg-cyan-500/10 p-3 text-cyan-400"><AppIcon name="shield-alert" class="h-7 w-7" /></div>
          <h1 class="font-mono text-2xl font-black tracking-wider text-cyan-300 uppercase">Mayhem setup</h1>
          <p class="mt-1 text-sm text-slate-400">Connect this phone to your Mayhem server. You only do this once.</p>
        </div>

        <div class="space-y-1.5">
          <label for="server" class="block font-mono text-xs tracking-wider text-cyan-300/80 uppercase">Server address</label>
          <input id="server" v-model="server" type="url" inputmode="url" autocapitalize="none" autocomplete="off" spellcheck="false" placeholder="https://your-mac.tailxxxx.ts.net" :class="input" />
          <p class="text-xs text-slate-500">The address <code>scripts/mayhem-phone-server.sh</code> prints on your Mac.</p>
        </div>

        <nav class="grid grid-cols-2 gap-2 rounded-xl border border-cyan-900/50 bg-slate-950/80 p-1">
          <button type="button" :class="[tab, mode === 'link' ? tabOn : tabOff]" @click="mode = 'link'"><AppIcon name="key-round" class="h-3.5 w-3.5" /> Link account</button>
          <button type="button" :class="[tab, mode === 'create' ? tabOn : tabOff]" @click="mode = 'create'"><AppIcon name="user-plus" class="h-3.5 w-3.5" /> New hunter</button>
        </nav>

        <div v-if="mode === 'link'" class="space-y-1.5">
          <label for="key" class="block font-mono text-xs tracking-wider text-cyan-300/80 uppercase">Account key</label>
          <input id="key" v-model="key" type="text" autocapitalize="characters" autocomplete="off" spellcheck="false" placeholder="MAYH-XXXX-XXXX-XXXX-XXXX" :class="input" />
          <p class="text-xs text-slate-500">In the web app: Account → Create account key. Your quests, gym and nutrition data stay the same on both.</p>
        </div>
        <div v-else class="space-y-1.5">
          <label for="username" class="block font-mono text-xs tracking-wider text-cyan-300/80 uppercase">Hunter name <span class="text-slate-500 normal-case">(optional)</span></label>
          <input id="username" v-model="username" type="text" autocapitalize="none" autocomplete="off" spellcheck="false" placeholder="Leave empty for a random one" :class="input" />
          <p class="text-xs text-slate-500">Starts a fresh account with no data. To use your existing data, pick "Link account".</p>
        </div>

        <p v-if="error" role="alert" class="rounded-lg border border-red-500/40 bg-red-950/40 px-3 py-2 text-sm text-red-300">{{ error }}</p>

        <button type="submit" :disabled="!canSubmit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-cyan-400 via-cyan-300 to-blue-400 px-6 py-4 font-mono text-sm font-black tracking-widest text-slate-950 uppercase disabled:opacity-50">
          {{ busy ? 'Connecting…' : mode === 'link' ? 'Link this phone' : 'Create my hunter' }} <AppIcon name="zap" class="h-4 w-4" />
        </button>
      </form>
    </div>
  </div>
</template>
