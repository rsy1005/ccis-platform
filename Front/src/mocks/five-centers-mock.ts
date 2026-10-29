import type {
  CenterKey,
  CenterPanel,
  CenterPatient,
  ReceiveConsultationRow,
} from '@/features/county-critical-care/five-centers/types/five-centers'
import type { DutyShift } from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockDelay } from '@/mocks/mock-delay'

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
    handlerName: '周雯',
  },
]

function consultationsOf(center: CenterKey) {
  return consultations.filter((row) => row.center === center)
}

export async function mockCenterPanel(center: CenterKey, _orgKey?: string): Promise<CenterPanel> {
  await mockDelay(280)
  const rows = consultationsOf(center)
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
    patients: patients.filter((row) => row.center === center).map((row) => ({ ...row })),
  }
}

export async function mockReceiveConsultations(
  center: CenterKey,
  _orgKey?: string,
): Promise<ReceiveConsultationRow[]> {
  await mockDelay(260)
  return consultationsOf(center).map((row) => ({ ...row }))
}

/** 接收会诊：待处理 → 处理中，默认交给中心当前值班医生接诊 */
export async function mockAcceptConsultation(id: number): Promise<ReceiveConsultationRow> {
  await mockDelay(360)
  const row = consultations.find((item) => item.id === id)
  if (!row) {
    throw new Error('会诊申请不存在')
  }
  row.status = 'PROCESSING'
  row.handlerName = dutyByCenter[row.center].doctors[0]?.name ?? '值班医生'
  return { ...row }
}

/** 完成处理：处理中 → 已处理，回填处理意见 */
export async function mockCompleteConsultation(payload: {
  id: number
  note: string
}): Promise<ReceiveConsultationRow> {
  await mockDelay(360)
  const row = consultations.find((item) => item.id === payload.id)
  if (!row) {
    throw new Error('会诊申请不存在')
  }
  row.status = 'PROCESSED'
  row.handledAt = new Date().toISOString()
  row.note = payload.note.trim()
  return { ...row }
}
