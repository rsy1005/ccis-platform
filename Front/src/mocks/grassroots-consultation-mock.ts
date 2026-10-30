import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把基层会诊队列视图跑通，不能当作正式接口字段。
 */

export type ConsultationStatus = 'PENDING' | 'IN_PROGRESS' | 'ENDED' | 'CANCELLED'
export type ConsultationType = 'remote' | 'bidirectional' | 'onsite' | 'teaching'

export interface GrassrootsConsultationRow {
  id: string
  type: ConsultationType
  code: string
  patientName: string
  gender: Gender
  age: number
  sourceOrg: string
  sourceDept: string
  targetOrg: string
  targetExpert: string
  chiefComplaint: string
  status: ConsultationStatus
  applyTime: string
  respondTime?: string
  notes?: string
}

export interface GrassrootsConsultationForm {
  patientName: string
  gender: Gender
  age: number | null
  chiefComplaint: string
  sourceOrg: string
  sourceDept: string
  targetExpert: string
  notes?: string
}

const BASE_ROWS: GrassrootsConsultationRow[] = [
  {
    id: 'gc-001',
    type: 'remote',
    code: 'HZ-20261022-008',
    patientName: '冯建军',
    gender: 'male',
    age: 54,
    sourceOrg: '威远县界牌镇卫生院',
    sourceDept: '观察床',
    targetOrg: '四川大学华西医院',
    targetExpert: '唐耘熳',
    chiefComplaint: '呼吸衰竭加重3天',
    status: 'PENDING',
    applyTime: '2026-10-22 08:45',
  },
  {
    id: 'gc-002',
    type: 'remote',
    code: 'HZ-20261022-009',
    patientName: '赵国辉',
    gender: 'male',
    age: 71,
    sourceOrg: '威远县新场镇卫生院',
    sourceDept: '综合内科',
    targetOrg: '威远县人民医院',
    targetExpert: '张佳美',
    chiefComplaint: '呼吸衰竭加重2天',
    status: 'IN_PROGRESS',
    applyTime: '2026-10-22 08:30',
    respondTime: '2026-10-22 09:02',
    notes: '已接入会诊室，华西急诊科线上参与中',
  },
  {
    id: 'gc-003',
    type: 'bidirectional',
    code: 'HZ-20261022-010',
    patientName: '李建国',
    gender: 'male',
    age: 62,
    sourceOrg: '清溪镇中心卫生院',
    sourceDept: '急诊科',
    targetOrg: '威远县人民医院',
    targetExpert: '王志强',
    chiefComplaint: '突发胸痛2小时',
    status: 'ENDED',
    applyTime: '2026-10-22 07:20',
    respondTime: '2026-10-22 07:45',
    notes: '建议转入导管室，已派发急诊',
  },
  {
    id: 'gc-004',
    type: 'remote',
    code: 'HZ-20261022-011',
    patientName: '赵敏',
    gender: 'female',
    age: 68,
    sourceOrg: '威远县连界镇卫生院',
    sourceDept: '观察床 03',
    targetOrg: '四川大学华西医院',
    targetExpert: '梁鹏',
    chiefComplaint: '心悸、黑矇',
    status: 'IN_PROGRESS',
    applyTime: '2026-10-22 09:12',
    respondTime: '2026-10-22 09:15',
    notes: '心电监护数据已同步',
  },
  {
    id: 'gc-005',
    type: 'remote',
    code: 'HZ-20261021-012',
    patientName: '郭庆南',
    gender: 'male',
    age: 77,
    sourceOrg: '威远县人民医院',
    sourceDept: 'ICU-02',
    targetOrg: '四川大学华西医院',
    targetExpert: '康焰',
    chiefComplaint: '心跳骤停后',
    status: 'ENDED',
    applyTime: '2026-10-21 16:40',
    respondTime: '2026-10-21 17:05',
    notes: '建议继续ECMO支持，后续康复治疗方案已出',
  },
  {
    id: 'gc-006',
    type: 'remote',
    code: 'HZ-20261021-013',
    patientName: '何秀兰',
    gender: 'female',
    age: 42,
    sourceOrg: '威远县人民医院',
    sourceDept: 'ICU',
    targetOrg: '四川大学华西医院',
    targetExpert: '周杰',
    chiefComplaint: '感染性休克',
    status: 'CANCELLED',
    applyTime: '2026-10-21 15:20',
    respondTime: '2026-10-21 15:40',
    notes: '病情恶化已启动转诊华西，会诊取消',
  },
  {
    id: 'gc-007',
    type: 'teaching',
    code: 'HZ-20261021-014',
    patientName: '张佳美',
    gender: 'female',
    age: 55,
    sourceOrg: '威远县人民医院',
    sourceDept: '神经内科',
    targetOrg: '四川大学华西医院',
    targetExpert: '邓勇',
    chiefComplaint: '急性脑卒中溶栓后',
    status: 'ENDED',
    applyTime: '2026-10-21 10:00',
    respondTime: '2026-10-21 10:30',
    notes: '建议继续康复治疗',
  },
  {
    id: 'gc-008',
    type: 'remote',
    code: 'HZ-20261022-015',
    patientName: '林瑞清',
    gender: 'female',
    age: 77,
    sourceOrg: '威远县人民医院',
    sourceDept: '急诊科',
    targetOrg: '四川大学华西医院',
    targetExpert: '陈茂',
    chiefComplaint: '心悸、黑矇',
    status: 'PENDING',
    applyTime: '2026-10-22 10:00',
  },
]

export async function mockFetchGrassrootsConsultations(): Promise<GrassrootsConsultationRow[]> {
  await mockDelay(150)
  return BASE_ROWS.map((r) => ({ ...r }))
}

export async function mockCreateGrassrootsConsultation(
  form: GrassrootsConsultationForm,
): Promise<GrassrootsConsultationRow> {
  await mockDelay(180)
  const now = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')
  const timeStr = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`
  const code = `HZ-${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}-${String(BASE_ROWS.length + 1).padStart(3, '0')}`
  return {
    id: `gc-new-${Date.now()}`,
    type: 'remote',
    code,
    patientName: form.patientName,
    gender: form.gender,
    age: form.age ?? 0,
    sourceOrg: form.sourceOrg,
    sourceDept: form.sourceDept,
    targetOrg: '四川大学华西医院',
    targetExpert: form.targetExpert || '待分配',
    chiefComplaint: form.chiefComplaint,
    status: 'PENDING',
    applyTime: timeStr,
    notes: form.notes,
  }
}
