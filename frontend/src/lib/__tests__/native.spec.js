import { describe, expect, it } from 'vitest'
import { isNative, normalizeServer } from '../native'

describe('native helpers', () => {
  it('is not native in a browser', () => {
    expect(isNative).toBe(false)
  })

  it('normalizes the server address people type on the phone', () => {
    expect(normalizeServer('my-mac.tail1234.ts.net/')).toBe('https://my-mac.tail1234.ts.net')
    expect(normalizeServer('  https://my-mac.tail1234.ts.net//  ')).toBe('https://my-mac.tail1234.ts.net')
    expect(normalizeServer('http://192.168.1.5:8000')).toBe('http://192.168.1.5:8000')
    expect(normalizeServer('')).toBe('')
  })
})
