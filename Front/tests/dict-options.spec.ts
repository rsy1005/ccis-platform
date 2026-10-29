import { describe, expect, it } from 'vitest'
import { dictToOptions, ORDER_STATUS, USER_STATUS } from '@/constants/dict'

describe('dictToOptions', () => {
  it('数字键保持为数字', () => {
    expect(dictToOptions(USER_STATUS)).toEqual([
      { value: 0, label: '禁用', color: 'red' },
      { value: 1, label: '启用', color: 'green' },
    ])
  })

  it('字符串键保持为字符串', () => {
    expect(dictToOptions(ORDER_STATUS).map((item) => item.value)).toEqual([
      'PENDING',
      'PROCESSING',
      'COMPLETED',
    ])
  })
})
