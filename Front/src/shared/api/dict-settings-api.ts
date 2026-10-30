import type {
  DictItemPayload,
  DictItemRow,
  DictTypeRow,
} from '@/features/system-config/dict-settings/types/dict-setting'
import {
  mockDeleteDictItem,
  mockFetchDictItems,
  mockFetchDictTypes,
  mockSaveDictItem,
} from '@/mocks/dict-settings-mock'

export type { DictItemPayload, DictItemRow, DictTypeRow }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchDictTypes(): Promise<DictTypeRow[]> {
  return mockFetchDictTypes()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchDictItems(code: string): Promise<DictItemRow[]> {
  return mockFetchDictItems(code)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function saveDictItem(code: string, payload: DictItemPayload): Promise<DictItemRow> {
  return mockSaveDictItem(code, payload)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function deleteDictItem(code: string, id: number): Promise<void> {
  return mockDeleteDictItem(code, id)
}
