import type {
  DepartmentChiefOption,
  DepartmentCreatePayload,
  DepartmentDetail,
  DepartmentOrgOption,
  DepartmentQuery,
  DepartmentRow,
  DepartmentStatus,
  DepartmentType,
  DepartmentUpdatePayload,
} from '@/features/system-config/department-management/types/department'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 科室管理演示数据。
 * 字段按接口文档 06 §4.13 组织，仅用于页面演示，接口就绪后整体替换。
 */

const ORGS: DepartmentOrgOption[] = [
  { id: '10001', name: '四川大学华西医院' },
  { id: '10002', name: '威远县人民医院' },
  { id: '10003', name: '内江市第一人民医院' },
]

const CHIEFS: Record<string, DepartmentChiefOption[]> = {
  '10001': [
    { id: '50001', name: '周杰' },
    { id: '50002', name: '康焰' },
    { id: '50003', name: '陈茂' },
    { id: '50004', name: '刘鸣' },
    { id: '50005', name: '罗成' },
    { id: '50006', name: '刘颖' },
    { id: '50007', name: '吴霞' },
    { id: '50008', name: '李娜' },
    { id: '50009', name: '刘洋' },
    { id: '50010', name: '高峰' },
  ],
  '10002': [
    { id: '60001', name: '冯建军' },
    { id: '60002', name: '张佳美' },
    { id: '60003', name: '郭庆南' },
    { id: '60004', name: '王志强' },
    { id: '60005', name: '黄伟' },
    { id: '60006', name: '马骏' },
    { id: '60007', name: '孙丽' },
  ],
  '10003': [
    { id: '70001', name: '曹诚俊' },
    { id: '70002', name: '魏铭' },
    { id: '70003', name: '邓勇' },
    { id: '70004', name: '周明' },
    { id: '70005', name: '罗成' },
    { id: '70006', name: '刘颖' },
  ],
}

type DepartmentSeed = [
  id: string,
  orgId: string,
  name: string,
  code: string,
  type: DepartmentType,
  chiefId: string,
  memberCount: number,
  sortNo: number,
  status: DepartmentStatus,
  description: string,
]

const DEPARTMENT_SEEDS: DepartmentSeed[] = [
  [
    '20011',
    '10001',
    '急诊科',
    'EMERGENCY',
    'CLINICAL',
    '50001',
    120,
    10,
    'ENABLED',
    '承担院前急救与院内急诊接诊。',
  ],
  [
    '20012',
    '10001',
    '重症医学科',
    'ICU',
    'CLINICAL',
    '50002',
    180,
    20,
    'ENABLED',
    '收治各类危重症患者，承担全院重症救治。',
  ],
  [
    '20013',
    '10001',
    '心血管内科',
    'CARDIOLOGY',
    'CLINICAL',
    '50003',
    85,
    30,
    'ENABLED',
    '冠心病、心律失常与心力衰竭诊疗。',
  ],
  [
    '20014',
    '10001',
    '神经内科',
    'NEUROLOGY',
    'CLINICAL',
    '50004',
    60,
    40,
    'ENABLED',
    '脑血管病与神经系统疾病诊疗。',
  ],
  [
    '20015',
    '10001',
    '医学影像科',
    'RADIOLOGY',
    'MEDICAL_TECH',
    '50005',
    18,
    50,
    'ENABLED',
    'CT、MRI 与 X 线检查。',
  ],
  [
    '20016',
    '10001',
    '检验科',
    'LABORATORY',
    'MEDICAL_TECH',
    '50006',
    16,
    60,
    'ENABLED',
    '临床检验与输血相关检测。',
  ],
  [
    '20017',
    '10001',
    '护理部',
    'NURSING_DEPT',
    'NURSING',
    '50007',
    210,
    70,
    'ENABLED',
    '统筹全院护理单元与护理质量管理。',
  ],
  [
    '20018',
    '10001',
    '医务部',
    'MEDICAL_AFFAIRS',
    'ADMIN',
    '50008',
    12,
    80,
    'ENABLED',
    '医疗质量管理与医师执业管理。',
  ],
  [
    '20019',
    '10001',
    '信息中心',
    'IT_CENTER',
    'ADMIN',
    '50009',
    8,
    90,
    'DISABLED',
    '负责院内信息系统建设与运维。',
  ],
  [
    '20020',
    '10001',
    '康复医学科',
    'REHABILITATION',
    'CLINICAL',
    '50010',
    24,
    100,
    'ENABLED',
    '早期康复、物理治疗与作业治疗。',
  ],
  [
    '20021',
    '10002',
    '急诊科',
    'WY_EMERGENCY',
    'CLINICAL',
    '60001',
    32,
    10,
    'ENABLED',
    '县域急诊急救与院前衔接。',
  ],
  [
    '20022',
    '10002',
    '神经内科',
    'WY_NEUROLOGY',
    'CLINICAL',
    '60002',
    18,
    20,
    'ENABLED',
    '脑血管病规范化诊疗。',
  ],
  [
    '20023',
    '10002',
    '重症医学科',
    'WY_ICU',
    'CLINICAL',
    '60003',
    24,
    30,
    'ENABLED',
    '县域急危重症集中救治。',
  ],
  [
    '20024',
    '10002',
    '心血管内科',
    'WY_CARDIOLOGY',
    'CLINICAL',
    '60004',
    16,
    40,
    'ENABLED',
    '胸痛中心建设与心血管疾病诊疗。',
  ],
  [
    '20025',
    '10002',
    '医学影像科',
    'WY_RADIOLOGY',
    'MEDICAL_TECH',
    '60005',
    10,
    50,
    'ENABLED',
    '常规影像检查与远程阅片。',
  ],
  [
    '20026',
    '10002',
    '药剂科',
    'WY_PHARMACY',
    'MEDICAL_TECH',
    '60006',
    14,
    60,
    'DISABLED',
    '药品调剂与临床药学服务。',
  ],
  [
    '20027',
    '10003',
    '急诊科',
    'NJ_EMERGENCY',
    'CLINICAL',
    '70001',
    40,
    10,
    'ENABLED',
    '地市级急诊急救中心。',
  ],
  [
    '20028',
    '10003',
    '心血管内科',
    'NJ_CARDIOLOGY',
    'CLINICAL',
    '70002',
    28,
    20,
    'ENABLED',
    '区域胸痛中心与心血管介入诊疗。',
  ],
  [
    '20029',
    '10003',
    '神经内科',
    'NJ_NEUROLOGY',
    'CLINICAL',
    '70003',
    22,
    30,
    'ENABLED',
    '卒中中心与神经系统疾病诊疗。',
  ],
  [
    '20030',
    '10003',
    '重症医学科',
    'NJ_ICU',
    'CLINICAL',
    '70004',
    36,
    40,
    'ENABLED',
    '区域重症救治与转诊承接。',
  ],
  [
    '20031',
    '10003',
    '医学影像科',
    'NJ_RADIOLOGY',
    'MEDICAL_TECH',
    '70005',
    18,
    50,
    'ENABLED',
    '影像检查与远程会诊支持。',
  ],
  [
    '20032',
    '10003',
    '检验科',
    'NJ_LABORATORY',
    'MEDICAL_TECH',
    '70006',
    16,
    60,
    'ENABLED',
    '临床检验与区域检验结果互认。',
  ],
]

function chiefName(orgId: string, chiefId: string | null): string | null {
  if (!chiefId) {
    return null
  }
  return CHIEFS[orgId]?.find((chief) => chief.id === chiefId)?.name ?? null
}

const departments: DepartmentDetail[] = DEPARTMENT_SEEDS.map(
  ([id, orgId, name, code, type, chiefId, memberCount, sortNo, status, description], index) => ({
    id,
    orgId,
    orgName: ORGS.find((org) => org.id === orgId)?.name ?? null,
    name,
    code,
    type,
    chiefId,
    chiefName: chiefName(orgId, chiefId),
    isPublic: false,
    isWorkUnit: false,
    memberCount,
    sortNo,
    status,
    description,
    version: index % 3,
    createdAt: '2025-01-08 09:00:00',
    updatedAt: '2026-10-26 15:20:00',
  }),
)

let nextId = 30001

function nowText(): string {
  const date = new Date()
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
}

function toRow(department: DepartmentDetail): DepartmentRow {
  return {
    id: department.id,
    orgId: department.orgId,
    orgName: department.orgName,
    name: department.name,
    code: department.code,
    type: department.type,
    chiefId: department.chiefId,
    chiefName: department.chiefName,
    isPublic: department.isPublic,
    isWorkUnit: department.isWorkUnit,
    memberCount: department.memberCount,
    sortNo: department.sortNo,
    status: department.status,
    createdAt: department.createdAt,
    updatedAt: department.updatedAt,
  }
}

function matches(department: DepartmentDetail, params: DepartmentQuery): boolean {
  if (department.orgId !== params.orgId) {
    return false
  }
  const keyword = params.keyword.trim().toLowerCase()
  if (
    keyword &&
    !department.name.toLowerCase().includes(keyword) &&
    !(department.code?.toLowerCase().includes(keyword) ?? false)
  ) {
    return false
  }
  if (params.type && department.type !== params.type) {
    return false
  }
  if (params.status && department.status !== params.status) {
    return false
  }
  return true
}

export async function mockDepartmentOrgs(): Promise<DepartmentOrgOption[]> {
  await mockDelay(150)
  return ORGS.map((org) => ({ ...org }))
}

export async function mockDepartmentChiefs(orgId: string): Promise<DepartmentChiefOption[]> {
  await mockDelay(150)
  return (CHIEFS[orgId] ?? []).map((chief) => ({ ...chief }))
}

export async function mockDepartmentList(
  params: DepartmentQuery & PageQuery,
): Promise<PageData<DepartmentRow>> {
  await mockDelay(300)
  const filtered = departments
    .filter((department) => matches(department, params))
    .sort((left, right) => left.sortNo - right.sortNo || left.name.localeCompare(right.name))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map(toRow),
    total: filtered.length,
  }
}

export async function mockDepartmentDetail(id: string): Promise<DepartmentDetail> {
  await mockDelay(200)
  const department = departments.find((row) => row.id === id)
  if (!department) {
    throw new Error('科室不存在')
  }
  return { ...department }
}

export async function mockCreateDepartment(
  orgId: string,
  payload: DepartmentCreatePayload,
): Promise<DepartmentDetail> {
  await mockDelay(400)
  const org = ORGS.find((row) => row.id === orgId)
  if (!org) {
    throw new Error('所属机构不存在')
  }
  const code = payload.code?.trim() || null
  if (code && departments.some((row) => row.orgId === orgId && row.code === code)) {
    throw new Error(`科室编码 ${code} 已被占用`)
  }
  const now = nowText()
  const created: DepartmentDetail = {
    id: String(nextId++),
    orgId,
    orgName: org.name,
    name: payload.name.trim(),
    code,
    type: payload.type,
    chiefId: payload.chiefId ?? null,
    chiefName: chiefName(orgId, payload.chiefId ?? null),
    isPublic: payload.isPublic,
    isWorkUnit: payload.isWorkUnit,
    memberCount: 0,
    sortNo: payload.sortNo ?? 0,
    status: 'ENABLED',
    description: payload.description?.trim() || null,
    version: 0,
    createdAt: now,
    updatedAt: now,
  }
  departments.push(created)
  return { ...created }
}

export async function mockUpdateDepartment(
  id: string,
  payload: DepartmentUpdatePayload,
): Promise<DepartmentDetail> {
  await mockDelay(300)
  const department = departments.find((row) => row.id === id)
  if (!department) {
    throw new Error('科室不存在')
  }
  if (department.version !== payload.version) {
    throw new Error('科室信息已被他人修改，请刷新后重试')
  }
  department.name = payload.name.trim()
  department.type = payload.type
  department.chiefId = payload.chiefId
  department.chiefName = chiefName(department.orgId, payload.chiefId)
  department.isPublic = payload.isPublic
  department.isWorkUnit = payload.isWorkUnit
  department.sortNo = payload.sortNo
  department.description = payload.description.trim() || null
  department.version += 1
  department.updatedAt = nowText()
  return { ...department }
}

export async function mockToggleDepartmentStatus(
  id: string,
  status: DepartmentStatus,
): Promise<DepartmentRow> {
  await mockDelay(300)
  const department = departments.find((row) => row.id === id)
  if (!department) {
    throw new Error('科室不存在')
  }
  if (department.status === status) {
    return toRow(department)
  }
  if (status === 'DISABLED' && department.memberCount > 0) {
    throw new Error('该科室仍有在职成员，请先转移成员后再停用')
  }
  department.status = status
  department.version += 1
  department.updatedAt = nowText()
  return toRow(department)
}
