import type {
  CenterKey,
  CenterPanel,
  CenterPatient,
  ReceiveConsultationRow,
  ReceiveConsultStatus,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import type {
  DutyShift,
  PatientStage,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/** 中心患者列表查询参数（GET /five-centers/{code}/patients） */
export interface CenterPatientQuery extends PageQuery {
  centerCode: CenterKey
  keyword?: string
  stage?: PatientStage | ''
}

/** 接收会诊列表查询参数（GET /five-centers/{code}/consultations） */
export interface ReceiveConsultQuery extends PageQuery {
  centerCode: CenterKey
  status?: ReceiveConsultStatus
  keyword?: string
}

/**
 * 五大中心演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

const patients: CenterPatient[] = [
  {
    id: 1,
    center: 'chestPain',
    patientNo: 'PAT-20261022-003',
    name: '刘大勇',
    gender: 'male',
    age: 67,
    chiefComplaint: '胸痛加重伴大汗 2 小时',
    stage: 'treating',
    bedNo: 'CCU-03',
    dutyDoctorName: '王秀兰',
    joinedAt: '2026-10-22T09:12:00',
  },
  {
    id: 2,
    center: 'chestPain',
    patientNo: 'PAT-20261022-005',
    name: '陈桂香',
    gender: 'female',
    age: 58,
    chiefComplaint: '持续性胸闷 2 小时，疑急性冠脉综合征',
    stage: 'pending',
    bedNo: null,
    dutyDoctorName: '王秀兰',
    joinedAt: '2026-10-22T10:40:00',
  },
  {
    id: 3,
    center: 'chestPain',
    patientNo: 'PAT-20261021-011',
    name: '杨志明',
    gender: 'male',
    age: 72,
    chiefComplaint: '急性冠脉综合征 PCI 术后第 1 天',
    stage: 'treating',
    bedNo: 'CCU-05',
    dutyDoctorName: '王秀兰',
    joinedAt: '2026-10-21T15:30:00',
  },
  {
    id: 4,
    center: 'stroke',
    patientNo: 'PAT-20261022-002',
    name: '罗秀英',
    gender: 'female',
    age: 74,
    chiefComplaint: '突发左侧肢体无力 90 分钟',
    stage: 'treating',
    bedNo: '神内-08',
    dutyDoctorName: '李建平',
    joinedAt: '2026-10-22T08:55:00',
  },
  {
    id: 5,
    center: 'stroke',
    patientNo: 'PAT-20261022-006',
    name: '郑卫东',
    gender: 'male',
    age: 61,
    chiefComplaint: '言语不清伴口角歪斜 40 分钟',
    stage: 'pending',
    bedNo: null,
    dutyDoctorName: '李建平',
    joinedAt: '2026-10-22T11:05:00',
  },
  {
    id: 6,
    center: 'trauma',
    patientNo: 'PAT-20261022-001',
    name: '孙浩',
    gender: 'male',
    age: 34,
    chiefComplaint: '高处坠落致全身多发伤 3 小时',
    stage: 'treating',
    bedNo: '急外-02',
    dutyDoctorName: '赵铁军',
    joinedAt: '2026-10-22T07:50:00',
  },
  {
    id: 7,
    center: 'trauma',
    patientNo: 'PAT-20261022-004',
    name: '钱小燕',
    gender: 'female',
    age: 28,
    chiefComplaint: '车祸伤致左下肢开放性骨折',
    stage: 'referring',
    bedNo: null,
    dutyDoctorName: '赵铁军',
    joinedAt: '2026-10-22T09:48:00',
  },
  {
    id: 8,
    center: 'maternal',
    patientNo: 'PAT-20261022-007',
    name: '黄丽',
    gender: 'female',
    age: 31,
    chiefComplaint: '孕 34 周，血压升高伴头痛',
    stage: 'treating',
    bedNo: '产科-12',
    dutyDoctorName: '周雯',
    joinedAt: '2026-10-22T10:02:00',
  },
  {
    id: 9,
    center: 'chestPain',
    patientNo: 'PAT-20261022-009',
    name: '彭德全',
    gender: 'male',
    age: 63,
    chiefComplaint: '劳力性胸痛 1 周，加重 1 天',
    stage: 'pending',
    bedNo: null,
    dutyDoctorName: '王秀兰',
    joinedAt: '2026-10-22T12:10:00',
  },
  {
    id: 10,
    center: 'chestPain',
    patientNo: 'PAT-20261022-010',
    name: '曾庆芳',
    gender: 'female',
    age: 69,
    chiefComplaint: '反复心悸伴胸闷 3 个月',
    stage: 'received',
    bedNo: null,
    dutyDoctorName: '陈志强',
    joinedAt: '2026-10-22T12:35:00',
  },
  {
    id: 11,
    center: 'chestPain',
    patientNo: 'PAT-20261021-012',
    name: '唐建华',
    gender: 'male',
    age: 55,
    chiefComplaint: 'PCI 术后 3 个月复查',
    stage: 'discharged',
    bedNo: null,
    dutyDoctorName: '王秀兰',
    joinedAt: '2026-10-21T14:20:00',
  },
  {
    id: 12,
    center: 'chestPain',
    patientNo: 'PAT-20261021-013',
    name: '邓淑华',
    gender: 'female',
    age: 77,
    chiefComplaint: '胸痛伴晕厥 1 次',
    stage: 'transporting',
    bedNo: null,
    dutyDoctorName: '陈志强',
    joinedAt: '2026-10-21T18:05:00',
  },
]

const dutyByCenter: Record<CenterKey, DutyShift> = {
  chestPain: {
    startAt: '08:00',
    endAt: '20:00',
    doctors: [
      { id: 1, departmentName: '心内科', name: '王秀兰', phone: '13812340085' },
      { id: 2, departmentName: '急诊科', name: '陈志强', phone: '13912340231' },
    ],
  },
  stroke: {
    startAt: '08:00',
    endAt: '20:00',
    doctors: [{ id: 3, departmentName: '神经内科', name: '李建平', phone: '13712340156' }],
  },
  trauma: {
    startAt: '08:00',
    endAt: '20:00',
    doctors: [{ id: 4, departmentName: '急诊外科', name: '赵铁军', phone: '13612340368' }],
  },
  maternal: {
    startAt: '08:00',
    endAt: '20:00',
    doctors: [{ id: 5, departmentName: '产科', name: '周雯', phone: '13512340742' }],
  },
  neonatal: {
    startAt: '08:00',
    endAt: '20:00',
    doctors: [{ id: 6, departmentName: '新生儿科', name: '许晴', phone: '13412340619' }],
  },
}

const consultations: ReceiveConsultationRow[] = [
  {
    id: 1,
    consultNo: 'RC-20261022-001',
    center: 'chestPain',
    source: 'ambulance',
    sourceName: '川K1203',
    patientName: '田国栋',
    gender: 'male',
    age: 66,
    chiefComplaint: '突发胸痛 30 分钟，心电图提示 ST 段抬高',
    initiatorName: '李国强（随车医生）',
    createdAt: '2026-10-22T10:26:00',
    status: 'PENDING',
    version: 1,
  },
  {
    id: 2,
    consultNo: 'RC-20261022-002',
    center: 'chestPain',
    source: 'ambulance',
    sourceName: '川K1201',
    patientName: '康秀兰',
    gender: 'female',
    age: 71,
    chiefComplaint: '胸痛伴呼吸困难，怀疑主动脉夹层',
    initiatorName: '何俊（随车医生）',
    createdAt: '2026-10-22T09:05:00',
    status: 'PROCESSING',
    version: 1,
    handlerName: '王秀兰',
  },
  {
    id: 3,
    consultNo: 'RC-20261021-002',
    center: 'chestPain',
    source: 'grassroots',
    sourceName: '连界镇中心卫生院',
    patientName: '冯建军',
    gender: 'male',
    age: 59,
    chiefComplaint: '胸痛介入术后基层随访中再发胸痛',
    initiatorName: '吴海（基层医生）',
    createdAt: '2026-10-21T16:20:00',
    status: 'PROCESSED',
    version: 1,
    handlerName: '王秀兰',
    handledAt: '2026-10-21T16:55:00',
    note: '已启动导管室备用，建议就近转运，到院直入急诊造影。',
  },
  {
    id: 4,
    consultNo: 'RC-20261022-003',
    center: 'stroke',
    source: 'grassroots',
    sourceName: '新场镇卫生院',
    patientName: '侯淑芬',
    gender: 'female',
    age: 73,
    chiefComplaint: '疑似急性脑梗死，超出基层溶栓能力',
    initiatorName: '马春花（基层医生）',
    createdAt: '2026-10-22T11:02:00',
    status: 'PENDING',
    version: 1,
  },
  {
    id: 5,
    consultNo: 'RC-20261022-004',
    center: 'stroke',
    source: 'ambulance',
    sourceName: '川K1202',
    patientName: '蒋大山',
    gender: 'male',
    age: 68,
    chiefComplaint: '突发意识障碍，格拉斯哥评分 9 分',
    initiatorName: '徐斌（随车医生）',
    createdAt: '2026-10-22T07:48:00',
    status: 'PROCESSED',
    version: 1,
    handlerName: '李建平',
    handledAt: '2026-10-22T08:20:00',
    note: '已通知卒中团队待命，患者到院直接进入 CT 快速通道。',
  },
  {
    id: 6,
    consultNo: 'RC-20261022-005',
    center: 'trauma',
    source: 'ambulance',
    sourceName: '川K1204',
    patientName: '秦浩然',
    gender: 'male',
    age: 41,
    chiefComplaint: '高处坠落伤，怀疑腹腔内出血',
    initiatorName: '杨光（随车医生）',
    createdAt: '2026-10-22T11:40:00',
    status: 'PENDING',
    version: 1,
  },
  {
    id: 7,
    consultNo: 'RC-20261022-006',
    center: 'maternal',
    source: 'grassroots',
    sourceName: '船石村卫生室',
    patientName: '柳春燕',
    gender: 'female',
    age: 27,
    chiefComplaint: '孕 38 周临产，基层无剖宫产条件（备用接收）',
    initiatorName: '沈丹（村医）',
    createdAt: '2026-10-22T08:15:00',
    status: 'PROCESSING',
    version: 1,
    handlerName: '周雯',
  },
]

function paginate<T>(rows: T[], pageNum: number, pageSize: number): PageData<T> {
  const start = (pageNum - 1) * pageSize
  return { list: rows.slice(start, start + pageSize), total: rows.length }
}

export async function mockCenterPanel(center: CenterKey, _orgKey?: string): Promise<CenterPanel> {
  await mockDelay(280)
  const rows = consultations.filter((row) => row.center === center)
  return {
    center,
    stats: {
      callCount: rows.filter((row) => row.source === 'ambulance').length,
      pendingCount: rows.filter((row) => row.status === 'PENDING').length,
      respondedCount: rows.filter((row) => row.status !== 'PENDING').length,
      reportConfigured: false,
    },
    duty: {
      ...dutyByCenter[center],
      doctors: dutyByCenter[center].doctors.map((doctor) => ({ ...doctor })),
    },
  }
}

/** 中心患者列表 · GET /five-centers/{code}/patients（服务端分页 + 筛选） */
export async function mockCenterPatients(
  query: CenterPatientQuery,
): Promise<PageData<CenterPatient>> {
  await mockDelay(240)
  const keyword = (query.keyword ?? '').trim()
  const rows = patients.filter((row) => {
    if (row.center !== query.centerCode) {
      return false
    }
    if (query.stage && row.stage !== query.stage) {
      return false
    }
    if (!keyword) {
      return true
    }
    return [row.patientNo, row.name, row.chiefComplaint].some((value) => value.includes(keyword))
  })
  return paginate(
    rows.map((row) => ({ ...row })),
    query.pageNum,
    query.pageSize,
  )
}

/** 接收会诊列表 · GET /five-centers/{code}/consultations（服务端分页 + 筛选） */
export async function mockReceiveConsultations(
  query: ReceiveConsultQuery,
): Promise<PageData<ReceiveConsultationRow>> {
  await mockDelay(260)
  const keyword = (query.keyword ?? '').trim()
  const rows = consultations.filter((row) => {
    if (row.center !== query.centerCode) {
      return false
    }
    if (query.status && row.status !== query.status) {
      return false
    }
    if (!keyword) {
      return true
    }
    return [row.consultNo, row.patientName, row.sourceName].some((value) => value.includes(keyword))
  })
  return paginate(
    rows.map((row) => ({ ...row })),
    query.pageNum,
    query.pageSize,
  )
}

/** 接收会诊 · POST /five-centers/consultations/{id}/accept（乐观锁） */
export async function mockAcceptConsultation(payload: {
  id: number
  version: number
}): Promise<ReceiveConsultationRow> {
  await mockDelay(360)
  const row = consultations.find((item) => item.id === payload.id)
  if (!row) {
    throw new Error('会诊申请不存在')
  }
  if (row.version !== payload.version) {
    throw new Error('会诊申请已被他人处理，请刷新后重试')
  }
  row.status = 'PROCESSING'
  row.handlerName = dutyByCenter[row.center].doctors[0]?.name ?? '值班医生'
  row.version += 1
  return { ...row }
}

/** 完成处理 · POST /five-centers/consultations/{id}/complete（乐观锁） */
export async function mockCompleteConsultation(payload: {
  id: number
  version: number
  note: string
}): Promise<ReceiveConsultationRow> {
  await mockDelay(360)
  const row = consultations.find((item) => item.id === payload.id)
  if (!row) {
    throw new Error('会诊申请不存在')
  }
  if (row.version !== payload.version) {
    throw new Error('会诊申请已被他人处理，请刷新后重试')
  }
  row.status = 'PROCESSED'
  row.handledAt = new Date().toISOString()
  row.note = payload.note.trim()
  row.version += 1
  return { ...row }
}
