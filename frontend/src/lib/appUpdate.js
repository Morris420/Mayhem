// Phone app: which build am I, and is there a newer APK on GitHub?
// CI bakes the build number in (VITE_APP_BUILD = the GitHub Actions run number, which is
// also the release tag "app-N" and the Android versionCode). Local builds say "dev".
import { isNative } from './native'

export const APP_BUILD = import.meta.env.VITE_APP_BUILD ?? 'dev'
export const APP_VERSION = APP_BUILD === 'dev' ? 'dev build' : `1.0.${APP_BUILD}`
export const APK_URL = 'https://github.com/Morris420/Mayhem/releases/latest/download/mayhem.apk'

/** { version, build } of a newer release, or null (also null in the browser, offline, or for dev builds). */
export async function checkForUpdate() {
  if (!isNative || APP_BUILD === 'dev') return null
  try {
    const res = await fetch('https://api.github.com/repos/Morris420/Mayhem/releases/latest', { headers: { Accept: 'application/vnd.github+json' } })
    if (!res.ok) return null
    const build = Number(String((await res.json()).tag_name ?? '').replace(/^app-/, ''))
    return build > Number(APP_BUILD) ? { build, version: `1.0.${build}` } : null
  } catch {
    return null
  }
}

/** Opens the APK download in Chrome; Android then offers to install it over this version. */
export async function openUpdate() {
  const { Browser } = await import('@capacitor/browser')
  await Browser.open({ url: APK_URL })
}
