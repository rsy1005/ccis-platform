import type { Component } from 'vue'

export type RegisterChannel = 'scene' | 'sync'

export type RegisterGender = 'male' | 'female'

/** 患者类型：named 实名患者；temporary 临时患者（编号由系统生成，不采集姓名）。 */
export type RegisterPatientType = 'named' | 'temporary'

/**
 * 登记时录入的生命体征。
 * 当前为演示字段，正式字段以外部生命体征系统对接文档为准。
 */
export interface RegisterVitalSigns {
  temperature?: number
  heartRate?: number
  respiratoryRate?: number
  systolicPressure?: number
  diastolicPressure?: number
  oxygenSaturation?: number
  measuredAt?: string
  source?: string
}

export interface RegisterForm {
  organizationName: string
  departmentName: string
  name: string
  gender: RegisterGender
  age: number | undefined
  phone: string
  symptoms: string[]
  note: string
  vitalSigns: RegisterVitalSigns
  /** 患者类型，默认实名患者。 */
  patientType: RegisterPatientType
  /** 临时患者编号，仅 patientType 为 temporary 时有值，由系统生成。 */
  temporaryNo: string
  /** 关联的急救事件 ID，仅现场登记渠道使用；为空表示不关联事件。 */
  eventId: string
  /** 120 来源记录号，仅 120 同步接入渠道使用（幂等键）。 */
  sourceId: string
  /** 120 任务号，仅 120 同步接入渠道使用。 */
  extTaskNo: string
}

export interface ChannelOption {
  value: RegisterChannel
  label: string
  icon: Component
}

/**
 * 暂存草稿的同步状态。
 * saved：已保存到本机；pending：已提交、等待服务器确认；failed：同步失败，资料仍在本机。
 */
export type RegisterDraftStatus = 'saved' | 'pending' | 'failed'

/** 暂存在本机的登记草稿。结构化业务数据只放 IndexedDB，不写入 localStorage / sessionStorage。 */
export interface RegisterDraft {
  form: RegisterForm
  status: RegisterDraftStatus
  savedAt: string
  errorMessage?: string
}

export interface RegisterResult {
  patientNo: string
  name: string
}

/** 现场登记建档 · POST /v1/registrations 请求体（字段白名单） */
export type ScenePatientType = 'FORMAL' | 'TEMP'

export type SceneGender = 'MALE' | 'FEMALE' | 'UNKNOWN'

export type SceneAgeUnit = 'YEAR' | 'MONTH' | 'DAY'

export type ScenePatientSource = 'MANUAL' | 'EXT_120' | 'HIS' | 'EMR' | 'PREHOSPITAL'

export type SceneIdentityStatus = 'FORMAL' | 'PENDING' | 'LINKED'

export type SceneRegistrationStatus = 'DRAFT' | 'SUBMITTED' | 'CONFIRMED' | 'CANCELLED'

export type SceneRegistrationCheckStatus = 'UNCHECKED' | 'CHECKED'

export interface SceneRegistrationPayload {
  name?: string
  tempNo?: string
  patientType?: ScenePatientType
  gender?: SceneGender
  age?: number
  ageUnit?: SceneAgeUnit
  phone?: string
  idCardNo?: string
  address?: string
  contactName?: string
  contactPhone?: string
  source?: ScenePatientSource
  eventId?: string
}

export interface SceneRegistration {
  id: string
  registrationNo: string
  channel: 'SCENE'
  status: SceneRegistrationStatus
  checkStatus: SceneRegistrationCheckStatus
}

/** 证件 OCR 识别 · POST /v1/ocr/id-card 性别代码 */
export type OcrGender = 'MALE' | 'FEMALE' | 'UNKNOWN'

/** 证件 OCR 识别 · POST /v1/ocr/id-card 请求体 */
export interface OcrIdCardPayload {
  /** 证件照地址，由文件上传接口提供 */
  imageUrl: string
  patientId?: string
}

/** 证件 OCR 识别 · POST /v1/ocr/id-card 响应 */
export interface OcrIdCardResult {
  id: string
  ocrType: 'ID_CARD'
  imageUrl: string
  /** 证件号已脱敏，页面不直出原图 */
  ocrResult: {
    name: string
    gender: OcrGender
    idCardNo: string
    address: string
    birthDate: string
  }
  confidence: number
  createdAt: string
}

/** 现场登记建档 · POST /v1/registrations 响应 */
export interface SceneRegistrationResult {
  id: string
  patientNo: string
  tempNo: string | null
  identityStatus: SceneIdentityStatus
  name: string
  patientType: ScenePatientType
  gender: SceneGender | null
  age: number | null
  ageUnit: SceneAgeUnit | null
  phone: string | null
  source: ScenePatientSource | null
  eventId: string | null
  stage: string
  version: number
  createdAt: string | null
  registration: SceneRegistration
  /** 回传的临时编号已被占用，服务端已重新生成 */
  tempNoReassigned?: boolean
}

/** 120 患者推送登记 · POST /v1/registrations/120-push 请求体（字段白名单） */
export interface Push120Payload {
  /** 120 来源记录号，幂等键 */
  sourceId: string
  /** 120 任务号 */
  extTaskNo?: string
  name?: string
  gender?: SceneGender
  age?: number
}

/** 120 患者推送登记 · POST /v1/registrations/120-push 响应 */
export interface Push120Result {
  patientId: string
  patientNo: string
  registrationId: string
  registrationNo: string
  source: 'EXT_120'
  sourceSystem: '120'
  sourceId: string
  /** 是否为本次新建；重复推送返回已有结果时为 false */
  created: boolean
  /** 120 来源数据只读 */
  readOnly: boolean
  createdAt: string | null
}
