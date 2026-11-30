<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterView, useRouter } from 'vue-router'
import ConnectionScreen from '@/components/ConnectionScreen.vue'
import { checkConnection, isNative, nativeSetting, saveNativeSettings } from '@/lib/native'
import { useAuthStore } from '@/stores/auth'

// Phone app only: if the connection drops while you use the app (or the app comes back
// after a while in the background), cover it with the "can't connect" screen until the
// server answers again. Your page stays underneath, so nothing you typed is lost.
const router = useRouter()
const auth = useAuthStore()
const problem = ref(null) // null = fine, else 'offline' | 'unreachable' | 'not-mayhem'
const checking = ref(false)
let removeNetwork = null

async function check() {
  if (!isNative || !nativeSetting('server') || !nativeSetting('token') || checking.value) return
  checking.value = true
  const result = await checkConnection()
  checking.value = false
  problem.value = result.ok ? null : result.reason
  // Came back after being unreachable at launch: start over cleanly now the server answers.
  // (At most every 15 s, so a server that answers /health but fails /user cannot loop.)
  if (result.ok && auth.unreachable) {
    const last = Number(sessionStorage.getItem('mayhem.reloadAt') || 0)
    if (Date.now() - last > 15000) {
      sessionStorage.setItem('mayhem.reloadAt', String(Date.now()))
      window.location.reload()
    }
  }
}

async function changeServer() {
  await saveNativeSettings({ server: '', token: '' })
  auth.user = null
  problem.value = null
  router.push({ name: 'setup' })
}

onMounted(async () => {
  if (!isNative) return
  window.addEventListener('mayhem:resume', check)
  const { Network } = await import('@capacitor/network')
  const handle = await Network.addListener('networkStatusChange', (s) => (s.connected ? check() : (problem.value = 'offline')))
  removeNetwork = () => handle.remove()
  if (auth.unreachable) check() // the server was not there when the app started
})
onBeforeUnmount(() => {
  window.removeEventListener('mayhem:resume', check)
  removeNetwork?.()
})
</script>

<template>
  <RouterView />
  <div v-if="problem" class="fixed inset-0 z-50">
    <ConnectionScreen :reason="problem" :checking="checking" :server="nativeSetting('server')" @retry="check" @change-server="changeServer" />
  </div>
</template>
