import { describe, expect, it } from 'vitest'
import { usePagination } from '@/composables/usePagination'

describe('usePagination', () => {
  it('默认第 1 页，每页 10 条', () => {
    const pagination = usePagination()
    expect(pagination.pageNum.value).toBe(1)
    expect(pagination.pageSize.value).toBe(10)
    expect(pagination.total.value).toBe(0)
    expect(pagination.params.value).toEqual({ pageNum: 1, pageSize: 10 })
  })

  it('修改每页条数时回到第 1 页', () => {
    const pagination = usePagination()
    pagination.onPageChange(3)
    pagination.onPageSizeChange(20)
    expect(pagination.pageNum.value).toBe(1)
    expect(pagination.pageSize.value).toBe(20)
  })
})
