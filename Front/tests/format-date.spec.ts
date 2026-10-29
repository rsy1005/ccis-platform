import { describe, expect, it } from 'vitest'
import { formatDate } from '@/utils/format-date'

describe('formatDate', () => {
  it('按本地时间格式化日期', () => {
    expect(formatDate(new Date(2026, 0, 2, 3, 4, 5))).toBe('2026-01-02 03:04:05')
  })

  it('空值和非法日期返回空字符串', () => {
    expect(formatDate(null)).toBe('')
    expect(formatDate(undefined)).toBe('')
    expect(formatDate('')).toBe('')
    expect(formatDate('不是日期')).toBe('')
  })
})
