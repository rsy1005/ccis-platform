import { describe, expect, it } from 'vitest'
import { formatMoney } from '@/utils/format-money'

describe('formatMoney', () => {
  it('按人民币习惯保留两位小数', () => {
    expect(formatMoney(1234.5)).toBe('1,234.50')
  })

  it('空值和非法数字返回空字符串', () => {
    expect(formatMoney(null)).toBe('')
    expect(formatMoney(undefined)).toBe('')
    expect(formatMoney('')).toBe('')
    expect(formatMoney('abc')).toBe('')
  })
})
