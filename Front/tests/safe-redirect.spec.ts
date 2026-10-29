import { describe, expect, it } from 'vitest'
import { safeRedirect } from '@/utils/safe-redirect'

describe('safeRedirect', () => {
  it('只接受站内绝对路径', () => {
    expect(safeRedirect('/examples/table')).toBe('/examples/table')
    expect(safeRedirect('https://example.com')).toBe('/dispatch')
    expect(safeRedirect('//example.com')).toBe('/dispatch')
    expect(safeRedirect('/\\example')).toBe('/dispatch')
    expect(safeRedirect(undefined)).toBe('/dispatch')
  })
})
