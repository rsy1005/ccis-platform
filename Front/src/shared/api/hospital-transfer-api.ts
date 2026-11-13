import type {
  TransferActionPayload,
  TransferCreatePayload,
  TransferDetail,
  TransferDraftPayload,
  TransferFromConsultationPayload,
  TransferQuery,
  TransferRow,
  TransferTrackNode,
} from '@/mocks/transfer-mock'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockCreateTransfer,
  mockEnsureTransferFromConsultation,
  mockTransferAction,
  mockTransferDetail,
  mockTransfers,
  mockTransferTrack,
  mockUpdateTransferDraft,
} from '@/mocks/transfer-mock'

export type {
  TransferAction,
  TransferActionPayload,
  TransferCreatePayload,
  TransferDetail,
  TransferDirection,
  TransferDraftPayload,
  TransferEmergency,
  TransferFromConsultationPayload,
  TransferFromConsultationResult,
  TransferQuery,
  TransferRow,
  TransferStatus,
  TransferTrackNode,
} from '@/mocks/transfer-mock'
export { TransferVersionConflictError } from '@/mocks/transfer-mock'

/** GET /transfers：服务端分页 + 多值筛选。演练环境使用本地 mock。 */
export function fetchTransferList(params: TransferQuery & PageQuery) {
  return mockTransfers(params)
}

/** GET /transfers/{id}：转诊详情，独立请求。 */
export function fetchTransferDetail(id: number): Promise<TransferDetail> {
  return mockTransferDetail(id)
}

/** GET /transfers/{id}/track：转诊轨迹。 */
export function fetchTransferTrack(id: number): Promise<TransferTrackNode[]> {
  return mockTransferTrack(id)
}

/** PUT /transfers/{id}：修改转诊草稿（仅 DRAFT）。 */
export function updateTransferDraft(id: number, payload: TransferDraftPayload) {
  return mockUpdateTransferDraft(id, payload)
}

/** POST /transfers：人工新增转诊记录，落为 DRAFT 草稿。 */
export function createTransfer(payload: TransferCreatePayload): Promise<TransferRow> {
  return mockCreateTransfer(payload)
}

/** POST /transfers/{id}/actions：动作式状态流转，payload 携带 version。 */
export function transferAction(id: number, payload: TransferActionPayload) {
  return mockTransferAction(id, payload)
}

/** POST /transfers：由基层会诊发起转诊草稿，已有转诊时返回原单。 */
export function ensureTransferFromConsultation(payload: TransferFromConsultationPayload) {
  return mockEnsureTransferFromConsultation(payload)
}
