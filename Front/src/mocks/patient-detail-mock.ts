import type {
  CaseRecord,
  DispatchRecord,
  PatientDetail,
  ReferralRecord,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockDelay } from '@/mocks/mock-delay'
import { mockPatientList } from '@/mocks/patient-mock'
import { findWarningPatient } from '@/mocks/warning-patient-mock'

/**
 * 患者详情演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const caseRecords: Record<number, CaseRecord[]> = {
  1: [
    {
      id: 1,
      recordedAt: '2026-10-18T20:10:00',
      category: '预检分诊',
      title: '急诊预检分诊记录',
      content: '患者主诉胸痛、呼吸困难 1 小时，分诊至急诊内科，生命体征平稳。',
      doctorName: '张建国',
    },
    {
      id: 2,
      recordedAt: '2026-10-18T20:32:00',
      category: '病程记录',
      title: '首次病程记录',
      content: '完善心电图与心肌损伤标志物检查，暂予吸氧、心电监护。',
      doctorName: '李明华',
    },
  ],
}

const referralRecords: Record<number, ReferralRecord[]> = {
  1: [
    {
      id: 1,
      referredAt: '2026-10-18T21:05:00',
      fromOrganization: '威远县人民医院',
      toOrganization: '四川大学华西医院',
      reason: '需进一步行冠脉造影评估',
      status: '已完成',
    },
  ],
}

const dispatchRecords: Record<number, DispatchRecord[]> = {
  1: [
    {
      id: 1,
      dispatchedAt: '2026-10-18T19:40:00',
      plateNo: '川K1201',
      eventNo: 'EVT-20261018-01',
      destination: '四川大学华西医院',
      status: '已送达',
    },
  ],
}

export async function mockPatientDetail(id: number): Promise<PatientDetail> {
  await mockDelay(300)
  // 先按患者主数据查找；院内预警等页面出现、但不在主数据中的患者回退到预警患者档案
  const patient = (await mockPatientList()).find((row) => row.id === id) ?? findWarningPatient(id)
  if (!patient) {
    throw new Error('患者不存在或已被移除。')
  }
  return {
    patient,
    caseRecords: (caseRecords[id] ?? []).map((row) => ({ ...row })),
    referralRecords: (referralRecords[id] ?? []).map((row) => ({ ...row })),
    dispatchRecords: (dispatchRecords[id] ?? []).map((row) => ({ ...row })),
  }
}
