import { ref } from 'vue'
import { defineStore } from 'pinia'
import { api, ApiError } from '@/lib/api'
import { isNative, nativeSetting, saveNativeSettings } from '@/lib/native'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  // `loaded` becomes true after the first "who am I?" check, so the router
  // only asks the server once per page load.
  const loaded = ref(false)
  // Phone app: we have a token but the server did not answer (not "signed out").
  const unreachable = ref(false)

  async function fetchUser() {
    unreachable.value = false
    try {
      // The app without a token has never been set up: no need to ask the server.
      user.value = isNative && !nativeSetting('token') ? null : (await api.get('/user')).data
    } catch (e) {
      user.value = null
      unreachable.value = isNative && !(e instanceof ApiError)
    } finally {
      loaded.value = true
    }
  }

  async function login(username, password, remember = false) {
    user.value = (await api.post('/login', { username, password, remember })).data
    loaded.value = true
  }

  /** Browser: sign in with the account key instead of username + password. */
  async function loginWithKey(key, remember = false) {
    user.value = (await api.post('/login', { key, remember })).data
    loaded.value = true
  }

  async function register(username, password, passwordConfirmation) {
    user.value = (
      await api.post('/register', {
        username,
        password,
        password_confirmation: passwordConfirmation,
      })
    ).data
    loaded.value = true
  }

  // --- Android app -------------------------------------------------------------
  // The server address is saved before the request, because api.js reads it from there.

  /** Sign this phone into an existing account with its account key. */
  async function linkDevice(server, key) {
    await saveNativeSettings({ server })
    const res = await api.post('/device/link', { key, device_name: deviceName() })
    await saveNativeSettings({ token: res.token, key: key.trim().toUpperCase() })
    user.value = res.user
    loaded.value = true
  }

  /** Make a brand-new account for this phone (one tap, no password). */
  async function createDevice(server, username = '') {
    await saveNativeSettings({ server })
    const res = await api.post('/device/create', { username: username || null, device_name: deviceName() })
    await saveNativeSettings({ token: res.token, key: res.key })
    user.value = res.user
    loaded.value = true
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      user.value = null
      // The phone forgets its token (and key); the server address stays for next time.
      if (isNative) await saveNativeSettings({ token: '', key: '' })
    }
  }

  return { user, loaded, unreachable, fetchUser, login, loginWithKey, register, linkDevice, createDevice, logout }
})

function deviceName() {
  const ua = typeof navigator !== 'undefined' ? navigator.userAgent : ''
  const model = ua.match(/Android [\d.]+; ([^;)]+)/)?.[1]?.replace(/ Build\/.*/, '')
  return (model ? `${model} (app)` : 'Android app').slice(0, 60)
}
