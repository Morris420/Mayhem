// Everything that is different when Mayhem runs as the Android app (Capacitor)
// instead of in a browser. In the browser `isNative` is false and none of this is used.
//
// The app has no login. It keeps three things on the phone (Capacitor Preferences):
//   server - where your Laravel backend lives, e.g. https://my-mac.tail1234.ts.net
//   token  - the Sanctum bearer token this phone got when it linked/created the account
//   key    - the account key, so you can look it up later (Account page)
// They are loaded once before the app mounts (loadNativeSettings in main.js), so the rest
// of the code can read them synchronously.
import { Capacitor } from '@capacitor/core'
import { Preferences } from '@capacitor/preferences'

export const isNative = Capacitor.isNativePlatform()

const settings = { server: '', token: '', key: '' }

export async function loadNativeSettings() {
  if (!isNative) return
  for (const name of Object.keys(settings)) {
    const { value } = await Preferences.get({ key: `mayhem.${name}` })
    settings[name] = value ?? ''
  }
}

export function nativeSetting(name) {
  return settings[name]
}

export async function saveNativeSettings(values) {
  for (const [name, value] of Object.entries(values)) {
    settings[name] = value ?? ''
    if (value) await Preferences.set({ key: `mayhem.${name}`, value })
    else await Preferences.remove({ key: `mayhem.${name}` })
  }
}

/** "my-mac.tail1234.ts.net/" -> "https://my-mac.tail1234.ts.net" */
export function normalizeServer(input) {
  let url = String(input ?? '').trim()
  if (!url) return ''
  if (!/^https?:\/\//i.test(url)) url = `https://${url}`
  return url.replace(/\/+$/, '')
}

/** Is the phone online, and does the Mayhem server answer? */
export async function checkConnection(server = settings.server) {
  if (isNative) {
    const { Network } = await import('@capacitor/network')
    const status = await Network.getStatus()
    if (!status.connected) return { ok: false, reason: 'offline' }
  } else if (typeof navigator !== 'undefined' && navigator.onLine === false) {
    return { ok: false, reason: 'offline' }
  }

  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), 8000)
  try {
    const res = await fetch(`${server}/api/health`, { headers: { Accept: 'application/json' }, signal: controller.signal })
    const data = await res.json().catch(() => null)
    return data?.app === 'mayhem' ? { ok: true } : { ok: false, reason: 'not-mayhem' }
  } catch {
    return { ok: false, reason: 'unreachable' }
  } finally {
    clearTimeout(timer)
  }
}
