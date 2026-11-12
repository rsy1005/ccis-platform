export type Gender = 'male' | 'female' | 'unknown'

export type PatientStage =
  'pending' | 'received' | 'treating' | 'consulting' | 'referring' | 'transporting' | 'discharged'

/** 危机等级（演示字段）：1=Ⅰ级 危重 / 2=Ⅱ级 重度 / 3=Ⅲ级 中度 / 4=Ⅳ级 轻度 */
export type CrisisLevel = 1 | 2 | 3 | 4

export interface PatientRow {
  id: number
  patientNo: string
  name: string
  gender: Gender
  age: number
  phone: string
  organizationName: string
  departmentName: string
  bedNo: string | null
  chiefComplaint: string
  relatedEventNo: string | null
  stage: PatientStage
  createdAt: string
  /** 危机等级，演示数据可为空（未评估） */
  crisisLevel?: CrisisLevel | null
  /** 以下为列表接口返回的字段，演示数据可为空 */
  tempNo?: string | null
  patientType?: PatientTypeCode
  identityStatus?: PatientIdentityCode
  currentRegistration?: PatientRegistrationSummary | null
}

/** 分页后的患者列表，用于列表页 */
export interface PatientRowPage {
  pageNum: number
  pageSize: number
  total: number
  list: PatientRow[]
}

/** 患者列表 · GET /v1/patients */
export type PatientGenderCode = 'MALE' | 'FEMALE' | 'UNKNOWN'

export type PatientTypeCode = 'FORMAL' | 'TEMP'

export type PatientIdentityCode = 'FORMAL' | 'PENDING' | 'LINKED'

export type PatientSourceCode = 'MANUAL' | 'EXT_120' | 'HIS' | 'EMR' | 'PREHOSPITAL'

export type PatientStageCode = 'PENDING' | 'PROCESSING' | 'DONE'

export type RegistrationStatusCode = 'DRAFT' | 'SUBMITTED' | 'CONFIRMED' | 'CANCELLED'

export type RegistrationCheckStatus = 'UNCHECKED' | 'CHECKED'

/** 列表返回的当前登记单摘要 */
export interface PatientRegistrationSummary {
  id: string
  registrationNo: string
  status: RegistrationStatusCode
  checkStatus: RegistrationCheckStatus
  submittedAt: string | null
}

export interface PatientListItem {
  id: string
  patientNo: string
  tempNo: string | null
  patientType: PatientTypeCode
  identityStatus: PatientIdentityCode
  linkedPatientId: string | null
  name: string
  gender: PatientGenderCode
  age: number | null
  ageUnit: string
  phone: string
  stage: string
  source: PatientSourceCode
  focus: boolean
  orgId: string | null
  orgName: string | null
  currentRegistration: PatientRegistrationSummary | null
}

export interface PatientListQuery {
  keyword?: string
  identityStatus?: PatientIdentityCode
  patientType?: PatientTypeCode
  stage?: string
  source?: PatientSourceCode
  focus?: boolean
  orgId?: string
  deptId?: string
  registrationStatus?: RegistrationStatusCode
  pageNum?: number
  pageSize?: number
}

export interface PatientListPage {
  pageNum: number
  pageSize: number
  total: number
  list: PatientListItem[]
}

export interface DutyDoctor {
  id: number
  departmentName: string
  name: string
  phone: string
}

/** 患者信息修改 · PUT /v1/patients/{id} 请求体（仅主档基础字段，临床字段不可改） */
export interface PatientUpdatePayload {
  name?: string
  gender?: PatientGenderCode
  birthDate?: string
  age?: number
  ageUnit?: 'YEAR' | 'MONTH' | 'DAY'
  phone?: string
  idCardNo?: string
  address?: string
  contactName?: string
  contactPhone?: string
  focus?: boolean
  remark?: string
  version?: number
}

/** 患者信息修改 · PUT /v1/patients/{id} 响应 */
export interface PatientUpdateResult {
  id: string
  patientNo: string
  name: string
  gender: PatientGenderCode
  age: number | null
  ageUnit: string
  phone: string
  idCardLast4: string
  address: string
  focus: boolean
  version: number
  updatedAt: string
}

export interface DutyShift {
  startAt: string
  endAt: string
  doctors: DutyDoctor[]
}
