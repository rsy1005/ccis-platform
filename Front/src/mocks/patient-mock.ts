import type { PatientVitalSigns } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import type {
  CrisisLevel,
  DutyShift,
  Gender,
  PatientRow,
  PatientUpdatePayload,
  PatientUpdateResult,
} from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockDelay } from '@/mocks/mock-delay'
import { formatDate } from '@/utils/format-date'

/**
 * 患者列表演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const patientRows: PatientRow[] = [
  {
    id: 1,
    patientNo: 'PAT-20261018-012',
    name: '小鑫',
    gender: 'male',
    age: 45,
    phone: '13880010001',
    organizationName: '四川大学华西医院',
    departmentName: '急诊科',
    bedNo: '01床',
    chiefComplaint: 'svsv',
    relatedEventNo: 'EVT-20261018-01',
    stage: 'treating',
    createdAt: '2026-10-18T19:58:00',
  },
  {
    id: 2,
    patientNo: 'PAT-20261018-009',
    name: 'test-tmp2',
    gender: 'male',
    age: 39,
    phone: '13880010002',
    organizationName: '四川大学华西医院',
    departmentName: '心内科',
    bedNo: '12床',
    chiefComplaint: '胸痛',
    relatedEventNo: 'EVT-20261018-02',
    stage: 'pending',
    createdAt: '2026-10-18T21:39:00',
  },
  {
    id: 3,
    patientNo: 'PAT-20261014-006',
    name: '王强',
    gender: 'male',
    age: 58,
    phone: '13880010003',
    organizationName: '资中县人民医院',
    departmentName: '呼吸内科',
    bedNo: '08床',
    chiefComplaint: '呼吸困难',
    relatedEventNo: 'EVT-20261014-04',
    stage: 'treating',
    createdAt: '2026-10-14T10:12:00',
  },
  {
    id: 4,
    patientNo: 'PAT-20261014-003',
    name: '李婷',
    gender: 'female',
    age: 34,
    phone: '13880010004',
    organizationName: '威远县人民医院',
    departmentName: '骨科',
    bedNo: '05床',
    chiefComplaint: '摔伤右腕',
    relatedEventNo: 'EVT-20261014-03',
    stage: 'discharged',
    createdAt: '2026-10-14T09:05:00',
  },
  {
    id: 5,
    patientNo: 'PAT-20261015-021',
    name: '张桂兰',
    gender: 'female',
    age: 67,
    phone: '13880010005',
    organizationName: '内江市第一人民医院',
    departmentName: '重症医学科',
    bedNo: 'ICU-3',
    chiefComplaint: '孕晚期胸痛、阴道流血',
    relatedEventNo: 'EVT-20261015-05',
    stage: 'consulting',
    createdAt: '2026-10-15T19:03:00',
  },
  {
    id: 6,
    patientNo: 'PAT-20261015-018',
    name: '刘建国',
    gender: 'male',
    age: 52,
    phone: '13880010006',
    organizationName: '威远县人民医院',
    departmentName: '普外科',
    bedNo: '16床',
    chiefComplaint: '车祸外伤、左下股膝疼痛',
    relatedEventNo: 'EVT-20261015-06',
    stage: 'transporting',
    createdAt: '2026-10-15T20:18:00',
  },
  {
    id: 7,
    patientNo: 'PAT-20261015-013',
    name: '陈志远',
    gender: 'male',
    age: 41,
    phone: '13880010007',
    organizationName: '连界镇中心卫生院',
    departmentName: '神经内科',
    bedNo: '03床',
    chiefComplaint: '意识模糊伴呕吐2小时',
    relatedEventNo: 'EVT-20261015-02',
    stage: 'treating',
    createdAt: '2026-10-15T17:05:00',
  },
  {
    id: 8,
    patientNo: 'PAT-20261015-010',
    name: '赵秀英',
    gender: 'female',
    age: 71,
    phone: '13880010008',
    organizationName: '威远县人民医院',
    departmentName: '急诊科',
    bedNo: '02床',
    chiefComplaint: '腹痛2小时',
    relatedEventNo: 'EVT-20261015-01',
    stage: 'discharged',
    createdAt: '2026-10-15T15:40:00',
  },
  {
    id: 9,
    patientNo: 'PAT-20261015-009',
    name: '孙国梁',
    gender: 'male',
    age: 63,
    phone: '13880010009',
    organizationName: '新场镇卫生院',
    departmentName: '急诊科',
    bedNo: '06床',
    chiefComplaint: '头晕伴恶心30分钟',
    relatedEventNo: 'EVT-20261015-03',
    stage: 'discharged',
    createdAt: '2026-10-15T18:22:00',
  },
  {
    id: 10,
    patientNo: 'PAT-20261016-007',
    name: '周敏',
    gender: 'female',
    age: 29,
    phone: '13880010010',
    organizationName: '四川大学华西医院',
    departmentName: '妇产科',
    bedNo: '10床',
    chiefComplaint: '孕早期腹痛',
    relatedEventNo: null,
    stage: 'received',
    createdAt: '2026-10-16T09:30:00',
  },
  {
    id: 11,
    patientNo: 'PAT-20261016-006',
    name: '吴海',
    gender: 'male',
    age: 49,
    phone: '13880010011',
    organizationName: '威远县人民医院',
    departmentName: '心内科',
    bedNo: '09床',
    chiefComplaint: '胸痛伴大汗',
    relatedEventNo: 'EVT-20261015-07',
    stage: 'referring',
    createdAt: '2026-10-15T17:00:00',
  },
  {
    id: 12,
    patientNo: 'PAT-20261017-004',
    name: '郑晓红',
    gender: 'female',
    age: 55,
    phone: '13880010012',
    organizationName: '四川大学华西医院',
    departmentName: '内分泌科',
    bedNo: null,
    chiefComplaint: '乏力多饮一周',
    relatedEventNo: null,
    stage: 'pending',
    createdAt: '2026-10-17T08:45:00',
  },
  {
    id: 13,
    patientNo: 'TMP-20261026-001',
    name: '临时患者',
    gender: 'male',
    age: 52,
    phone: '13880010013',
    organizationName: '威远县人民医院',
    departmentName: '急诊科',
    bedNo: null,
    chiefComplaint: '身份信息待补充',
    relatedEventNo: null,
    stage: 'pending',
    createdAt: '2026-10-26T09:10:00',
  },
]

/** 危机等级演示数据：每次请求在 Ⅰ~Ⅳ 级间随机分布 */
const CRISIS_POOL: CrisisLevel[] = [1, 2, 3, 4]

function randomCrisisLevel(): CrisisLevel {
  return CRISIS_POOL[Math.floor(Math.random() * CRISIS_POOL.length)] ?? 4
}

/** 危机等级展示样例：Ⅰ~Ⅳ 级各一条固定行，置于正式演示数据之前 */
const crisisDemoRows: PatientRow[] = [
  {
    id: 9001,
    patientNo: 'P-DEMO-C1',
    name: '危急示例·Ⅰ级',
    gender: 'male',
    age: 67,
    phone: '13900000001',
    organizationName: '市第一人民医院',
    departmentName: '急诊抢救室',
    bedNo: 'R01',
    chiefComplaint: '心跳骤停复苏后',
    relatedEventNo: null,
    stage: 'treating',
    createdAt: '2026-11-12T08:05:00',
    crisisLevel: 1,
    tempNo: null,
    patientType: 'FORMAL',
    identityStatus: 'FORMAL',
    currentRegistration: null,
  },
  {
    id: 9002,
    patientNo: 'P-DEMO-C2',
    name: '危急示例·Ⅱ级',
    gender: 'female',
    age: 54,
    phone: '13900000002',
    organizationName: '市第一人民医院',
    departmentName: '急诊留观室',
    bedNo: 'G12',
    chiefComplaint: '多发伤，血压进行性下降',
    relatedEventNo: null,
    stage: 'received',
    createdAt: '2026-11-12T08:32:00',
    crisisLevel: 2,
    tempNo: null,
    patientType: 'FORMAL',
    identityStatus: 'FORMAL',
    currentRegistration: null,
  },
  {
    id: 9003,
    patientNo: 'P-DEMO-C3',
    name: '危急示例·Ⅲ级',
    gender: 'male',
    age: 41,
    phone: '13900000003',
    organizationName: '市第一人民医院',
    departmentName: '急诊诊室',
    bedNo: null,
    chiefComplaint: '右上腹疼痛 3 小时',
    relatedEventNo: null,
    stage: 'consulting',
    createdAt: '2026-11-12T09:10:00',
    crisisLevel: 3,
    tempNo: null,
    patientType: 'TEMP',
    identityStatus: 'LINKED',
    currentRegistration: null,
  },
  {
    id: 9004,
    patientNo: 'P-DEMO-C4',
    name: '危急示例·Ⅳ级',
    gender: 'female',
    age: 26,
    phone: '13900000004',
    organizationName: '市第一人民医院',
    departmentName: '急诊诊室',
    bedNo: null,
    chiefComplaint: '上呼吸道感染，低热',
    relatedEventNo: null,
    stage: 'pending',
    createdAt: '2026-11-12T09:26:00',
    crisisLevel: 4,
    tempNo: null,
    patientType: 'TEMP',
    identityStatus: 'PENDING',
    currentRegistration: null,
  },
]

const dutyShift: DutyShift = {
  startAt: '08:00',
  endAt: '20:00',
  doctors: [
    { id: 1, departmentName: '急诊科', name: '张建国', phone: '13812345520' },
    { id: 2, departmentName: '心内科', name: '李明华', phone: '13912340067' },
    { id: 3, departmentName: '导管室', name: '王志强', phone: '13712341234' },
  ],
}

/**
 * 院前登记写入患者主数据的演示入参。
 * 只服务于 mock 链路，不是正式接口字段。
 */
export interface RegisteredPatientInput {
  patientNo: string
  name: string
  gender: Gender
  age: number
  phone: string
  organizationName: string
  departmentName: string
  chiefComplaint: string
  symptoms: string[]
  note: string
  vitalSigns: PatientVitalSigns
}

/** 院前登记资料：登记表单中主数据之外的字段，供患者详情回显。 */
export interface RegisteredPatientProfile {
  patientId: number
  patientNo: string
  registeredAt: string
  symptoms: string[]
  note: string
  vitalSigns: PatientVitalSigns
}

/** 已登记患者的补充资料，按患者 id 存放；仅当前浏览器会话有效。 */
const registeredProfiles = new Map<number, RegisteredPatientProfile>()

/** 读取院前登记资料；患者不是通过登记页创建时返回 undefined。 */
export function findRegisteredProfile(patientId: number) {
  return registeredProfiles.get(patientId)
}

/**
 * 登记成功后创建患者主数据，并保存登记资料。
 * 正式环境应由后端建档接口完成，这里用于跑通登记 → 列表 → 详情 → 关联的演示链路。
 */
export function createRegisteredPatient(input: RegisteredPatientInput): PatientRow {
  const id = patientRows.reduce((max, row) => Math.max(max, row.id), 0) + 1
  const createdAt = formatDate(new Date(), 'YYYY-MM-DDTHH:mm:ss')
  const row: PatientRow = {
    id,
    patientNo: input.patientNo,
    name: input.name,
    gender: input.gender,
    age: input.age,
    phone: input.phone,
    organizationName: input.organizationName,
    departmentName: input.departmentName,
    bedNo: null,
    chiefComplaint: input.chiefComplaint,
    relatedEventNo: null,
    stage: 'pending',
    createdAt,
  }
  patientRows.unshift(row)
  registeredProfiles.set(id, {
    patientId: id,
    patientNo: input.patientNo,
    registeredAt: createdAt,
    symptoms: [...input.symptoms],
    note: input.note,
    vitalSigns: { ...input.vitalSigns },
  })
  return { ...row }
}

export async function mockPatientList() {
  await mockDelay(350)
  return [
    ...crisisDemoRows.map((row) => ({ ...row })),
    ...patientRows.map((row) => ({ ...row, crisisLevel: randomCrisisLevel() })),
  ]
}

export async function mockDutyShift() {
  await mockDelay(250)
  return {
    ...dutyShift,
    doctors: dutyShift.doctors.map((doctor) => ({ ...doctor })),
  }
}

/** 患者信息修改（字段白名单）。 */
const GENDER_CODE_BY_FRONT: Record<Gender, PatientUpdateResult['gender']> = {
  male: 'MALE',
  female: 'FEMALE',
  unknown: 'UNKNOWN',
}

const GENDER_BY_CODE: Record<PatientUpdateResult['gender'], Gender> = {
  MALE: 'male',
  FEMALE: 'female',
  UNKNOWN: 'unknown',
}

export async function mockUpdatePatient(
  id: number,
  payload: PatientUpdatePayload,
): Promise<PatientUpdateResult> {
  await mockDelay(250)
  const row = patientRows.find((item) => item.id === id)
  if (!row) {
    throw new Error('患者不存在或已被删除。')
  }
  if (payload.name !== undefined) {
    row.name = payload.name
  }
  if (payload.gender !== undefined) {
    row.gender = GENDER_BY_CODE[payload.gender]
  }
  if (payload.age !== undefined) {
    row.age = payload.age
  }
  if (payload.phone !== undefined) {
    row.phone = payload.phone
  }
  return {
    id: String(row.id),
    patientNo: row.patientNo,
    name: row.name,
    gender: GENDER_CODE_BY_FRONT[row.gender],
    age: row.age,
    ageUnit: 'YEAR',
    phone: row.phone,
    idCardLast4: payload.idCardNo?.slice(-4) ?? '',
    address: payload.address ?? '',
    focus: payload.focus ?? false,
    version: (payload.version ?? 0) + 1,
    updatedAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'),
  }
}
