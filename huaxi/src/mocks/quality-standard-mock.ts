import type {
  QualityStandard,
  StandardDetail,
  StandardPageData,
  StandardPayload,
  StandardQuery,
  StandardSummary,
  StandardVersionRecord,
} from '@/features/medical-quality/quality-standards/types/quality-standard'
import { mockDelay } from '@/mocks/mock-delay'

const STANDARDS: QualityStandard[] = [
  {
    id: 1,
    code: 'STD-ICU-001',
    name: '重症患者个体化阈值复核规范',
    category: 'clinical_pathway',
    applicableScope: '重症医学科',
    description: '规范个体化预警阈值的设定、周期复核与留痕要求。',
    targetRate: 95,
    defaultLevel: 'general',
    defaultDueDays: 7,
    status: 'enabled',
    versionNo: 'v1.3',
    updatedAt: '2026/10/12 08:20',
    updatedBy: '质控科',
    items: [
      { id: 101, name: '个体阈值设定', requirement: '按患者病情设定个体化预警阈值并说明依据' },
      { id: 102, name: '周期复核', requirement: '至少每 7 天复核一次并记录复核结论' },
      { id: 103, name: '复核留痕', requirement: '复核人、时间与调整结果完整留痕' },
    ],
  },
  {
    id: 2,
    code: 'STD-EMR-002',
    name: '病历书写时效与完整性标准',
    category: 'medical_record',
    applicableScope: '全院',
    description: '覆盖入院记录、病程记录与关键字段完整性要求。',
    targetRate: 92,
    defaultLevel: 'general',
    defaultDueDays: 14,
    status: 'enabled',
    versionNo: 'v2.1',
    updatedAt: '2026/10/8 09:00',
    updatedBy: '病案室',
    items: [
      { id: 201, name: '入院记录时限', requirement: '患者入院 24 小时内完成入院记录' },
      { id: 202, name: '病程记录频次', requirement: '按病情要求每日记录病程变化' },
      { id: 203, name: '关键字段完整', requirement: '诊断、过敏史、手术史等关键字段 100% 填写' },
    ],
  },
  {
    id: 3,
    code: 'STD-CORE-003',
    name: '三级查房制度落实标准',
    category: 'core_system',
    applicableScope: '全院',
    description: '明确三级查房频次、记录与疑难病例讨论要求。',
    targetRate: 90,
    defaultLevel: 'minor',
    defaultDueDays: 7,
    status: 'enabled',
    versionNo: 'v1.0',
    updatedAt: '2026/9/28 10:30',
    updatedBy: '医务科',
    items: [
      { id: 301, name: '三级查房', requirement: '每日至少完成一次上级医师查房' },
      { id: 302, name: '查房记录', requirement: '查房意见与诊疗调整方案当日记录' },
      { id: 303, name: '疑难病例讨论', requirement: '疑难病例按规定组织讨论并留存记录' },
    ],
  },
  {
    id: 4,
    code: 'STD-INF-004',
    name: '导管相关血流感染预防标准',
    category: 'infection',
    applicableScope: '重症医学科',
    description: '规范导管评估、无菌操作与感染监测。',
    targetRate: 98,
    defaultLevel: 'severe',
    defaultDueDays: 3,
    status: 'enabled',
    versionNo: 'v1.2',
    updatedAt: '2026/10/2 14:10',
    updatedBy: '院感科',
    items: [
      { id: 401, name: '导管评估', requirement: '每日评估导管留置必要性并记录' },
      { id: 402, name: '无菌操作', requirement: '置管与维护全过程执行无菌操作' },
      { id: 403, name: '感染监测', requirement: '出现感染征象 2 小时内上报并处置' },
    ],
  },
  {
    id: 5,
    code: 'STD-NUR-005',
    name: '床旁设备巡检与交接标准',
    category: 'nursing',
    applicableScope: '全院',
    description: '规范床旁设备巡检、班次交接与异常处置。',
    targetRate: 96,
    defaultLevel: 'minor',
    defaultDueDays: 5,
    status: 'enabled',
    versionNo: 'v1.1',
    updatedAt: '2026/9/24 09:00',
    updatedBy: '护理部',
    items: [
      { id: 501, name: '设备巡检', requirement: '每班巡检并记录设备运行状态' },
      { id: 502, name: '交接记录', requirement: '床旁设备与患者信息逐项交接' },
      { id: 503, name: '异常处置', requirement: '设备异常立即报修并记录处置过程' },
    ],
  },
  {
    id: 6,
    code: 'STD-EMR-006',
    name: '急诊留观病历记录规范',
    category: 'medical_record',
    applicableScope: '急诊科',
    description: '规范留观患者的病情记录与离观小结。',
    targetRate: 88,
    defaultLevel: 'general',
    defaultDueDays: 10,
    status: 'disabled',
    versionNo: 'v1.0',
    updatedAt: '2026/9/16 16:40',
    updatedBy: '急诊科',
    items: [
      { id: 601, name: '留观记录', requirement: '留观期间按时记录生命体征与病情变化' },
      { id: 602, name: '用药记录', requirement: '用药名称、剂量与时间完整记录' },
      { id: 603, name: '离观小结', requirement: '离观时完成小结并注明去向' },
    ],
  },
  {
    id: 7,
    code: 'STD-CORE-007',
    name: '危急值报告与处置闭环标准',
    category: 'core_system',
    applicableScope: '全院',
    description: '明确危急值报告、处置与复测的时限要求。',
    targetRate: 99,
    defaultLevel: 'severe',
    defaultDueDays: 3,
    status: 'enabled',
    versionNo: 'v1.4',
    updatedAt: '2026/10/6 11:20',
    updatedBy: '医务科',
    items: [
      { id: 701, name: '报告时限', requirement: '检验检查危急值 10 分钟内通知临床' },
      { id: 702, name: '处置时限', requirement: '接报后 30 分钟内完成首次处置' },
      { id: 703, name: '闭环记录', requirement: '报告、处置与复测结果完整记录' },
    ],
  },
  {
    id: 8,
    code: 'STD-INF-008',
    name: '多重耐药菌接触隔离执行标准',
    category: 'infection',
    applicableScope: '全院',
    description: '规范多重耐药菌患者的隔离标识、措施与解除流程。',
    targetRate: 94,
    defaultLevel: 'general',
    defaultDueDays: 7,
    status: 'archived',
    versionNo: 'v1.0',
    updatedAt: '2026/8/20 15:00',
    updatedBy: '院感科',
    items: [
      { id: 801, name: '隔离标识', requirement: '确诊后立即在床旁与系统内设置隔离标识' },
      { id: 802, name: '接触隔离', requirement: '落实手卫生、手套与隔离衣等接触隔离措施' },
      { id: 803, name: '解除隔离', requirement: '连续两次培养阴性后按流程解除隔离' },
    ],
  },
]

/** 每个标准已达标检查项数，用于计算标准达标率 */
const STANDARD_PASSED: Record<number, number> = {
  1: 3,
  2: 2,
  3: 3,
  4: 2,
  5: 3,
  6: 2,
  7: 2,
  8: 2,
}

function initialVersions(standard: QualityStandard): StandardVersionRecord[] {
  const current: StandardVersionRecord = {
    version: standard.versionNo,
    updatedAt: standard.updatedAt,
    updatedBy: standard.updatedBy,
    note: standard.versionNo === 'v1.0' ? '初始版本' : '修订检查项与留痕要求',
    itemCount: standard.items.length,
  }
  if (standard.versionNo === 'v1.0') {
    return [current]
  }
  return [
    current,
    {
      version: 'v1.0',
      updatedAt: '2026/3/1 09:00',
      updatedBy: '质控科',
      note: '初始版本',
      itemCount: standard.items.length,
    },
  ]
}

const VERSIONS = new Map<number, StandardVersionRecord[]>(
  STANDARDS.map((standard) => [standard.id, initialVersions(standard)]),
)

let standardSequence = 9
let itemSequence = 901

function formatNow() {
  const date = new Date()
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${date.getFullYear()}/${date.getMonth() + 1}/${date.getDate()} ${pad(date.getHours())}:${pad(date.getMinutes())}`
}

function clone<T>(value: T): T {
  return JSON.parse(JSON.stringify(value)) as T
}

function bumpVersion(version: string) {
  const [major, minor] = version.replace('v', '').split('.').map(Number)
  const nextMinor = minor + 1
  if (nextMinor >= 10) {
    return `v${major + 1}.0`
  }
  return `v${major}.${nextMinor}`
}

function buildSummary(): StandardSummary {
  const departments = new Set(STANDARDS.map((standard) => standard.applicableScope))
  return {
    total: STANDARDS.length,
    enabled: STANDARDS.filter((standard) => standard.status === 'enabled').length,
    disabled: STANDARDS.filter((standard) => standard.status === 'disabled').length,
    archived: STANDARDS.filter((standard) => standard.status === 'archived').length,
    departments: departments.size,
  }
}

function normalizeQuery(query: StandardQuery) {
  return {
    keyword: (query.keyword ?? '').trim().toLowerCase(),
    category: query.category ?? '',
    status: query.status ?? '',
  }
}

/** 标准列表 · GET /qc/standards */
export async function mockQualityStandards(query: StandardQuery): Promise<StandardPageData> {
  await mockDelay(180)
  const filters = normalizeQuery(query)
  const filtered = STANDARDS.filter((standard) => {
    if (filters.keyword) {
      const text = `${standard.code} ${standard.name} ${standard.applicableScope}`.toLowerCase()
      if (!text.includes(filters.keyword)) {
        return false
      }
    }
    if (filters.category && standard.category !== filters.category) {
      return false
    }
    if (filters.status && standard.status !== filters.status) {
      return false
    }
    return true
  })
  const start = (query.pageNum - 1) * query.pageSize
  return {
    list: clone(filtered.slice(start, start + query.pageSize)),
    total: filtered.length,
    summary: buildSummary(),
  }
}

/** 标准详情与版本列表 · GET /qc/standards/{id} */
export async function mockQualityStandardDetail(id: number): Promise<StandardDetail> {
  await mockDelay(150)
  const standard = STANDARDS.find((item) => item.id === id)
  if (!standard) {
    throw new Error('质控标准不存在')
  }
  return {
    standard: clone(standard),
    versions: clone(VERSIONS.get(id) ?? []),
  }
}

/** 新增标准 · POST /qc/standards */
export async function mockCreateQualityStandard(
  payload: StandardPayload,
): Promise<QualityStandard> {
  await mockDelay(200)
  if (!payload.name.trim()) {
    throw new Error('请填写标准名称')
  }
  if (!payload.items.length || payload.items.some((item) => !item.name.trim())) {
    throw new Error('请至少填写一个检查项')
  }
  if (STANDARDS.some((standard) => standard.name === payload.name.trim())) {
    throw new Error('标准名称已存在')
  }
  const now = formatNow()
  const id = standardSequence
  standardSequence += 1
  const items = payload.items.map((item) => {
    const itemId = itemSequence
    itemSequence += 1
    return {
      id: itemId,
      name: item.name.trim(),
      requirement: item.requirement.trim(),
    }
  })
  const standard: QualityStandard = {
    id,
    code: `STD-${String(id).padStart(3, '0')}`,
    name: payload.name.trim(),
    category: payload.category,
    applicableScope: payload.applicableScope.trim() || '全院',
    description: payload.description.trim(),
    targetRate: payload.targetRate,
    defaultLevel: payload.defaultLevel,
    defaultDueDays: payload.defaultDueDays,
    items,
    status: 'enabled',
    versionNo: 'v1.0',
    updatedAt: now,
    updatedBy: '当前用户（演示）',
  }
  STANDARDS.unshift(standard)
  STANDARD_PASSED[id] = items.length
  VERSIONS.set(id, [
    {
      version: 'v1.0',
      updatedAt: now,
      updatedBy: standard.updatedBy,
      note: '初始版本',
      itemCount: items.length,
    },
  ])
  return clone(standard)
}

/** 修改标准 · PUT /qc/standards/{id} */
export async function mockUpdateQualityStandard(
  id: number,
  payload: StandardPayload,
): Promise<QualityStandard> {
  await mockDelay(200)
  const standard = STANDARDS.find((item) => item.id === id)
  if (!standard) {
    throw new Error('质控标准不存在')
  }
  if (!payload.name.trim()) {
    throw new Error('请填写标准名称')
  }
  if (STANDARDS.some((item) => item.id !== id && item.name === payload.name.trim())) {
    throw new Error('标准名称已存在')
  }
  if (!payload.items.length || payload.items.some((item) => !item.name.trim())) {
    throw new Error('请至少填写一个检查项')
  }
  const now = formatNow()
  const items = payload.items.map((item) => {
    const itemId = item.id || itemSequence
    if (!item.id) {
      itemSequence += 1
    }
    return {
      id: itemId,
      name: item.name.trim(),
      requirement: item.requirement.trim(),
    }
  })
  standard.name = payload.name.trim()
  standard.category = payload.category
  standard.applicableScope = payload.applicableScope.trim() || '全院'
  standard.description = payload.description.trim()
  standard.targetRate = payload.targetRate
  standard.defaultLevel = payload.defaultLevel
  standard.defaultDueDays = payload.defaultDueDays
  standard.items = items
  standard.versionNo = bumpVersion(standard.versionNo)
  standard.updatedAt = now
  standard.updatedBy = '当前用户（演示）'
  STANDARD_PASSED[id] = Math.min(STANDARD_PASSED[id] ?? items.length, items.length)
  const versions = VERSIONS.get(id) ?? []
  versions.unshift({
    version: standard.versionNo,
    updatedAt: now,
    updatedBy: standard.updatedBy,
    note: payload.changeNote?.trim() || '修订检查项',
    itemCount: items.length,
  })
  VERSIONS.set(id, versions)
  return clone(standard)
}

/** 启停 / 归档标准 · PUT /qc/standards/{id}/status */
export async function mockUpdateQualityStandardStatus(
  id: number,
  status: QualityStandard['status'],
): Promise<QualityStandard> {
  await mockDelay(160)
  const standard = STANDARDS.find((item) => item.id === id)
  if (!standard) {
    throw new Error('质控标准不存在')
  }
  standard.status = status
  standard.updatedAt = formatNow()
  standard.updatedBy = '当前用户（演示）'
  return clone(standard)
}

/** 标准达标率 · GET /qc/statistics/standards */
export function getStandardComplianceRate() {
  const enabled = STANDARDS.filter((standard) => standard.status === 'enabled')
  const total = enabled.reduce((sum, standard) => sum + standard.items.length, 0)
  const passed = enabled.reduce(
    (sum, standard) => sum + Math.min(STANDARD_PASSED[standard.id] ?? 0, standard.items.length),
    0,
  )
  return {
    rate: total ? Number(((passed / total) * 100).toFixed(1)) : 0,
    passed,
    total,
  }
}

/** 标准达标率明细行 · GET /qc/statistics/standards */
export interface StandardComplianceSeed {
  id: number
  code: string
  name: string
  applicableScope: string
  targetRate: number
  checkItemCount: number
  passedItemCount: number
  updatedAt: string
}

/** 各标准的达标明细，供标准达标率接口使用 */
export function getStandardComplianceRows(): StandardComplianceSeed[] {
  return STANDARDS.filter((standard) => standard.status === 'enabled').map((standard) => ({
    id: standard.id,
    code: standard.code,
    name: standard.name,
    applicableScope: standard.applicableScope,
    targetRate: standard.targetRate,
    checkItemCount: standard.items.length,
    passedItemCount: Math.min(STANDARD_PASSED[standard.id] ?? 0, standard.items.length),
    updatedAt: standard.updatedAt,
  }))
}
