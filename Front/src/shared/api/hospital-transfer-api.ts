import type {
  TransferQuery,
  TransferRow,
  TransferStats,
  TransferStatus,
} from '@/mocks/transfer-mock'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockCompleteHandover,
  mockCreateTransfer,
  mockReceiveTransfer,
  mockTransferList,
  mockTransferStats,
} from '@/mocks/transfer-mock'

export type { TransferQuery, TransferRow, TransferStats, TransferStatus }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchTransferList(params: TransferQuery & PageQuery) {
  return mockTransferList(params)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchTransferStats() {
  return mockTransferStats()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function createTransfer(payload: { transferNo: string }) {
  return mockCreateTransfer(payload)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function receiveTransfer(payload: { transferNo: string }) {
  return mockReceiveTransfer(payload)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function completeHandover(payload: { transferNo: string; patientDestination?: string }) {
  return mockCompleteHandover(payload)
}
