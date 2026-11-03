import type {
  DutyShift,
  Gender,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'

/** 机构层级 */
export type OrgLevel = 'village' | 'town' | 'county' | 'city' | 'huaxi'

/** 机构层级文案 */
export const ORG_LEVEL_LABELS: Record<OrgLevel, string> = {
  village: '村卫生室',
  town: '镇卫生院',
  county: '县级医院',
  city: '地级市医院',
  huaxi: '华西医院',
}

/** 五大中心关联的机构（用于顶部机构选择条） */
export interface OrgMeta {
  key: string
  name: string
  level: OrgLevel
}

/** 五大中心的标识 */
export type CenterKey = 'chestPain' | 'stroke' | 'trauma' | 'maternal' | 'neonatal'

export interface CenterMeta {
  key: CenterKey
  /** 中心名称 */
  label: string
  /** 承接科室 */
  departmentName: string
}

/** 五大中心固定顺序与名称。 */
export const FIVE_CENTER_LIST: CenterMeta[] = [
  { key: 'chestPain', label: '胸痛中心', departmentName: '心内科' },
  { key: 'stroke', label: '卒中中心', departmentName: '神经内科' },
  { key: 'trauma', label: '创伤中心', departmentName: '急诊外科' },
  { key: 'maternal', label: '危重孕产妇救治中心', departmentName: '产科' },
  { key: 'neonatal', label: '危重新生儿救治中心', departmentName: '新生儿科' },
]

/** 机构选择条：村卫生室 → 镇卫生院 → 县级 → 地级市 → 华西 */
export const ORG_LIST: OrgMeta[] = [
  { key: 'dehe', name: '德赫村', level: 'village' },
  { key: 'qingxi', name: '清溪镇', level: 'town' },
  { key: 'weiyuan', name: '威远县医院', level: 'county' },
  { key: 'neijiang', name: '内江一院', level: 'city' },
  { key: 'huaxi', name: '华西医院', level: 'huaxi' },
]

/** 中心顶部统计 */
export interface CenterStats {
  /** 今日 120 呼叫数量 */
  callCount: number
  /** 待处理会诊 */
  pendingCount: number
  /** 已响应会诊（处理中 + 已处理） */
  respondedCount: number
  /** 数据上报衔接是否已配置 */
  reportConfigured: boolean
}

/** 单个中心的面板数据 */
export interface CenterPanel {
  center: CenterKey
  stats: CenterStats
  duty: DutyShift
}

/** 中心在管患者 */
export interface CenterPatient {
  id: number
  /** 所属中心 */
  center: CenterKey
  patientNo: string
  name: string
  gender: Gender
  age: number
  chiefComplaint: string
  stage: PatientStage
  bedNo: string | null
  /** 对应值班医生 */
  dutyDoctorName: string
  /** 入组时间（ISO 字符串） */
  joinedAt: string
}

/** 中心功能模块行。驱动「中心功能模块」表格的操作按钮。 */
export type CenterModuleAction = 'enter-patients' | 'enter-consultations' | 'config-report' | 'demo'

export interface CenterModuleRow {
  id: string
  name: string
  /** 待办 / 配置摘要 */
  summary: string
  enabled: boolean
  action: CenterModuleAction
  actionLabel: string
}

/** 接收会诊状态：待处理 → 处理中 → 已处理 */
export type ReceiveConsultStatus = 'PENDING' | 'PROCESSING' | 'PROCESSED'

/** 会诊发起来源：120 救护车 / 下级机构（本院作为下级备用接收方） */
export type ReceiveConsultSource = 'ambulance' | 'grassroots'

/** 120 救护车 / 下级机构发来的会诊申请 */
export interface ReceiveConsultationRow {
  id: number
  /** 会诊编号 */
  consultNo: string
  /** 所属中心 */
  center: CenterKey
  source: ReceiveConsultSource
  /** 发起方名称（救护车车牌或机构名） */
  sourceName: string
  patientName: string
  gender: Gender
  age: number
  /** 主诉 / 初步诊断 */
  chiefComplaint: string
  /** 申请人（随车医生或基层医生） */
  initiatorName: string
  /** 发起时间（ISO 字符串） */
  createdAt: string
  status: ReceiveConsultStatus
  /** 接诊医生（接收后回填） */
  handlerName?: string
  /** 处理完成时间（ISO 字符串） */
  handledAt?: string
  /** 处理意见 */
  note?: string
  /** 乐观锁版本号 */
  version: number
}

/** 中心患者列表筛选条件 */
export interface CenterPatientFilter {
  keyword: string
  stage: PatientStage | ''
}
