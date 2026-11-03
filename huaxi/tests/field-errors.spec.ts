import { describe, expect, it } from 'vitest'
import { mapFieldErrors } from '@/utils/field-errors'

describe('mapFieldErrors', () => {
  it('取每个字段的第一条错误', () => {
    expect(mapFieldErrors({ username: ['请输入用户名', '过短'] })).toEqual({
      username: '请输入用户名',
    })
  })

  it('忽略非数组错误', () => {
    expect(mapFieldErrors(null)).toEqual({})
    expect(mapFieldErrors({ username: '请输入用户名' })).toEqual({})
  })
})
