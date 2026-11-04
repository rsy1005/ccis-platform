export type Gender = 'male' | 'female' | 'unknown'

export type PatientStage =
  'pending' | 'received' | 'treating' | 'consulting' | 'referring' | 'transporting' | 'discharged'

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

/** 患者信息修改白名单 */
export interface PatientUpdatePayload {
  name: string
  gender: Gender
  age: number
  phone: string
  bedNo: string
  chiefComplaint: string
}

export interface DutyShift {
  startAt: string
  endAt: string
  doctors: DutyDoctor[]
}
