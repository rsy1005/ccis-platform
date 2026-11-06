import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type { PageQuery } from '@/shared/types/page-result'

/** 会诊状态：使用后端英文码，展示层映射中文。 */
export type ConsultationStatus = 'PENDING' | 'WAITING_ACCEPT' | 'ONGOING' | 'FINISHED' | 'CANCELED'

/** 会诊业务分类：远程会诊 / 远程监护（基层监护视频会话）。 */
export type ConsultationBizCategory = 'CONSULT' | 'MONITOR'

/** 会诊来源。 */
export type ConsultationSource = 'GRASSROOTS' | 'HOSPITAL'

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

/** 过程意见（GET /consultations/{id}/opinions 列表项） */
export interface ConsultationOpinion {
  id: number
  consultationId: number
  authorName: string
  content: string
  createdAt: string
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

/** 会诊房间详情：会诊单 + 患者临床信息 + 实时监护 + 参会状态 */
export interface ConsultationRoomDetail extends ConsultationRequest {
  bedNo: string
  visitNo: string
  admissionDiagnosis: string
  allergyNote: string
  riskLevel: 'high' | 'medium' | 'low'
  keyPoints: string
  vitals: ConsultationRoomVitals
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
 *
 * 以下带 `?` 的可选字段**不在接口文档 4.3.1 里**，是前端列表页实际展示需要的业务字段，
 * mock 演示数据会兜底填充；真实后端若不返回这些字段，列表卡片区会降级显示。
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
  source?: ConsultationSource
  /** 患者 ID */
  patientId: string
  /** 患者姓名 */
  patientName: string
  /** 申请机构名称 */
  applicantOrgName: string
  /** 接收机构名称 */
  targetOrgName: string
  /** 接收科室名称 */
  targetDeptName: string
  /** 媒体模式 */
  mediaMode?: 'RTC' | 'PLACEHOLDER'
  /** 音视频同步状态：0 待同步 / 1 已同步 / 2 待重试 */
  rtcSyncStatus?: 0 | 1 | 2
  /** 房间状态（客户端 RTC 维度） */
  rtcStatus?: 'NOT_CONNECTED' | 'WAITING' | 'CONNECTED' | 'CLOSED'
  /** 外部房间状态 */
  roomStatus?: 'CREATED' | 'ACTIVE' | 'CLOSED' | 'FAILED'
  /** 承接块（核心） */
  assignment: ConsultationAssignment
  /** 行级冗余：已等待秒数 */
  waitingSeconds: number
  /** 行级冗余：SLA 时限状态 */
  slaStatus: ConsultationSlaStatus
  /** 创建时间 */
  createdAt: string

  // —— 以下字段不在文档 4.3.1 里，前端展示需要，mock 兜底填充 ——

  /** 患者编号（列表卡片区显示） */
  patientNo?: string
  /** 性别（列表卡片区显示） */
  gender?: 'male' | 'female'
  /** 年龄（列表卡片区显示） */
  age?: number
  /** 紧急度（列表卡片区标签） */
  urgencyLevel?: UrgencyLevel
  /** 申请医生（列表卡片区显示） */
  applicantName?: string
  /** 指定会诊医生（列表卡片区显示） */
  doctorName?: string
  /** 参与人数量（列表卡片区显示，仅 count，完整列表请查详情接口） */
  participantCount?: number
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
