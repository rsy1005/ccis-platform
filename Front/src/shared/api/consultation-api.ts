import type {
  ConsultationAcceptPayload,
  ConsultationActionResult,
  ConsultationAddParticipantPayload,
  ConsultationCoordinationPayload,
  ConsultationCoordinationResult,
  ConsultationCreatePayload,
  ConsultationCreateResult,
  ConsultationDetailDto,
  ConsultationDoctor,
  ConsultationDoctorQuery,
  ConsultationDutyQueue,
  ConsultationForm,
  ConsultationHandoverDecisionPayload,
  ConsultationHandoverPayload,
  ConsultationHandoversResult,
  ConsultationJoinLink,
  ConsultationListItem,
  ConsultationListQuery,
  ConsultationOpinion,
  ConsultationParticipantItem,
  ConsultationParticipantQuery,
  ConsultationQuickCreatePayload,
  ConsultationQuickCreateResult,
  ConsultationRequest,
  ConsultationRoomDetail,
  ConsultationStats,
  ConsultationUpdatePayload,
  ConsultationWorkspace,
  ConsultationWorkspaceDto,
  DutyQueueCreatePayload,
  DutyQueueCreateResult,
  DutyQueueListResult,
  DutyQueueQuery,
  DutyQueueStatusResult,
  VehicleConsultationStatus,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type { PageData } from '@/shared/types/page-result'
import {
  mockAcceptConsultationResult,
  mockAcceptHandoverResult,
  mockAddParticipantItem,
  mockCancelConsultationResult,
  mockConsultationByVehicle,
  mockConsultationDetail,
  mockConsultationDoctors,
  mockConsultationHandovers,
  mockConsultationJoinLink,
  mockConsultationList,
  mockConsultationOpinions,
  mockConsultationParticipants,
  mockConsultationStats,
  mockConsultationWorkspace,
  mockCreateConsultation,
  mockCreateDutyQueue,
  mockCreateHandoverResult,
  mockCreateQuickConsultation,
  mockDutyQueues,
  mockFinishConsultationResult,
  mockRejectHandoverResult,
  mockRequestCoordination,
  mockStartConsultationResult,
  mockSubmitOpinion,
  mockUpdateConsultation,
  mockUpdateDutyQueue,
  mockUpdateDutyQueueStatus,
  mockVehicleConsultationStatus,
} from '@/mocks/remote-consultation-mock'
import { isMockEnabled } from '@/utils/env'
import { httpGet, httpPost, httpPut } from '@/utils/request'

export type {
  ConsultationAcceptPayload,
  ConsultationActionResult,
  ConsultationAddParticipantPayload,
  ConsultationCoordinationPayload,
  ConsultationCoordinationResult,
  ConsultationCreatePayload,
  ConsultationCreateResult,
  ConsultationDetailDto,
  ConsultationDoctor,
  ConsultationDoctorQuery,
  ConsultationDutyQueue,
  ConsultationForm,
  ConsultationHandoverDecisionPayload,
  ConsultationHandoverPayload,
  ConsultationHandoversResult,
  ConsultationJoinLink,
  ConsultationListItem,
  ConsultationListQuery,
  ConsultationOpinion,
  ConsultationParticipantItem,
  ConsultationParticipantQuery,
  ConsultationQuickCreatePayload,
  ConsultationQuickCreateResult,
  ConsultationRequest,
  ConsultationStats,
  ConsultationUpdatePayload,
  ConsultationWorkspace,
  DutyQueueCreatePayload,
  DutyQueueCreateResult,
  DutyQueueListResult,
  DutyQueueQuery,
  DutyQueueStatusResult,
  VehicleConsultationStatus,
}

/**
 * 会诊列表 · GET /api/v1/consultations（接口文档 3.10）。
 *
 * 支持 scope（承接视角）/ assignmentStatus / status / keyword 等 query 参数，
 * 返回标准分页对象 PageData<ConsultationListItem>。列表不返回 participants / handoffHistory 等明细。
 */
export async function fetchConsultationList(
  query: ConsultationListQuery = { pageNum: 1, pageSize: 20 },
): Promise<PageData<ConsultationListItem>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<ConsultationListItem>>('/v1/consultations', { params: query })
  }
  return mockConsultationList(query)
}

/**
 * 会诊统计 · GET /api/v1/consultations/stats（接口文档 3.10.1）。
 *
 * scope=ALL 统计全部，scope=MINE 只统计当前登录人负责的会诊。
 */
export function fetchConsultationStats(
  scope: 'ALL' | 'MINE' = 'ALL',
): Promise<ConsultationStats> {
  if (!isMockEnabled()) {
    return httpGet<ConsultationStats>('/v1/consultations/stats', { params: { scope } })
  }
  return mockConsultationStats(scope)
}

/**
 * 发起远程会诊 · POST /api/v1/consultations（接口文档 3.1）。
 *
 * 除 source 外全部可选；幂等键 vehicleId + eventId；未指定 targetDoctorId 时进入值班队列待接单。
 * 返回 ConsultationCreateResult（含 assignment 承接块、ownerJoinUrl 一次性入会链接、reused 复用标记）。
 */
export function createConsultation(
  payload: ConsultationCreatePayload,
): Promise<ConsultationCreateResult> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationCreateResult>('/v1/consultations', payload)
  }
  return mockCreateConsultation(payload)
}

/**
 * 救护车一键发起 · POST /api/v1/consultations/quick（01B §3.2.1）。
 *
 * 只传车辆与专家；事件/患者由后端按车辆补全，同车未结束直接复用并返回 ownerJoinUrl。
 */
export function createQuickConsultation(
  payload: ConsultationQuickCreatePayload,
): Promise<ConsultationQuickCreateResult> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationQuickCreateResult>('/v1/consultations/quick', payload)
  }
  return mockCreateQuickConsultation(payload)
}

/**
 * 车辆 / 急救事件已发起的会诊 · 有则直接进入同一条会诊（接口文档 3.1 幂等关联）。
 *
 * 返回旧类型 ConsultationRequest（详情接口 3.2 结构），供 ConsultationCreateView.vue
 * 在车辆发起时判断是否已有进行中会诊并跳转进入。
 */
export function fetchConsultationByVehicle(
  vehicleId: number | null,
  eventId: number | null,
): Promise<ConsultationRequest | null> {
  return mockConsultationByVehicle(vehicleId, eventId)
}

/** 01B §3.3 详情原始响应 → 页面沿用的扁平详情结构（患者字段由 patient 嵌套展开） */
function adaptConsultationDetail(dto: ConsultationDetailDto): ConsultationRequest {
  const status: ConsultationRequest['status'] =
    dto.status === 'WAITING'
      ? 'WAITING_ACCEPT'
      : dto.status === 'ACCEPTED'
        ? 'PENDING'
        : dto.status === 'IN_PROGRESS'
          ? 'ONGOING'
          : dto.status === 'CANCELLED'
            ? 'CANCELED'
            : 'FINISHED'
  return {
    id: Number(dto.id),
    consultationNo: dto.consultNo,
    patientNo: dto.patient?.patientNo ?? '',
    patientName: dto.patient?.name ?? '',
    gender: dto.patient?.gender === 'FEMALE' ? 'female' : 'male',
    age: dto.patient?.age ?? 0,
    organizationName: dto.applicantOrgName ?? '',
    departmentName: dto.applicantDeptName ?? '',
    chiefComplaint: dto.title ?? '',
    applicantName: dto.applicantName ?? '',
    targetHospitalName: dto.targetOrgName ?? '',
    targetDepartmentName: dto.targetDeptName ?? '',
    doctorName: dto.targetDoctorName ?? '',
    note: dto.remark ?? '',
    appointmentTime: '',
    status,
    participants: [],
    createdAt: dto.createdAt,
    startedAt: dto.startedAt ?? null,
    finishedAt: dto.finishedAt ?? null,
    canceledAt: dto.cancelledAt ?? null,
    version: dto.version,
    source: dto.source,
    rtcStatus: dto.rtcStatus === 'CONNECTED' ? 'ONLINE' : 'OFFLINE',
  }
}

/** 会诊详情 · GET /api/v1/consultations/{id}（接口文档 3.3） */
export async function fetchConsultationDetail(
  id: number | string,
): Promise<ConsultationRequest> {
  if (!isMockEnabled()) {
    const dto = await httpGet<ConsultationDetailDto>(`/v1/consultations/${id}`)
    return adaptConsultationDetail(dto)
  }
  return mockConsultationDetail(Number(id))
}

/**
 * 兜底解析乐观锁 version：优先用传入值；缺失时自动拉一次详情补齐。
 * 动作接口（接单/转交/修改等）的请求体必填 version，01C 文档 §四.2 说明列表已补该字段，
 * 但后端版本不一致时仍可能缺失，这里兜底一次详情请求。
 */
async function resolveVersion(
  id: string | number,
  version?: number | null,
): Promise<number> {
  if (typeof version === 'number' && Number.isFinite(version)) {
    return version
  }
  const detail = await fetchConsultationDetail(id)
  return detail.version
}

/**
 * 可呼医生名录 · GET /api/v1/consultations/doctors（接口文档 3.11 / 01B §3.11）。
 *
 * 仅支持文档字段 orgId / deptId / keyword + 分页，返回分页对象。
 */
export function fetchConsultationDoctors(
  query: ConsultationDoctorQuery = {},
): Promise<PageData<ConsultationDoctor>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<ConsultationDoctor>>('/v1/consultations/doctors', { params: query })
  }
  return mockConsultationDoctors(query)
}

/**
 * 3.16 工作区原始响应 → 前端组件期望的 ConsultationWorkspace。
 * 文档返回 consultation / room / participants 等平铺结构，RoomView / RoomPanel
 * 等组件沿用 mock 时期的嵌套结构（detail / room / participants 映射），
 * 这里做一层适配，缺失字段留空（后端未返回 bedNo / visitNo / riskLevel 等演示字段，禁止伪造）。
 */
function adaptWorkspaceDto(dto: ConsultationWorkspaceDto): ConsultationWorkspace {
  const detail = adaptConsultationDetail(dto.consultation)
  const participants = (dto.participants ?? []).map((p) => ({
    id: Number(p.userId ?? p.id ?? 0),
    name: p.name,
    departmentName: p.orgName ?? '',
  }))
  const roomParticipants = (dto.participants ?? []).map((p, i) => ({
    id: Number(p.userId ?? p.id ?? i),
    name: p.name,
    departmentName: p.orgName ?? '',
    online: p.online ?? false,
    speaking: false,
    role: (p.role === 1 ? 'host' : p.role === 2 ? 'initiator' : 'member') as
    | 'host'
    | 'initiator'
    | 'member',
  }))
  const roomMedia = dto.room
  const roomDetail: ConsultationRoomDetail = {
    ...detail,
    bedNo: '',
    visitNo: '',
    admissionDiagnosis: '',
    allergyNote: '',
    riskLevel: 'low',
    keyPoints: '',
    vitals: {
      heartRate: 0,
      systolicPressure: 0,
      diastolicPressure: 0,
      oxygenSaturation: 0,
      respiratoryRate: 0,
      temperature: 0,
      collectedAt: '',
      deviceOnline: false,
    },
    roomParticipants,
    rtcStatus: roomMedia?.rtcStatus === 'CONNECTED' ? 'ONLINE' : 'OFFLINE',
  }
  const opinions = (dto.recentOpinions ?? []).map((o) => ({
    id: Number(o.id),
    consultationId: Number(dto.consultation.id),
    recorderName: o.recorderName,
    authorName: o.recorderName,
    content: o.content,
    recordedAt: o.recordedAt,
    createdAt: o.recordedAt,
  })) as unknown as ConsultationOpinion[]
  const assignment = dto.assignment ?? {
    status: 'PENDING',
    assigneeId: null,
    assigneeName: null,
    queueId: null,
    queueName: null,
    fallbackDoctorId: null,
    fallbackDoctorName: null,
    fallbackDoctorPhone: null,
    assignedAt: null,
    slaDeadline: null,
    waitingSeconds: 0,
    slaStatus: 'NORMAL',
  }
  const permissions = dto.permissions ?? {
    canAccept: false,
    canStart: false,
    canFinish: false,
    canCancel: false,
    canHandover: false,
    canAddParticipant: false,
    canRecordOpinion: false,
  }
  return {
    detail,
    assignment,
    participants,
    opinions,
    room: roomMedia ? roomDetail : null,
    joinUrl: dto.joinUrl ?? '',
    permissions,
  }
}

/** 会诊工作区 · GET /consultations/{id}/workspace（01B §3.16） */
export async function fetchConsultationWorkspace(
  id: number | string,
): Promise<ConsultationWorkspace> {
  if (!isMockEnabled()) {
    const dto = await httpGet<ConsultationWorkspaceDto>(`/v1/consultations/${id}/workspace`)
    return adaptWorkspaceDto(dto)
  }
  return mockConsultationWorkspace(Number(id))
}

/**
 * 前端辅助：表单只有机构/科室名称（没有 ID），先从名录反查 orgId / deptId，
 * 再按文档字段做服务端筛选，避免传文档不支持的 orgName / deptName。
 */
export async function fetchConsultationDoctorsByName(
  orgName?: string,
  deptName?: string,
): Promise<PageData<ConsultationDoctor>> {
  const org = orgName?.trim()
  const dept = deptName?.trim()
  if (!org && !dept) {
    return fetchConsultationDoctors({ pageNum: 1, pageSize: 50 })
  }
  const all = await fetchConsultationDoctors({ pageNum: 1, pageSize: 100 })
  const hit =
    (org && dept
      ? all.list.find(
          (d) => d.orgName?.includes(org) && d.deptName?.includes(dept),
        )
      : undefined) ??
      (org ? all.list.find((d) => d.orgName?.includes(org)) : undefined) ??
      (dept ? all.list.find((d) => d.deptName?.includes(dept)) : undefined)
  if (!hit) {
    return { total: 0, list: [] }
  }
  return fetchConsultationDoctors({
    orgId: hit.orgId,
    deptId: hit.deptId,
    pageNum: 1,
    pageSize: 50,
  })
}

/** 入会链接 · 短时效现签（01B §3.7）；缺省 userId 为当前登录用户（房主） */
export function fetchConsultationJoinUrl(
  id: string | number,
  userId?: string,
): Promise<ConsultationJoinLink> {
  if (!isMockEnabled()) {
    return httpGet<ConsultationJoinLink>(`/v1/consultations/${id}/join-link`, {
      params: userId ? { userId } : {},
    })
  }
  return mockConsultationJoinLink(Number(id), userId)
}

/** 过程意见 · GET /consultations/{id}/opinions（01B §3.9） */
export function fetchConsultationOpinions(
  consultationId: number,
  query: { pageNum?: number; pageSize?: number } = {},
): Promise<PageData<ConsultationOpinion>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<ConsultationOpinion>>(
      `/v1/consultations/${consultationId}/opinions`,
      { params: { pageNum: query.pageNum ?? 1, pageSize: query.pageSize ?? 20 } },
    )
  }
  return mockConsultationOpinions({
    consultationId,
    pageNum: query.pageNum ?? 1,
    pageSize: query.pageSize ?? 20,
  })
}

/** 提交过程意见 · POST /consultations/{id}/opinions（01B §3.9） */
export function submitConsultationOpinion(
  consultationId: number,
  content: string,
): Promise<ConsultationOpinion> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationOpinion>(`/v1/consultations/${consultationId}/opinions`, {
      content,
    })
  }
  return mockSubmitOpinion(consultationId, { content })
}

/** 修改会诊单 · PUT /api/v1/consultations/{id}（01B §3.4，version 必填） */
export async function updateConsultation(
  id: string,
  payload: ConsultationUpdatePayload,
): Promise<void> {
  const version = await resolveVersion(id, payload.version)
  const body = { ...payload, version }
  if (!isMockEnabled()) {
    await httpPut<unknown>(`/v1/consultations/${id}`, body)
    return
  }
  await mockUpdateConsultation(Number(id), body)
}

/** 接单 · POST /api/v1/consultations/{id}/accept（01B §3.5，version 必填） */
export async function acceptConsultation(
  id: string,
  payload: ConsultationAcceptPayload = {},
): Promise<ConsultationActionResult> {
  const version = await resolveVersion(id, payload.version)
  if (!isMockEnabled()) {
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/accept`, {
      version,
      ...(payload.doctorId ? { doctorId: payload.doctorId } : {}),
    })
  }
  return mockAcceptConsultationResult(id, { ...payload, version })
}

/** 开始会诊 · POST /api/v1/consultations/{id}/start（接口文档 3.5） */
export function startConsultation(id: string): Promise<ConsultationActionResult> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/start`, {})
  }
  return mockStartConsultationResult(id)
}

/** 结束会诊 · POST /api/v1/consultations/{id}/finish（接口文档 3.6，conclusion 可选 ≤2000） */
export function finishConsultation(
  id: string,
  conclusion?: string,
): Promise<ConsultationActionResult> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/finish`, {
      ...(conclusion?.trim() ? { conclusion: conclusion.trim() } : {}),
    })
  }
  return mockFinishConsultationResult(id)
}

/** 取消会诊 · POST /api/v1/consultations/{id}/cancel（接口文档 3.7） */
export function cancelConsultation(id: string): Promise<ConsultationActionResult> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/cancel`, {})
  }
  return mockCancelConsultationResult(id)
}

/** 参与人列表 · GET /api/v1/consultations/{id}/participants（01B §3.8） */
export function fetchConsultationParticipants(
  id: number,
  query: ConsultationParticipantQuery = {},
): Promise<PageData<ConsultationParticipantItem>> {
  if (!isMockEnabled()) {
    return httpGet<PageData<ConsultationParticipantItem>>(
      `/v1/consultations/${id}/participants`,
      { params: query },
    )
  }
  return mockConsultationParticipants(id, query)
}

/** 追加参与人 · POST /api/v1/consultations/{id}/participants（01B §3.8） */
export function addConsultationParticipant(
  id: number,
  payload: ConsultationAddParticipantPayload,
): Promise<ConsultationParticipantItem> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationParticipantItem>(`/v1/consultations/${id}/participants`, payload)
  }
  return mockAddParticipantItem(id, payload)
}

/** 转交记录 · GET /api/v1/consultations/{id}/handovers（01B §3.13） */
export function fetchConsultationHandovers(id: number): Promise<ConsultationHandoversResult> {
  if (!isMockEnabled()) {
    return httpGet<ConsultationHandoversResult>(`/v1/consultations/${id}/handovers`, {
      params: { pageNum: 1, pageSize: 20 },
    })
  }
  return mockConsultationHandovers(id)
}

/** 值班队列查询 · GET /api/v1/duty-queues（01B §3.15） */
export function fetchDutyQueues(query: DutyQueueQuery = {}): Promise<DutyQueueListResult> {
  if (!isMockEnabled()) {
    return httpGet<DutyQueueListResult>('/v1/duty-queues', { params: query })
  }
  return mockDutyQueues(query)
}

/** 新增值班队列 · POST /api/v1/duty-queues（01B §3.15） */
export function createDutyQueue(payload: DutyQueueCreatePayload): Promise<DutyQueueCreateResult> {
  if (!isMockEnabled()) {
    return httpPost<DutyQueueCreateResult>('/v1/duty-queues', payload)
  }
  return mockCreateDutyQueue(payload)
}

/** 修改值班队列 · PUT /api/v1/duty-queues/{id}（01B §3.15） */
export function updateDutyQueue(
  id: string,
  payload: DutyQueueCreatePayload,
): Promise<DutyQueueCreateResult> {
  if (!isMockEnabled()) {
    return httpPut<DutyQueueCreateResult>(`/v1/duty-queues/${id}`, payload)
  }
  return mockUpdateDutyQueue(id, payload)
}

/** 启停值班队列 · PUT /api/v1/duty-queues/{id}/status（01B §3.15） */
export function updateDutyQueueStatus(
  id: string,
  enabled: boolean,
): Promise<DutyQueueStatusResult> {
  if (!isMockEnabled()) {
    return httpPut<DutyQueueStatusResult>(`/v1/duty-queues/${id}/status`, { enabled })
  }
  return mockUpdateDutyQueueStatus(id, enabled)
}

/** 车辆会诊状态 · GET /api/v1/vehicles/{vehicleId}/consultation-status（01B §3.12） */
export function fetchVehicleConsultationStatus(
  vehicleId: string,
): Promise<VehicleConsultationStatus> {
  if (!isMockEnabled()) {
    return httpGet<VehicleConsultationStatus>(`/v1/vehicles/${vehicleId}/consultation-status`)
  }
  return mockVehicleConsultationStatus(vehicleId)
}

/** 发起转交 · POST /api/v1/consultations/{id}/handover（01B §3.13，version 必填） */
export async function createConsultationHandover(
  id: string,
  payload: ConsultationHandoverPayload,
): Promise<ConsultationActionResult> {
  const version = await resolveVersion(id, payload.version)
  const body = { ...payload, version }
  if (!isMockEnabled()) {
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/handover`, body)
  }
  return mockCreateHandoverResult(id, body)
}

/** 真实后端 accept / reject 必须传 handoverId；列表不返回转交块，这里按待确认记录现取 */
async function resolvePendingHandoverId(id: string): Promise<string> {
  const result = await fetchConsultationHandovers(Number(id))
  const pending = result.list.find((row) => row.status === 'PENDING')
  if (!pending) {
    throw new Error('当前没有待确认的转交记录')
  }
  return pending.id
}

/** 接受转交 · POST /api/v1/consultations/{id}/handover/accept（01B §3.13） */
export async function acceptConsultationHandover(
  id: string,
  payload: ConsultationHandoverDecisionPayload = {},
): Promise<ConsultationActionResult> {
  const version = await resolveVersion(id, payload.version)
  if (!isMockEnabled()) {
    const handoverId = payload.handoverId ?? (await resolvePendingHandoverId(id))
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/handover/accept`, {
      handoverId,
      version,
    })
  }
  return mockAcceptHandoverResult(id, { ...payload, version })
}

/** 拒绝转交 · POST /api/v1/consultations/{id}/handover/reject（01B §3.13） */
export async function rejectConsultationHandover(
  id: string,
  payload: ConsultationHandoverDecisionPayload,
): Promise<ConsultationActionResult> {
  const version = await resolveVersion(id, payload.version)
  if (!isMockEnabled()) {
    const handoverId = payload.handoverId ?? (await resolvePendingHandoverId(id))
    return httpPost<ConsultationActionResult>(`/v1/consultations/${id}/handover/reject`, {
      handoverId,
      reason: payload.reason ?? '',
      version,
    })
  }
  return mockRejectHandoverResult(id, { ...payload, version })
}

/** 请求协调 · POST /api/v1/consultations/{id}/coordination（接口文档 3.15） */
export function requestConsultationCoordination(
  id: string,
  payload: ConsultationCoordinationPayload = {},
): Promise<ConsultationCoordinationResult> {
  if (!isMockEnabled()) {
    return httpPost<ConsultationCoordinationResult>(`/v1/consultations/${id}/coordination`, payload)
  }
  return mockRequestCoordination(id, payload)
}
