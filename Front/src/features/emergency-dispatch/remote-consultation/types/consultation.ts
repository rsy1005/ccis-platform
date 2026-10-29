import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'

export interface ConsultationRequest {
  id: number
  patientName: string
  gender: Gender
  organizationName: string
  distanceKm: number
  waitingMinutes: number
  chiefComplaint: string
  applicantName: string
}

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
