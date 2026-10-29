export type Gender = 'male' | 'female'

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
}

export interface DutyDoctor {
  id: number
  departmentName: string
  name: string
  phone: string
}

export interface DutyShift {
  startAt: string
  endAt: string
  doctors: DutyDoctor[]
}
