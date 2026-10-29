import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'

export interface CaseRecord {
  id: number
  recordedAt: string
  category: string
  title: string
  content: string
  doctorName: string
}

export interface ReferralRecord {
  id: number
  referredAt: string
  fromOrganization: string
  toOrganization: string
  reason: string
  status: string
}

export interface DispatchRecord {
  id: number
  dispatchedAt: string
  plateNo: string
  eventNo: string
  destination: string
  status: string
}

export interface PatientDetail {
  patient: PatientRow
  caseRecords: CaseRecord[]
  referralRecords: ReferralRecord[]
  dispatchRecords: DispatchRecord[]
}
