import type {
  ConsultationAction,
  ConsultationCreatePayload,
  ConsultationCreateResult,
  ConsultationDoctor,
  ConsultationDoctorQuery,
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
  ConsultationCreatePayload,
  ConsultationCreateResult,
  ConsultationDoctor,
  ConsultationDoctorQuery,
  ConsultationForm,
  ConsultationListItem,
  ConsultationListQuery,
  ConsultationOpinion,
  ConsultationRequest,
  ConsultationRoomDetail,
}

/**
 * 会诊列表 · GET /api/v1/consultations（接口文档 4.3.1）。
 *
 * 支持 scope（承接视角）/ assignmentStatus / status / keyword 等 11 个 query 参数，
 * 返回标准分页对象 PageData<ConsultationListItem>。列表不返回 participants / handoffHistory 等明细。
 */
export function fetchConsultationList(
  query: ConsultationListQuery = { pageNum: 1, pageSize: 20 },
): Promise<PageData<ConsultationListItem>> {
  return mockConsultationList(query)
}

/**
 * 发起远程会诊 · POST /api/v1/consultations（接口文档 4.3.2）。
 *
 * 除 source 外全部可选；幂等键 vehicleId + eventId；未指定 targetDoctorId 时进入值班队列待接单。
 * 返回 ConsultationCreateResult（含 assignment 承接块、ownerJoinUrl 一次性入会链接、reused 复用标记）。
 */
export function createConsultation(
  payload: ConsultationCreatePayload,
): Promise<ConsultationCreateResult> {
  return mockCreateConsultation(payload)
}

/**
 * 车辆 / 急救事件已发起的会诊 · 有则直接进入同一条会诊（接口文档 4.3.20 关联）。
 *
 * 返回旧类型 ConsultationRequest（详情接口 4.3.3 结构），供 ConsultationCreateView.vue
 * 在车辆发起时判断是否已有进行中会诊并跳转进入。
 */
export function fetchConsultationByVehicle(
  vehicleId: number | null,
  eventId: number | null,
): Promise<ConsultationRequest | null> {
  return mockConsultationByVehicle(vehicleId, eventId)
}

/** 会诊详情 · GET /api/v1/consultations/{id}（接口文档 4.3.3） */
export function fetchConsultationDetail(id: number): Promise<ConsultationRequest> {
  return mockConsultationDetail(id)
}

/** 会诊房间详情 · GET /api/v1/consultations/{id}/room */
export function fetchConsultationRoomDetail(id: number): Promise<ConsultationRoomDetail> {
  return mockConsultationRoomDetail(id)
}

/**
 * 可呼医生名录 · GET /api/v1/consultations/doctors（接口文档 4.3.19）。
 *
 * 按机构/科室/关键字过滤：orgId/deptId 用于真实后端，orgName/deptName 辅助 mock 层按名称匹配。
 */
export function fetchConsultationDoctors(
  query?: ConsultationDoctorQuery,
): Promise<ConsultationDoctor[]> {
  return mockConsultationDoctors(query)
}

/** 入会链接 · 短时效现签（接口文档 4.3.9） */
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

/** 会诊状态动作 · POST /consultations/{id}/actions（accept/start/finish/cancel/handoff/decline） */
export function consultationAction(
  id: number,
  action: ConsultationAction,
): Promise<ConsultationRequest> {
  return mockConsultationAction(id, action)
}
