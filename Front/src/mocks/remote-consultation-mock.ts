import type {
  ConsultationForm,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 远程会诊演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const consultations: ConsultationRequest[] = [
  {
    id: 1,
    patientName: '赵德海',
    gender: 'male',
    organizationName: '新场镇卫生院',
    distanceKm: 0,
    waitingMinutes: 0,
    chiefComplaint: '呼吸困难加重2天',
    applicantName: '',
  },
]

const doctors = ['刘洋', '陈静', '王建华', '李敏']

const assignedIds = new Set<number>()
let nextId = 2

export async function mockConsultationList(): Promise<ConsultationRequest[]> {
  await mockDelay(300)
  return consultations.filter((item) => !assignedIds.has(item.id)).map((item) => ({ ...item }))
}

export async function mockConsultationDoctors(): Promise<string[]> {
  await mockDelay(200)
  return [...doctors]
}

export async function mockAssignConsultationDoctor(id: number, doctorName: string) {
  await mockDelay(400)
  assignedIds.add(id)
  return doctorName.trim()
}

export async function mockCreateConsultation(form: ConsultationForm): Promise<ConsultationRequest> {
  await mockDelay(400)
  const created: ConsultationRequest = {
    id: nextId,
    patientName: form.patientName.trim(),
    gender: form.gender,
    organizationName: form.organizationName,
    distanceKm: 0,
    waitingMinutes: 0,
    chiefComplaint: form.chiefComplaint.trim(),
    applicantName: '',
  }
  nextId += 1
  consultations.unshift(created)
  return { ...created }
}
