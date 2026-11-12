import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type { PageQuery } from '@/shared/types/page-result'

/** 会诊状态：使用后端英文码，展示层映射中文。 */
export type ConsultationStatus = 'PENDING' | 'WAITING_ACCEPT' | 'ONGOING' | 'FINISHED' | 'CANCELED'

/** 会诊业务分类：远程会诊 / 远程监护（基层监护视频会话）。 */
export type ConsultationBizCategory = 'CONSULT' | 'MONITOR'

/** 会诊来源（01B 接口文档 §2.3 枚举）。 */
export type ConsultationSource = 'AMBULANCE' | 'GRASSROOTS' | 'HOSPITAL' | 'EMERGENCY'

/** 紧急度档位 */
export type UrgencyLevel = 'critical' | 'high' | 'normal'

/** 值班承接队列 · 单条转交/接单历史 */
export interface ConsultationHandoffRecord {
  /** 动作：accept=接单 / handoff_out=转交 / handoff_in=接受转交 / decline=无法承接 */
  action: 'accept' | 'handoff_out' | 'handoff_in' | 'decline'
  /** 操作人姓名 */
  operatorName: string
  /** 目标人（handoff_out 时填） */
  targetName?: string
  /** 原因（handoff / decline 时必填） */
  reason?: string
  /** 时间 */
  createdAt: string
}

/** 会诊状态动作 */
export type ConsultationAction = 'start' | 'finish' | 'cancel' | 'accept' | 'handoff' | 'decline'

/** 会诊参与人 */
export interface ConsultationParticipant {
  id: number
  name: string
  departmentName: string
}

/** 会诊详情（GET /consultations/{id} 返回结构） */
export interface ConsultationRequest {
  id: number
  /** 会诊编号 */
  consultationNo: string
  patientNo: string
  patientName: string
  gender: Gender
  age: number
  /** 发起机构 / 科室 */
  organizationName: string
  departmentName: string
  chiefComplaint: string
  /** 申请人 */
  applicantName: string
  targetHospitalName: string
  targetDepartmentName: string
  /** 指定医生 */
  doctorName: string
  note: string
  /** 预约时间（ISO 字符串，空字符串表示立即会诊） */
  appointmentTime: string
  status: ConsultationStatus
  participants: ConsultationParticipant[]
  createdAt: string
  startedAt: string | null
  finishedAt: string | null
  canceledAt: string | null
  /** 乐观锁版本号 */
  version: number
  /** 业务分类，默认 CONSULT */
  bizCategory?: ConsultationBizCategory
  /** 会诊来源 */
  source?: ConsultationSource
  /** 视频会话房间名称（MONITOR 场景） */
  roomName?: string
  /** 远程视频地址（播放时由入会链接接口现签） */
  remoteUrl?: string
  /** 视频会话在线状态 */
  rtcStatus?: 'ONLINE' | 'OFFLINE'

  // —— 以下为值班承接队列扩展字段（规格 11） ——
  /** 紧急度：critical=红/ high=橙/ normal=蓝 */
  urgencyLevel?: UrgencyLevel
  /** 当前接单医生（WAITING_ACCEPT 时为 undefined，接单后写入） */
  acceptedBy?: string
  /** 接单时间 */
  acceptedAt?: string
  /** 已等待秒数（服务端动态计算，前端展示用） */
  waitingSeconds?: number
  /** 值班队列名称（系统自动路由到哪个科室的值班队列） */
  assignedQueue?: string
  /** 兜底联系人（超时没人接时显示给谁打电话） */
  queueContact?: string
  /** 兜底联系人电话 */
  queuePhone?: string
  /** 值班承接历史（接单 / 转交 / 接受 / 无法承接 的完整记录） */
  handoffHistory?: ConsultationHandoffRecord[]
}

/** 发起 / 编辑会诊表单 */
export interface ConsultationForm {
  patientName: string
  patientNo: string
  gender: Gender
  age: number | undefined
  chiefComplaint: string
  organizationName: string
  departmentName: string
  targetHospitalName: string
  targetDepartmentName: string
  doctorName: string
  note: string
  appointmentTime: string
}

/** 过程意见（GET /consultations/{id}/opinions 列表项，01B §3.9） */
export interface ConsultationOpinion {
  id: number
  consultationId: number
  content: string
  /** 语音地址，无语音为 null */
  voiceUrl?: string | null
  /** 记录人 ID（后端取当前登录用户，前端不回传） */
  recorderId?: string | null
  /** 记录人姓名（01B 字段口径） */
  recorderName: string
  /** 记录时间（01B 字段口径） */
  recordedAt: string
}

/** 会诊素材（GET /consultations/{id}/materials 列表项） */
export interface ConsultationMaterial {
  id: number
  consultationId: number
  fileName: string
  fileType: string
  fileSize: number
  category: string
  uploadedAt: string
  uploadedBy: string
}

/** 新增会诊素材表单 */
export interface ConsultationMaterialForm {
  fileName: string
  category: string
  fileSize: number
}

/** 过程意见查询参数 */
export interface ConsultationOpinionQuery extends PageQuery {
  consultationId: number
}

/** 追加参与人请求体 */
export interface ConsultationParticipantsPayload {
  participantNames: string[]
}

/** 会诊房间实时监护数据（演示） */
export interface ConsultationRoomVitals {
  heartRate: number
  systolicPressure: number
  diastolicPressure: number
  oxygenSaturation: number
  respiratoryRate: number
  temperature: number
  collectedAt: string
  deviceOnline: boolean
}

/** 会诊房间参会人（含在线 / 发言 / 角色状态） */
export interface ConsultationRoomParticipant extends ConsultationParticipant {
  online: boolean
  speaking: boolean
  role: 'host' | 'initiator' | 'member'
}

/**
 * 会诊房间详情：会诊单 + 患者临床信息 + 实时监护 + 参会状态。
 *
 * 患者面板与体征由会诊室提供，主系统只读回显；无数据源时字段为 null，
 * 页面统一展示「—」，禁止用 0 值或默认风险等级冒充真实体征（01B §4.7）。
 */
export interface ConsultationRoomDetail extends ConsultationRequest {
  bedNo: string | null
  visitNo: string | null
  admissionDiagnosis: string | null
  allergyNote: string | null
  riskLevel: 'high' | 'medium' | 'low' | null
  keyPoints: string | null
  vitals: ConsultationRoomVitals | null
  roomParticipants: ConsultationRoomParticipant[]
}

/** 统一会诊工作区视图：远程会诊（数字 id）与基层会诊（字符串 id）共用同一展示结构 */
export type ConsultationRoomView = Omit<ConsultationRoomDetail, 'id'> & {
  id: number | string
}

// —— 以下为 4.3.1 会诊列表接口专用类型（列表不返回明细） ——

/** 4.3.1 列表项的会诊状态（接口文档枚举，与详情接口枚举并存） */
export type ConsultationListItemStatus =
  | 'WAITING'
  | 'ACCEPTED'
  | 'IN_PROGRESS'
  | 'FINISHED'
  | 'CANCELLED'

/** 4.3.1 承接状态 */
export type ConsultationAssignmentStatus = 'PENDING' | 'ACCEPTED' | 'TRANSFERRING'

/** 4.3.1 SLA 时限状态（服务端查询时实时计算） */
export type ConsultationSlaStatus = 'NORMAL' | 'WARNING' | 'OVERDUE'

/** 4.3.1 承接块（文档字段 assignment） */
export interface ConsultationAssignment {
  /** 承接状态 */
  status: ConsultationAssignmentStatus
  /** 当前负责人 ID，未接单为 null */
  assigneeId: string | null
  /** 当前负责人姓名，未接单为 null */
  assigneeName: string | null
  /** 所属值班队列 ID */
  queueId: string | null
  /** 值班队列名称 */
  queueName: string | null
  /** 兜底值班医生 ID */
  fallbackDoctorId: string | null
  /** 兜底值班医生姓名 */
  fallbackDoctorName: string | null
  /** 兜底值班医生电话（脱敏） */
  fallbackDoctorPhone: string | null
  /** 接单时间，未接单为 null */
  assignedAt: string | null
  /** 应接单截止时间 */
  slaDeadline: string | null
  /** 已等待秒数 */
  waitingSeconds: number
  /** SLA 时限状态 */
  slaStatus: ConsultationSlaStatus
}

/**
 * 4.3.1 会诊单列表项（GET /api/v1/consultations）。
 *
 * 文档约束：**列表不返回意见/参与人/素材明细**，仅返回摘要字段 + 承接块 + 媒体/房间状态。
 * 详情请使用 ConsultationRequest（GET /consultations/{id}）。
 */
export interface ConsultationListItem {
  id: number | string
  /** 会诊编号（接口文档叫 consultNo，列表展示用） */
  consultNo: string
  /** 会诊标题（主诉摘要） */
  title: string
  /** 会诊状态（文档枚举） */
  status: ConsultationListItemStatus
  /** 来源（文档枚举） */
  source: ConsultationSource
  /** 患者 ID */
  patientId: string | null
  /** 患者编号（01B 列表必返；临时身份可能为 null） */
  patientNo: string | null
  /** 患者姓名（救护车未建档时可为 null） */
  patientName: string | null
  /** 性别（01B 枚举大写 MALE / FEMALE；未建档时可为 null） */
  gender: 'MALE' | 'FEMALE' | null
  /** 年龄（未建档时可为 null） */
  age: number | null
  /** 申请人姓名 */
  applicantName: string
  /** 指定会诊医生，未指定为 null（01B 列表字段 targetDoctorName） */
  targetDoctorName: string | null
  /** 申请机构名称 */
  applicantOrgName: string
  /** 接收机构名称 */
  targetOrgName: string
  /** 接收科室名称 */
  targetDeptName: string
  /** 媒体模式 */
  mediaMode: 'RTC' | 'PLACEHOLDER'
  /** 音视频同步状态：0 待同步 / 1 已同步 / 2 待重试 */
  rtcSyncStatus: 0 | 1 | 2
  /** 房间状态（客户端 RTC 维度） */
  rtcStatus: 'NOT_CONNECTED' | 'WAITING' | 'CONNECTED' | 'CLOSED'
  /** 外部房间状态 */
  roomStatus: 'CREATED' | 'ACTIVE' | 'CLOSED' | 'FAILED'
  /** 承接块（核心） */
  assignment: ConsultationAssignment
  /** 行级冗余：已等待秒数 */
  waitingSeconds: number
  /** 行级冗余：SLA 时限状态 */
  slaStatus: ConsultationSlaStatus
  /** 创建时间 */
  createdAt: string
  /** 乐观锁版本号（动作接口回传） */
  version: number
}

/** 4.3.1 会诊列表查询参数（接口文档 4.3.1） */
export interface ConsultationListQuery extends PageQuery {
  /** 承接视角：PENDING 待接单（默认） / MINE 我的会诊 / ALL 全部会诊 */
  scope?: 'PENDING' | 'MINE' | 'ALL'
  /** 承接状态筛选 */
  assignmentStatus?: ConsultationAssignmentStatus
  /** 会诊状态筛选 */
  status?: ConsultationListItemStatus
  /** 来源筛选 */
  source?: ConsultationSource
  /** 关键字（标题/会诊编号/主诉） */
  keyword?: string
  /** 医院/机构 ID */
  hospitalId?: string
  /** 科室 ID */
  deptId?: string
  /** 患者 ID */
  patientId?: string
  /** 值班队列 ID */
  queueId?: string
  /** true 仅返回已超时未接单的申请 */
  waitingOver?: boolean
}

// —— 以下为 4.3.2 发起远程会诊接口专用类型 ——

/** 4.3.2 会诊来源（接口文档枚举，比旧 ConsultationSource 多 AMBULANCE / EMERGENCY） */
export type ConsultationCreateSource = 'AMBULANCE' | 'GRASSROOTS' | 'HOSPITAL' | 'EMERGENCY'

/**
 * 4.3.2 发起远程会诊请求体（POST /api/v1/consultations）。
 *
 * 除 `source` 外全部可选；`applicantOrgId` / `applicantDeptId` / `applicantId`
 * 一律由后端取当前登录用户，不接受前端传入。
 */
export interface ConsultationCreatePayload {
  /** 会诊来源（唯一必填） */
  source: ConsultationCreateSource
  /** 患者 ID，可在申请时临时建档；临时身份也允许发起 */
  patientId?: string
  /** 关联急救事件 ID */
  eventId?: string
  /** 发起时所在救护车 ID，车上发起必填；与 eventId 组成幂等键 */
  vehicleId?: string
  /** 会诊标题，为空时按「{来源}-{患者姓名或临时编号}」自动生成 */
  title?: string
  /** 目标医院 ID，为空时取当前机构 */
  targetOrgId?: string
  /** 目标科室 ID，为空时按机构默认接诊科室或值班队列解析 */
  targetDeptId?: string
  /** 指定医生 ID；为空时进入值班队列待接单 */
  targetDoctorId?: string
  /** 备注 */
  remark?: string
  /** 演练环境标识，mock 层用 */
  originVehicleId?: number | null
  originEventId?: number | null
}

/** 4.3.2 发起远程会诊响应。 */
export interface ConsultationCreateResult {
  /** 会诊单 ID（字符串） */
  id: string
  /** 会诊编号 */
  consultNo: string
  /** 会诊标题 */
  title: string
  /** 会诊状态，新建返回 WAITING */
  status: ConsultationListItemStatus
  /** 来源 */
  source: ConsultationCreateSource
  /** 患者 ID */
  patientId: string | null
  /** 关联急救事件 ID */
  eventId: string | null
  /** 目标医院 ID */
  targetOrgId: string | null
  /** 目标科室 ID */
  targetDeptId: string | null
  /** 指定医生 ID */
  targetDoctorId: string | null
  /** 媒体模式 */
  mediaMode: 'RTC' | 'PLACEHOLDER'
  /** 音视频同步状态 */
  rtcSyncStatus: 0 | 1 | 2
  /** 房间 RTC 状态 */
  rtcStatus?: 'NOT_CONNECTED' | 'WAITING' | 'CONNECTED' | 'CLOSED'
  /** 外部会话 ID */
  rtcSessionId?: string | null
  /** 外部房间 ID */
  roomId?: string | null
  /** 外部房间状态 */
  roomStatus?: 'CREATED' | 'ACTIVE' | 'CLOSED' | 'FAILED'
  /** 房主一次性入会链接（60 秒有效） */
  ownerJoinUrl?: string
  /** 承接块 */
  assignment: ConsultationAssignment
  /** 是否复用了同车同事件的进行中会诊 */
  reused: boolean
  /** 乐观锁版本号 */
  version: number
  /** 创建时间 */
  createdAt: string
}

// —— 以下为 01B §3.2.1 救护车一键发起接口专用类型 ——

/**
 * 救护车一键发起请求体（POST /api/v1/consultations/quick）。
 *
 * 只上报车辆与专家：source 固定 AMBULANCE，事件/患者由后端按车辆补全。
 */
export interface ConsultationQuickCreatePayload {
  /** 车辆 ID */
  vehicleId: string
  /** 会诊专家用户 ID */
  targetDoctorId: string
}

/** 救护车一键发起响应：标准发起响应 + 车辆与目标名称。 */
export interface ConsultationQuickCreateResult extends ConsultationCreateResult {
  /** 车辆 ID */
  vehicleId: string
  /** 车牌/车辆编号 */
  vehicleCode: string
  /** 患者姓名，未录入时为 null */
  patientName: string | null
  /** 目标医院名称 */
  targetOrgName: string | null
  /** 目标科室名称 */
  targetDeptName: string | null
  /** 会诊专家姓名 */
  targetDoctorName: string | null
}

// —— 以下为 4.3.3 会诊单详情 / 4.3.4 修改会诊单专用类型 ——

/** 3.3 会诊单详情原始响应（01B 文档口径：患者为嵌套 patient 结构） */
export interface ConsultationDetailDto {
  id: string
  consultNo: string
  title: string
  status: ConsultationListItemStatus
  source: ConsultationCreateSource
  patient: {
    id: string | null
    patientNo: string
    name: string
    gender: 'MALE' | 'FEMALE'
    age: number
    stage?: string
    patientType?: 'FORMAL' | 'TEMP'
    identityStatus?: string
  } | null
  applicantOrgId?: string | null
  applicantOrgName?: string | null
  applicantDeptName?: string | null
  applicantName?: string | null
  targetOrgId?: string | null
  targetOrgName?: string | null
  targetDeptId?: string | null
  targetDeptName?: string | null
  targetDoctorId?: string | null
  targetDoctorName?: string | null
  remark?: string | null
  mediaMode?: 'RTC' | 'PLACEHOLDER'
  rtcSyncStatus?: 0 | 1 | 2
  rtcStatus?: 'NOT_CONNECTED' | 'WAITING' | 'CONNECTED' | 'CLOSED'
  roomStatus?: 'CREATED' | 'ACTIVE' | 'CLOSED' | 'FAILED'
  rtcSessionId?: string | null
  roomId?: string | null
  rtcUrl?: string | null
  assignment?: ConsultationAssignment
  conclusion?: string | null
  startedAt?: string | null
  finishedAt?: string | null
  cancelledAt?: string | null
  version: number
  createdAt: string
  updatedAt?: string
}

/** 3.4 修改会诊单请求体（version 必填；机构/科室/医生均按 ID 传） */
export interface ConsultationUpdatePayload {
  /** 目标医院 ID（优先于 targetOrgId） */
  targetHospitalId?: string
  /** 目标机构 ID */
  targetOrgId?: string
  /** 目标科室 ID */
  targetDeptId?: string
  /** 指定医生 ID */
  targetDoctorId?: string
  /** 会诊标题 */
  title?: string
  /** 备注 ≤1000 字 */
  remark?: string
  /** 乐观锁版本号（必填） */
  version: number
}

// —— 以下为 4.3.19 可呼医生名录接口专用类型 ——

/** 4.3.19 可呼医生对象 */
export interface ConsultationDoctor {
  /** 医生用户 ID */
  userId: string
  /** 姓名 */
  name: string
  /** 职称 */
  jobTitle?: string
  /** 所属机构 ID */
  orgId?: string
  /** 所属机构名称 */
  orgName?: string
  /** 所属科室 ID */
  deptId?: string
  /** 所属科室名称 */
  deptName?: string
  /** 是否在线可呼入 */
  online?: boolean
}

/**
 * 4.3.19 可呼医生名录查询参数（仅文档字段）。
 */
export interface ConsultationDoctorQuery {
  /** 机构 ID */
  orgId?: string
  /** 科室 ID */
  deptId?: string
  /** 医生姓名关键字（模糊匹配） */
  keyword?: string
  /** 页码，默认 1 */
  pageNum?: number
  /** 每页条数，默认 20 */
  pageSize?: number
}

/** 工作区权限（01B §3.16，后端实际只返回这四个字段） */
export interface ConsultationWorkspacePermissions {
  canAccept: boolean
  canStart: boolean
  canFinish: boolean
  canHandover: boolean
}

/** 会诊工作区 · GET /consultations/{id}/workspace（前端组件期望结构，由 adaptWorkspaceDto 从 3.16 适配而来） */
export interface ConsultationWorkspace {
  detail: ConsultationRequest
  assignment: ConsultationAssignment
  participants: ConsultationParticipant[]
  opinions: ConsultationOpinion[]
  room: ConsultationRoomDetail | null
  joinUrl: string
  permissions: ConsultationWorkspacePermissions
}

/** 3.16 工作区原始响应（01B 文档口径），由后端直接返回 */
export interface ConsultationWorkspaceDto {
  consultation: ConsultationDetailDto
  assignment?: ConsultationAssignment
  participants?: Array<{
    id?: string
    consultationId?: string
    userId: string | null
    name: string
    orgName?: string | null
    role: number
    roleName?: string
    joinAt?: string | null
    leaveAt?: string | null
    online?: boolean
    source?: 'LOCAL' | 'EXTERNAL'
  }>
  recentOpinions?: Array<{
    id: string | number
    content: string
    recorderName: string
    recordedAt: string
  }>
  materials?: unknown[]
  room?: {
    mediaMode?: 'RTC' | 'PLACEHOLDER'
    rtcStatus?: 'NOT_CONNECTED' | 'WAITING' | 'CONNECTED' | 'CLOSED'
    roomStatus?: 'CREATED' | 'ACTIVE' | 'CLOSED' | 'FAILED'
  } | null
  joinUrl?: string | null
  permissions?: ConsultationWorkspacePermissions
}

/** 入会链接 · GET /consultations/{id}/join-link（01B §3.7） */
export interface ConsultationJoinLink {
  /** 会诊单 ID（字符串） */
  consultationId: string
  /** 短时效入会链接 */
  joinUrl: string
  /** 失效时间 */
  expireAt: string
  /** 入会角色：房主 / 受邀人 */
  role: 'OWNER' | 'GUEST'
  /** 房间 RTC 状态 */
  rtcStatus: 'NOT_CONNECTED' | 'WAITING' | 'CONNECTED' | 'CLOSED'
}

/** 参与人列表项 · GET /consultations/{id}/participants（01B §3.8） */
export interface ConsultationParticipantItem {
  id: string
  consultationId: string
  userId: string | null
  name: string
  orgName: string | null
  role: number
  roleName: string
  joinAt: string | null
  leaveAt: string | null
  online: boolean
  source: 'LOCAL' | 'EXTERNAL'
  phone: string | null
  createdAt: string
}

/** 参与人列表查询 */
export interface ConsultationParticipantQuery {
  pageNum?: number
  pageSize?: number
}

/** 追加参与人 · POST /consultations/{id}/participants（01B §3.8） */
export interface ConsultationAddParticipantPayload {
  name: string
  userId?: string
  phone?: string
}

/** 转交记录项（01B §3.13） */
export interface ConsultationHandoverRecordItem {
  id: string
  status: 'PENDING' | 'ACCEPTED' | 'REJECTED' | 'EXPIRED'
  fromDoctorId: string | null
  fromDoctorName: string | null
  toDoctorId: string | null
  toDoctorName: string | null
  toQueueId: string | null
  toQueueName: string | null
  reason: string | null
  rejectReason: string | null
  createdBy: string | null
  createdByName: string | null
  createdAt: string
  handledAt: string | null
  expiresAt: string | null
}

/** 转交记录 · GET /consultations/{id}/handovers（01B §3.13） */
export interface ConsultationHandoversResult {
  total: number
  truncated: boolean
  list: ConsultationHandoverRecordItem[]
}

/** 值班队列当班人员（01B §3.15） */
export interface DutyQueueOnDutyUser {
  userId: string
  name: string
  phone: string
  shiftType: string
}

/** 值班队列兜底医生 */
export interface DutyQueueFallbackDoctor {
  doctorId: string
  name: string
  phone: string
}

/** 值班队列 · GET /duty-queues（01B §3.15） */
export interface ConsultationDutyQueue {
  id: string
  name: string
  orgId: string
  orgName: string
  deptId: string
  deptName: string
  source: string
  confirmLimitMinutes: number
  onDuty: DutyQueueOnDutyUser[]
  fallbackDoctor: DutyQueueFallbackDoctor | null
  adminUserIds: string[]
  enabled: boolean
}

/** 值班队列查询参数 */
export interface DutyQueueQuery {
  orgId?: string
  deptId?: string
  /** YYYY-MM-DD HH:mm:ss，不传取当前时间 */
  at?: string
  enabledOnly?: boolean
}

/** 值班队列列表 */
export interface DutyQueueListResult {
  total: number
  list: ConsultationDutyQueue[]
}

/** 新增值班队列班次 */
export interface DutyQueueShiftPayload {
  shiftType: string
  startAt: string
  endAt: string
  userIds: string[]
}

/** 新增值班队列 · POST /duty-queues（01B §3.15） */
export interface DutyQueueCreatePayload {
  name: string
  orgId: string
  deptId?: string
  source?: string
  confirmLimitMinutes?: number
  fallbackDoctorId?: string
  adminUserIds?: string[]
  shifts?: DutyQueueShiftPayload[]
}

/** 新增值班队列响应 */
export interface DutyQueueCreateResult {
  id: string
  name: string
  confirmLimitMinutes: number
  shiftCount: number
  enabled: boolean
  createdAt: string
}

/** 修改值班队列 · PUT /duty-queues/{id}（01B §3.15） */
export type DutyQueueUpdatePayload = DutyQueueCreatePayload

/** 启停值班队列请求 · PUT /duty-queues/{id}/status（01B §3.15） */
export interface DutyQueueStatusPayload {
  enabled: boolean
}

/** 启停值班队列响应 */
export interface DutyQueueStatusResult {
  id: string
  enabled: boolean
  updatedAt: string
}

/** 车辆会诊状态 · GET /vehicles/{vehicleId}/consultation-status（01B §3.12） */
export interface VehicleConsultationParticipant {
  userId: string
  name: string
  role: number
  roleName: string
  online: boolean
}

/** 车辆会诊状态 */
export interface VehicleConsultationStatus {
  vehicleId: string
  vehicleCode: string | null
  consultationId: string | null
  consultNo: string | null
  mediaMode: 'RTC' | 'PLACEHOLDER' | null
  rtcStatus: 'CONNECTED' | 'NOT_CONNECTED'
  participants: VehicleConsultationParticipant[]
}

// —— 以下为 01B 会诊动作 / 统计 / 协调接口专用类型 ——

/** 接单请求体 · POST /consultations/{id}/accept */
export interface ConsultationAcceptPayload {
  /** 乐观锁版本号 */
  version?: number
  /** 指定承接医生 ID，为空取当前登录人 */
  doctorId?: string
}

/** 转交请求体 · POST /consultations/{id}/handover */
export interface ConsultationHandoverPayload {
  /** 接收医生 ID，与 targetQueueId 二选一 */
  targetDoctorId?: string
  /** 接收值班队列 ID，与 targetDoctorId 二选一 */
  targetQueueId?: string
  /** 转交原因（≤200 字） */
  reason: string
  /** 乐观锁版本号 */
  version: number
}

/** 转交接收 / 拒绝请求体 · /handover/accept | /handover/reject */
export interface ConsultationHandoverDecisionPayload {
  /** 转交记录 ID；真实后端必填，缺省时由 api 层从待确认记录中解析 */
  handoverId?: string
  /** 乐观锁版本号 */
  version?: number
  /** 拒绝原因（reject 必填，≤200 字） */
  reason?: string
}

/** 会诊动作响应（01B 动作接口统一返回） */
export interface ConsultationActionResult {
  id: string
  status: ConsultationListItemStatus
  assignmentStatus: ConsultationAssignmentStatus
  version: number
  /** 开始时间（start） */
  startedAt?: string | null
  /** 结束时间（finish） */
  finishedAt?: string | null
  /** 取消时间（cancel） */
  canceledAt?: string | null
}

/** 会诊统计 · GET /consultations/stats（scope=ALL|MINE） */
export interface ConsultationStats {
  total: number
  waitingCount: number
  acceptedCount: number
  inProgressCount: number
  finishedCount: number
  cancelledCount: number
  /** 承接维度统计 */
  assignment: {
    pendingCount: number
    acceptedCount: number
    transferringCount: number
  }
  /** 缓存时间 */
  cachedAt?: string
}

/** 协调请求体 · POST /consultations/{id}/coordination（本期文档未提供实现） */
export interface ConsultationCoordinationPayload {
  /** 协调说明（≤200 字） */
  remark?: string
}

/** 协调结果 */
export interface ConsultationCoordinationResult {
  id: string
  consultationId: string
  status: 'SENT' | 'PARTIAL' | 'FAILED'
  notifiedCount: number
  notifiedRoles: string[]
  createdAt: string
}
