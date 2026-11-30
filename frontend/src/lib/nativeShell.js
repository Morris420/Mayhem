// Phone-app plumbing that has no place in the browser:
//   - waiting for a connection before the app starts (ensureConnection)
//   - the Android back button
//   - mayhem:// links (the end of the Google sign-in in Chrome)
//   - telling the app it came back to the front (re-check connection, refresh Google)
import { createApp, h, reactive } from 'vue'
import ConnectionScreen from '@/components/ConnectionScreen.vue'
import { checkConnection, isNative, nativeSetting, saveNativeSettings } from './native'

/** Resolves once the server answers. Until then shows ConnectionScreen in #app. */
export async function ensureConnection() {
  if (!isNative || !nativeSetting('server')) return // not set up yet: the Setup page checks the address itself
  let result = await checkConnection()
  if (result.ok) return

  const state = reactive({ reason: result.reason, checking: false })
  await new Promise((resolve) => {
    const retry = async () => {
      state.checking = true
      result = await checkConnection()
      state.checking = false
      if (result.ok) {
        screen.unmount()
        resolve()
      } else state.reason = result.reason
    }
    const screen = createApp({
      render: () =>
        h(ConnectionScreen, {
          reason: state.reason,
          checking: state.checking,
          server: nativeSetting('server'),
          onRetry: retry,
          // Back to the Setup page. The account key stays saved there, so re-linking is one tap.
          onChangeServer: async () => {
            await saveNativeSettings({ server: '', token: '' })
            screen.unmount()
            resolve()
          },
        }),
    })
    screen.mount('#app')
    import('@capacitor/network').then(({ Network }) =>
      Network.addListener('networkStatusChange', (s) => s.connected && !state.checking && retry()),
    )
  })
}

export async function installNativeHandlers(router) {
  if (!isNative) return
  const { App } = await import('@capacitor/app')

  App.addListener('backButton', ({ canGoBack }) => {
    if (canGoBack && router.currentRoute.value.name !== 'dashboard') router.back()
    else App.minimizeApp()
  })

  App.addListener('appUrlOpen', async ({ url }) => {
    if (!url.startsWith('mayhem://google')) return
    const { Browser } = await import('@capacitor/browser')
    Browser.close().catch(() => {}) // already closed: fine
    const query = Object.fromEntries(new URL(url.replace('mayhem://', 'https://x/')).searchParams)
    router.push({ name: 'calendar', query })
  })

  App.addListener('resume', () => window.dispatchEvent(new Event('mayhem:resume')))
}
