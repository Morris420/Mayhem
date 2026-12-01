<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import ProfilePanel from '@/components/ProfilePanel.vue'
import SystemPanel from '@/components/SystemPanel.vue'
import { api, describeError } from '@/lib/api'
import { isNative, nativeSetting, saveNativeSettings } from '@/lib/native'
import { APP_VERSION, checkForUpdate, openUpdate } from '@/lib/appUpdate'
import { useAuthStore } from '@/stores/auth'

// Account key (how phones sign in) and the phones that are signed in right now.
const auth = useAuthStore()
const router = useRouter()

const account = ref(null)
const shownKey = ref(isNative ? nativeSetting('key') : '') // the web only sees a key right after creating it
const reveal = ref(false)
const copied = ref(false)
const confirmNew = ref(false)
const error = ref('')

async function load() {
  try {
    account.value = await api.get('/account')
  } catch (e) {
    error.value = describeError(e)
  }
}

async function newKey() {
  if (account.value?.has_key && !confirmNew.value) {
    confirmNew.value = true
    setTimeout(() => (confirmNew.value = false), 4000)
    return
  }
  confirmNew.value = false
  try {
    const res = await api.post('/account/key')
    account.value = res
    shownKey.value = res.key
    reveal.value = true
    if (isNative) await saveNativeSettings({ key: res.key })
  } catch (e) {
    error.value = describeError(e)
  }
}

async function copy() {
  try {
    await navigator.clipboard.writeText(shownKey.value)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    reveal.value = true // could not copy: at least show it so it can be selected
  }
}

async function signOutDevice(id) {
  account.value = await api.delete(`/account/devices/${id}`)
}

const updateState = ref('') // '', 'checking', 'latest', or 'v1.0.x'
async function checkUpdate() {
  updateState.value = 'checking'
  const u = await checkForUpdate()
  updateState.value = u ? u.version : 'latest'
}

async function signOutHere() {
  await auth.logout()
  router.replace({ name: isNative ? 'setup' : 'login' })
}

const when = (iso) => (iso ? new Date(iso).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'never')

onMounted(load)
</script>

<template>
  <div class="space-y-5">
    <h1 class="text-xl font-semibold">Profile</h1>
    <ProfilePanel />
    <p v-if="error" class="rounded-lg border border-red-500/40 bg-red-950/40 px-3 py-2 text-sm text-red-300">{{ error }}</p>

    <SystemPanel title="Account key" icon="key-round">
      <div class="space-y-3 text-sm">
        <p class="text-slate-400">
          The key signs a phone (or a browser) into <span class="text-slate-200">{{ auth.user?.username }}</span> without a password.
          Everything you log on one shows up on the other.
        </p>

        <div v-if="shownKey" class="space-y-2">
          <p class="rounded-lg border border-cyan-500/30 bg-slate-950 px-3 py-3 font-mono tracking-wider break-all text-cyan-100 select-all">
            {{ reveal ? shownKey : shownKey.replace(/[A-Z0-9]/g, '•').replace(/^••••/, 'MAYH') }}
          </p>
          <div class="flex gap-2">
            <button type="button" class="flex items-center gap-1.5 rounded-lg border border-slate-700 px-3 py-1.5 text-slate-200" @click="reveal = !reveal"><AppIcon :name="reveal ? 'eye-off' : 'eye'" class="h-4 w-4" />{{ reveal ? 'Hide' : 'Show' }}</button>
            <button type="button" class="rounded-lg border border-slate-700 px-3 py-1.5 text-slate-200" @click="copy">{{ copied ? 'Copied' : 'Copy' }}</button>
          </div>
          <p v-if="!isNative" class="text-xs text-amber-300/80">Save it now: for safety the server only keeps a fingerprint, so this page cannot show it again later.</p>
        </div>
        <p v-else-if="account?.has_key" class="text-slate-400">A key exists (made {{ when(account.key_created_at) }}). Lost it? Make a new one; phones that are already signed in stay signed in.</p>
        <p v-else-if="account" class="text-slate-400">No key yet. Create one, then type it into the Mayhem app on your phone.</p>

        <button type="button" class="rounded-lg px-4 py-2 font-semibold" :class="confirmNew ? 'bg-amber-400 text-slate-950' : 'bg-cyan-500 text-slate-950 hover:bg-cyan-400'" @click="newKey">
          {{ confirmNew ? 'Sure? The old key stops working' : account?.has_key ? 'Create a new key' : 'Create account key' }}
        </button>
      </div>
    </SystemPanel>

    <SystemPanel title="Signed-in phones" icon="user">
      <p v-if="account && !account.devices.length" class="text-sm text-slate-400">No phones yet.</p>
      <ul v-else class="divide-y divide-slate-800 text-sm">
        <li v-for="d in account?.devices ?? []" :key="d.id" class="flex items-center justify-between gap-3 py-2.5">
          <div class="min-w-0">
            <p class="truncate text-slate-200">{{ d.name }} <span v-if="d.current" class="ml-1 rounded bg-cyan-500/20 px-1.5 py-0.5 text-xs text-cyan-300">this phone</span></p>
            <p class="text-xs text-slate-500">Last used {{ when(d.last_used_at) }}</p>
          </div>
          <button v-if="!d.current" type="button" class="shrink-0 rounded-lg px-3 py-1.5 text-slate-500 hover:text-red-300" @click="signOutDevice(d.id)">Sign out</button>
        </li>
      </ul>
    </SystemPanel>

    <SystemPanel v-if="isNative" title="This phone" icon="activity">
      <div class="space-y-3 text-sm">
        <p class="text-slate-400">Server: <span class="break-all text-slate-200">{{ nativeSetting('server') }}</span></p>
        <div class="flex flex-wrap items-center gap-2">
          <p class="text-slate-400">App version: <span class="text-slate-200">{{ APP_VERSION }}</span></p>
          <button v-if="updateState === '' || updateState === 'checking'" type="button" class="rounded-lg border border-slate-700 px-3 py-1 text-xs text-slate-300" :disabled="updateState === 'checking'" @click="checkUpdate">
            {{ updateState === 'checking' ? 'Checking…' : 'Check for updates' }}
          </button>
          <span v-else-if="updateState === 'latest'" class="text-xs text-emerald-300">Up to date</span>
          <button v-else type="button" class="rounded-lg bg-amber-400 px-3 py-1 text-xs font-semibold text-slate-950" @click="openUpdate">Install {{ updateState }}</button>
        </div>
        <button type="button" class="flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-1.5 text-slate-300 hover:text-red-300" @click="signOutHere">
          <AppIcon name="log-out" class="h-4 w-4" /> Sign this phone out
        </button>
      </div>
    </SystemPanel>
  </div>
</template>
