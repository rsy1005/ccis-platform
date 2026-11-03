import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockPatientList } from '@/mocks/patient-mock'

export type { PatientRow }

/** 患者列表 · GET /patients */
export function fetchPatientList(): Promise<PatientRow[]> {
  return mockPatientList()
}

/** 患者详情 · GET /patients/{id} */
export async function fetchPatientById(id: number): Promise<PatientRow | null> {
  const rows = await mockPatientList()
  return rows.find((row) => row.id === id) ?? null
}

/** 按救治事件编号核对患者 · 车辆发起会诊时带入当前患者 */
export async function fetchPatientByEventNo(eventNo: string): Promise<PatientRow | null> {
  if (!eventNo) {
    return null
  }
  const rows = await mockPatientList()
  return rows.find((row) => row.relatedEventNo === eventNo) ?? null
}
