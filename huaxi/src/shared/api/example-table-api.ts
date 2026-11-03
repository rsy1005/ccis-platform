import type { ExampleCategory, ExampleQuery, ExampleRow } from '@/mocks/example-table-mock'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockExampleCategories,
  mockExampleDetail,
  mockExampleList,
  mockUpdateExample,
} from '@/mocks/example-table-mock'
import { mockDelay } from '@/mocks/mock-delay'

export type { ExampleCategory, ExampleQuery, ExampleRow }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchExampleList(params: ExampleQuery & PageQuery) {
  return mockExampleList(params)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchExampleDetail(id: number) {
  return mockExampleDetail(id)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchExampleCategories() {
  return mockExampleCategories()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export async function importExampleFile(file: File) {
  await mockDelay(300)
  return file.name
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function updateExample(id: number, payload: { category: string }) {
  return mockUpdateExample(id, payload)
}
