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
