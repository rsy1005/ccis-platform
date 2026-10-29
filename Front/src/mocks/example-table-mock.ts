import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把列表、查询、分页和弹窗跑通，不能当作正式接口字段。
 */
export interface ExampleRow {
  id: number
  name: string
  status: 0 | 1
  amount: number
  category: string
  createdAt: string
}

export interface ExampleQuery {
  keyword: string
  status: number | '' | null
}

export interface ExampleCategory {
  label: string
  value: string
}

const rows: ExampleRow[] = Array.from({ length: 25 }, (_, index) => {
  const id = index + 1
  return {
    id,
    name: `示例数据 ${id}`,
    status: id % 2 === 0 ? 1 : 0,
    amount: 1000 + id * 37.5,
    category: id % 2 === 0 ? 'key' : 'default',
    createdAt: new Date(2026, 0, id, 9, 30, 0).toISOString(),
  }
})

const categories: ExampleCategory[] = [
  { label: '默认分类', value: 'default' },
  { label: '重点分类', value: 'key' },
]

function matches(row: ExampleRow, params: ExampleQuery & PageQuery) {
  const keyword = params.keyword.trim()
  if (keyword && !row.name.includes(keyword)) {
    return false
  }
  if (params.status !== '' && params.status !== null && row.status !== params.status) {
    return false
  }
  return true
}

export async function mockExampleList(
  params: ExampleQuery & PageQuery,
): Promise<PageData<ExampleRow>> {
  await mockDelay(300)
  const filtered = rows.filter((row) => matches(row, params))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize),
    total: filtered.length,
  }
}

export async function mockExampleDetail(id: number) {
  await mockDelay(400)
  const row = rows.find((item) => item.id === id)
  if (!row) {
    throw new Error('当前数据已被删除，请刷新后重试。')
  }
  return { ...row }
}

export async function mockExampleCategories() {
  await mockDelay(400)
  return categories.map((item) => ({ ...item }))
}

export async function mockUpdateExample(id: number, payload: { category: string }) {
  await mockDelay(500)
  const row = rows.find((item) => item.id === id)
  if (!row) {
    throw new Error('当前数据已被删除，请刷新后重试。')
  }
  row.category = payload.category
  return { ...row }
}
