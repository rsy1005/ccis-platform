import type {
  FocusCrisisLevel,
  FocusPatientPageData,
  FocusPatientQuery,
  FocusPatientRow,
} from '@/features/hospital-warning/focus-patients/types/focus-patients'
import { mockDelay } from '@/mocks/mock-delay'

/** 危机等级演示数据：每次请求在 Ⅰ~Ⅳ 级间随机分布 */
const CRISIS_POOL: FocusCrisisLevel[] = [1, 2, 3, 4]

function randomCrisisLevel(): FocusCrisisLevel {
  return CRISIS_POOL[Math.floor(Math.random() * CRISIS_POOL.length)] ?? 4
}

/**
 * 重点关注患者演示数据。
 * 内容按原型截图整理，仅用于页面展示，接口就绪后替换。
 */
export const focusPatientRows: FocusPatientRow[] = [
  {
    id: 1,
    patientId: 1001,
    name: '演示患者01',
    code: 'DEMO-001',
    organization: '威远县人民医院',
    department: '重症医学科',
    age: 38,
    gender: 'male',
    complaint: '胸痛',
    source: '现场登记',
    warning: 'NEWS评分关注',
    status: 'admitted',
    focus: true,
  },
  {
    id: 2,
    patientId: 1002,
    name: '演示患者02',
    code: 'DEMO-002',
    organization: '威远县人民医院',
    department: '重症医学科',
    age: 39,
    gender: 'female',
    complaint: '呼吸困难',
    source: '现场登记',
    warning: '检验危急值',
    status: 'admitted',
    focus: true,
  },
  {
    id: 3,
    patientId: 1003,
    name: '演示患者03',
    code: 'DEMO-003',
    organization: '威远县人民医院',
    department: '重症医学科',
    age: 40,
    gender: 'male',
    complaint: '意识改变',
    source: '现场登记',
    warning: '血管活性药物',
    status: 'admitted',
    focus: true,
  },
  {
    id: 4,
    patientId: 1004,
    name: '演示患者04',
    code: 'DEMO-004',
    organization: '威远县人民医院',
    department: '重症医学科',
    age: 41,
    gender: 'female',
    complaint: '外伤',
    source: '现场登记',
    warning: '凝血指标异常',
    status: 'admitted',
    focus: true,
  },
  {
    id: 5,
    patientId: 1005,
    name: '演示患者05',
    code: 'DEMO-005',
    organization: '威远县人民医院',
    department: '重症医学科',
    age: 42,
    gender: 'male',
    complaint: '发热',
    source: '现场登记',
    warning: 'NEWS评分关注',
    status: 'admitted',
    focus: true,
  },
  {
    id: 6,
    patientId: 1006,
    name: '演示患者06',
    code: 'DEMO-006',
    organization: '威远县人民医院',
    department: '重症医学科',
    age: 43,
    gender: 'female',
    complaint: '头晕',
    source: '现场登记',
    warning: '检验危急值',
    status: 'admitted',
    focus: true,
  },
  {
    id: 7,
    patientId: 1007,
    name: '演示患者14',
    code: 'DEMO-014',
    organization: '四川大学华西医院',
    department: '重症医学科',
    age: 51,
    gender: 'female',
    complaint: '呼吸困难',
    source: '现场登记',
    warning: '血管活性药物',
    status: 'admitted',
    focus: true,
  },
  {
    id: 8,
    patientId: 1008,
    name: '演示患者19',
    code: 'DEMO-019',
    organization: '内江市第一人民医院',
    department: '急诊科',
    age: 56,
    gender: 'male',
    complaint: '胸痛',
    source: '现场登记',
    warning: '凝血指标异常',
    status: 'admitted',
    focus: true,
  },
  {
    id: 9,
    patientId: 1009,
    name: '李建国',
    code: 'FIELD-001',
    organization: '威远县连界镇船石村卫生室',
    department: '卫生室（演示工作单元）',
    age: 63,
    gender: 'male',
    complaint: '胸痛（非创伤）、呼吸困难',
    source: '现场登记',
    warning: '车载血氧持续偏低',
    status: 'admitted',
    focus: true,
  },
  {
    id: 10,
    patientId: 1010,
    name: '陈小雨',
    code: 'FIELD-003',
    organization: '威远县连界镇船石村卫生室',
    department: '卫生室（演示工作单元）',
    age: 8,
    gender: 'female',
    complaint: '发热、抽搐',
    source: '现场登记',
    warning: '发热伴抽搐后需复评',
    status: 'consulting',
    focus: true,
  },
  {
    id: 11,
    patientId: 1011,
    name: '演示患者20',
    code: 'DEMO-020',
    organization: '威远县人民医院',
    department: '呼吸内科',
    age: 57,
    gender: 'male',
    complaint: '咳嗽、气促',
    source: '现场登记',
    warning: 'NEWS评分关注',
    status: 'admitted',
    focus: true,
  },
  {
    id: 12,
    patientId: 1012,
    name: '演示患者21',
    code: 'DEMO-021',
    organization: '威远县人民医院',
    department: '消化内科',
    age: 66,
    gender: 'female',
    complaint: '腹痛、纳差',
    source: '现场登记',
    warning: '检验危急值',
    status: 'consulting',
    focus: true,
  },
]

/** 重点关注患者 · POST /warnings/focus-patients/{id}/downgrade（降级即移出重点关注，接口就绪后替换） */
export async function mockDowngradeFocusPatient(id: number): Promise<void> {
  await mockDelay(200)
  const row = focusPatientRows.find((item) => item.id === id)
  if (row) {
    row.focus = false
  }
}

/** 重点关注患者 · GET /warnings/focus-patients（筛选与分页均在此模拟） */
export async function mockFocusPatients(query: FocusPatientQuery): Promise<FocusPatientPageData> {
  await mockDelay(200)
  const keyword = query.keyword.trim()
  const filtered = focusPatientRows.filter((row) => {
    if (query.onlyFocus && !row.focus) {
      return false
    }
    if (query.status && row.status !== query.status) {
      return false
    }
    if (!keyword) {
      return true
    }
    return [row.name, row.code, row.complaint].some((value) => value.includes(keyword))
  })
  const start = (query.pageNum - 1) * query.pageSize
  return {
    list: filtered
      .slice(start, start + query.pageSize)
      .map((row) => ({ ...row, crisisLevel: randomCrisisLevel() })),
    total: filtered.length,
  }
}
