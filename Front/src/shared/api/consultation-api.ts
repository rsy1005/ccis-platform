import type {
  ConsultationAction,
  ConsultationForm,
  ConsultationListItem,
  ConsultationListQuery,
  ConsultationOpinion,
  ConsultationRequest,
  ConsultationRoomDetail,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type { PageData } from '@/shared/types/page-result'
import {
  mockConsultationAction,
  mockConsultationByVehicle,
  mockConsultationDetail,
  mockConsultationDoctors,
  mockConsultationJoinUrl,
  mockConsultationList,
  mockConsultationOpinions,
  mockConsultationRoomDetail,
  mockCreateConsultation,
  mockSubmitOpinion,
} from '@/mocks/remote-consultation-mock'

export type {
  ConsultationAction,
  ConsultationForm,
  ConsultationListItem,
  ConsultationListQuery,
  ConsultationOpinion,
  ConsultationRequest,
  ConsultationRoomDetail,
}

/** 发起会诊的来源上下文：车辆 / 急救事件（演练环境用于复用已有会诊） */
export interface ConsultationOrigin {
  vehicleId?: number | null
  eventId?: number | null
}

/** 会诊列表 · GET /api/v1/consultations（接口文档 4.3.1）。
 *
 * 支持 scope（承接视角）/ assignmentStatus / status / keyword 等 11 个 query 参数，
 * 返回标准分页对象 PageData<ConsultationListItem>。列表不返回 participants / handoffHistory 等明细。
 */
export function fetchConsultationList(
  query: ConsultationListQuery = { pageNum: 1, pageSize: 20 },
): Promise<PageData<ConsultationListItem>> {
  return mockConsultationList(query)
}

/** 发起会诊 · POST /consultations（演练环境使用本地 mock）。 */
export function createConsultation(
  form: ConsultationForm,
  origin: ConsultationOrigin = {},
): Promise<ConsultationRequest> {
  return mockCreateConsultation(form, origin)
}

/** 车辆 / 急救事件已发起的会诊 · 有则直接进入同一条会诊 */
export function fetchConsultationByVehicle(
  vehicleId: number | null,
  eventId: number | null,
): Promise<ConsultationRequest | null> {
  return mockConsultationByVehicle(vehicleId, eventId)
}

/** 会诊详情 · GET /consultations/{id} */
export function fetchConsultationDetail(id: number): Promise<ConsultationRequest> {
  return mockConsultationDetail(id)
}

/** 会诊房间详情 · GET /consultations/{id}/room */
export function fetchConsultationRoomDetail(id: number): Promise<ConsultationRoomDetail> {
  return mockConsultationRoomDetail(id)
}

/** 会诊可分配医生 · GET /consultations/doctors */
export function fetchConsultationDoctors(): Promise<string[]> {
  return mockConsultationDoctors()
}

/** 入会链接 · 短时效现签 */
export function fetchConsultationJoinUrl(id: number): Promise<string> {
  return mockConsultationJoinUrl(id)
}

/** 过程意见 · GET /consultations/{id}/opinions */
export async function fetchConsultationOpinions(
  consultationId: number,
): Promise<ConsultationOpinion[]> {
  const page = await mockConsultationOpinions({ consultationId, pageNum: 1, pageSize: 50 })
  return page.list
}

/** 提交过程意见 · POST /consultations/{id}/opinions */
export function submitConsultationOpinion(
  consultationId: number,
  content: string,
): Promise<ConsultationOpinion> {
  return mockSubmitOpinion(consultationId, { content })
}

/** 会诊状态动作 · POST /consultations/{id}/actions */
export function consultationAction(
  id: number,
  action: ConsultationAction,
): Promise<ConsultationRequest> {
  return mockConsultationAction(id, action)
}
