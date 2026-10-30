import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type { PageQuery } from '@/shared/types/page-result'

/** 会诊状态：使用后端英文码，展示层映射中文。 */
export type ConsultationStatus = 'PENDING' | 'ONGOING' | 'FINISHED' | 'CANCELED'

/** 会诊业务分类：远程会诊 / 远程监护（基层监护视频会话）。 */
export type ConsultationBizCategory = 'CONSULT' | 'MONITOR'

/** 会诊来源。 */
export type ConsultationSource = 'GRASSROOTS' | 'HOSPITAL'

/** 会诊状态动作 */
export type ConsultationAction = 'start' | 'finish' | 'cancel'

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
