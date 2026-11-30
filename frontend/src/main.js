import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from './lib/api'
import { isNative, loadNativeSettings, saveNativeSettings } from './lib/native'
import { ensureConnection, installNativeHandlers } from './lib/nativeShell'
import { useAuthStore } from './stores/auth'
import { useGameStore } from './stores/game'
import { useGymStore } from './stores/gym'
import { useNutritionStore } from './stores/nutrition'
import { useGoogleStore } from './stores/google'
import { useCoachStore } from './stores/coach'

// Phone app: behave like an app, not a web page - no pinch/double-tap zoom.
function lockZoom() {
  document.querySelector('meta[name="viewport"]')?.setAttribute('content', 'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover')
  document.documentElement.classList.add('native')
}

async function start() {
  if (isNative) lockZoom()
  // Phone app: read the saved server/token, then wait until the server answers
  // (shows a "no internet / can't reach your server" screen meanwhile).
  await loadNativeSettings()
  await ensureConnection()

  const app = createApp(App)

  // Pinia must be installed before the router, because the router guard uses a store.
  app.use(createPinia())
  app.use(router)

  // If the server ever says "you're not logged in" (session expired / phone signed out), go to sign-in.
  setUnauthorizedHandler(async () => {
    useAuthStore().user = null
    useGameStore().reset()
    useGymStore().reset()
    useNutritionStore().reset()
    useGoogleStore().reset()
    useCoachStore().reset()
    if (isNative) {
      await saveNativeSettings({ token: '' }) // this phone was signed out (e.g. from the Account page)
      router.push({ name: 'setup' })
    } else if (router.currentRoute.value.name !== 'login') {
      router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
    }
  })

  await installNativeHandlers(router)
  app.mount('#app')
}

start()
