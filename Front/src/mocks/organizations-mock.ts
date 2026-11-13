import type {
  CooperationType,
  MemberStatus,
  OrgCooperationRecord,
  OrgCreatePayload,
  OrgDepartment,
  OrgDepartmentPayload,
  OrgDepartmentQuery,
  OrgDetail,
  OrgMember,
  OrgMemberQuery,
  OrgQuery,
  OrgRecordQuery,
  OrgRow,
  OrgUpdatePayload,
  OrgVerifyStatus,
} from '@/features/county-critical-care/organizations/types/organizations'
import type { PageData } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 协作机构演示数据。
 * 字段按后端接口口径组织，仅用于页面演示，接口就绪后整体替换。
 */

const ORGANIZATIONS: OrgDetail[] = [
  {
    id: 'org-ch',
    name: '德赫村卫生室',
    shortName: '德赫村',
    level: 'PRIMARY',
    location: '威远县 · 山王镇德赫村',
    online: true,
    verifyStatus: 'PENDING',
    code: 'ORG-CH-001',
    address: '四川省内江市威远县山王镇德赫村',
    contactName: '汤明',
    contactPhone: '13800001001',
    bedCount: 2,
    description: '村卫生室承担常见病首诊、慢病随访与上级医院转诊衔接。',
    createdAt: '2024-03-12',
  },
  {
    id: 'org-qx',
    name: '清溪镇卫生院',
    shortName: '清溪镇',
    level: 'PRIMARY',
    location: '威远县 · 清溪镇',
    online: true,
    verifyStatus: 'VERIFIED',
    code: 'ORG-QX-002',
    address: '四川省内江市威远县清溪镇卫生院',
    contactName: '王秀兰',
    contactPhone: '13800001002',
    bedCount: 36,
    description: '镇级基层医疗机构，承担急诊急救、慢病管理与基本公共卫生服务。',
    createdAt: '2023-08-20',
  },
  {
    id: 'org-wy',
    name: '威远县人民医院',
    shortName: '威远县医院',
    level: 'SECONDARY',
    location: '内江市 · 威远县',
    online: true,
    verifyStatus: 'VERIFIED',
    code: 'ORG-WY-003',
    address: '四川省内江市威远县严陵镇人民医院路',
    contactName: '冯建军',
    contactPhone: '13800001003',
    bedCount: 620,
    description: '县域医疗中心，牵头县域急危重症救治与基层远程协作。',
    createdAt: '2022-05-16',
  },
  {
    id: 'org-nj1',
    name: '内江市第一人民医院',
    shortName: '内江一院',
    level: 'TERTIARY',
    location: '内江市 · 市中区',
    online: true,
    verifyStatus: 'VERIFIED',
    code: 'ORG-NJ-004',
    address: '四川省内江市市中区交通路',
    contactName: '曹诚俊',
    contactPhone: '13800001004',
    bedCount: 1800,
    description: '地市级三级综合医院，承担区域疑难重症转诊与基层培训。',
    createdAt: '2021-09-01',
  },
  {
    id: 'org-hx',
    name: '四川大学华西医院',
    shortName: '华西医院',
    level: 'TERTIARY',
    location: '成都市 · 武侯区',
    online: true,
    verifyStatus: 'PENDING',
    code: 'ORG-HX-005',
    address: '四川省成都市武侯区国学巷 37 号',
    contactName: '周杰',
    contactPhone: '13800001005',
    bedCount: 4300,
    description: '国家级医学中心，为协作网络提供远程会诊、专家巡诊与教学培训支持。',
    createdAt: '2020-01-06',
  },
]

function toRow(org: OrgDetail): OrgRow {
  return {
    id: org.id,
    name: org.name,
    shortName: org.shortName,
    level: org.level,
    location: org.location,
    online: org.online,
    verifyStatus: org.verifyStatus,
  }
}

type DeptSeed = [
  id: string,
  name: string,
  chief: string,
  memberCount: number,
  qualification: string,
]

const DEPT_SEEDS: Record<string, DeptSeed[]> = {
  'org-ch': [
    ['ch-dept-1', '全科诊室', '汤明', 4, '已设科室'],
    ['ch-dept-2', '妇幼保健', '陈丽', 2, '已设科室'],
  ],
  'org-qx': [
    ['qx-dept-1', '急诊医学科', '王秀兰', 8, '已设科室'],
    ['qx-dept-2', '综合内科', '李国梁', 6, '已设科室'],
    ['qx-dept-3', '外科', '刘洪', 4, '已设科室'],
    ['qx-dept-4', '妇产科', '孙敏', 5, '已设科室'],
    ['qx-dept-5', '中医科', '李雪梅', 5, '已设科室'],
  ],
  'org-wy': [
    ['wy-dept-1', '急诊科', '冯建军', 32, '已设科室'],
    ['wy-dept-2', '神经内科', '张佳美', 18, '已设科室'],
    ['wy-dept-3', '重症医学科', '郭庆南', 24, '已设科室'],
    ['wy-dept-4', '心血管内科', '王志强', 16, '已设科室'],
    ['wy-dept-5', '呼吸与危重症科', '周强', 14, '已设科室'],
    ['wy-dept-6', '普通外科', '刘明', 16, '已设科室'],
    ['wy-dept-7', '骨科', '郑浩', 12, '已设科室'],
    ['wy-dept-8', '妇科', '王丽', 14, '已设科室'],
    ['wy-dept-9', '儿科', '孙丽', 12, '已设科室'],
    ['wy-dept-10', '影像科', '黄伟', 10, '已设科室'],
    ['wy-dept-11', '检验医学科', '徐明', 8, '已设科室'],
    ['wy-dept-12', '麻醉科', '杨帆', 10, '已设科室'],
    ['wy-dept-13', '药剂科', '马骏', 14, '已设科室'],
    ['wy-dept-14', '康复医学科', '高峰', 10, '已设科室'],
  ],
  'org-nj1': [
    ['nj1-dept-1', '急诊科', '曹诚俊', 40, '国家临床重点专科'],
    ['nj1-dept-2', '心血管内科', '魏铭', 28, '已设科室'],
    ['nj1-dept-3', '神经内科', '邓勇', 22, '已设科室'],
    ['nj1-dept-4', '重症医学科', '周明', 36, '已设科室'],
    ['nj1-dept-5', '医学影像科', '罗成', 18, '已设科室'],
    ['nj1-dept-6', '检验科', '刘颖', 16, '已设科室'],
  ],
  'org-hx': [
    ['hx-dept-1', '急诊科', '周杰', 120, '国家临床重点专科'],
    ['hx-dept-2', 'ICU', '康焰', 180, '国家临床重点专科'],
    ['hx-dept-3', '心血管内科', '陈茂', 85, '国家临床重点专科'],
  ],
}

const DEPARTMENTS: OrgDepartment[] = Object.entries(DEPT_SEEDS).flatMap(([orgId, seeds]) =>
  seeds.map(([id, name, chief, memberCount, qualification], index) => ({
    id,
    orgId,
    name,
    chief,
    memberCount,
    qualification,
    remark: '',
    status:
      index === seeds.length - 1 && (orgId === 'org-qx' || orgId === 'org-wy')
        ? 'DISABLED'
        : 'ENABLED',
    createdAt: `2024-0${(index % 8) + 1}-1${index % 9}`,
  })),
)

const SURNAMES = [
  '张',
  '王',
  '李',
  '赵',
  '刘',
  '陈',
  '杨',
  '黄',
  '周',
  '吴',
  '徐',
  '孙',
  '胡',
  '朱',
  '高',
  '林',
  '何',
  '郭',
  '马',
  '罗',
]
const GIVEN_NAMES = [
  '伟',
  '芳',
  '娜',
  '敏',
  '静',
  '丽',
  '强',
  '磊',
  '军',
  '洋',
  '勇',
  '艳',
  '杰',
  '娟',
  '涛',
  '明',
  '超',
  '霞',
  '平',
  '刚',
]

let memberSeq = 0

function createMembers(dept: OrgDepartment): OrgMember[] {
  return Array.from({ length: dept.memberCount }, (_, index) => {
    memberSeq += 1
    const seq = memberSeq
    return {
      id: `${dept.id}-m-${index + 1}`,
      orgId: dept.orgId,
      departmentId: dept.id,
      departmentName: dept.name,
      name: `${SURNAMES[seq % SURNAMES.length]}${GIVEN_NAMES[(seq * 3) % GIVEN_NAMES.length]}`,
      title: index === 0 ? '科主任' : index < 3 ? '主治医师' : '医师',
      phone: `138${String(20000000 + seq).slice(-8)}`,
      joinedAt: `20${24 + (seq % 3)}-${String((seq % 12) + 1).padStart(2, '0')}-${String((seq % 27) + 1).padStart(2, '0')}`,
      status: 'ACTIVE',
      isExpert: index === 0,
    }
  })
}

const MEMBERS: OrgMember[] = DEPARTMENTS.flatMap(createMembers)
MEMBERS.forEach((member, index) => {
  member.status = index % 8 === 0 ? 'INACTIVE' : 'ACTIVE'
})

const RECORD_TOTALS: Record<string, number> = {
  'org-ch': 6,
  'org-qx': 9,
  'org-wy': 24,
  'org-nj1': 14,
  'org-hx': 0,
}

const RECORD_TEMPLATES: Array<{
  type: CooperationType
  partnerOrg: string
  summary: string
  cases?: number
}> = [
  {
    type: 'CONSULTATION',
    partnerOrg: '四川大学华西医院',
    summary: '急性胸痛患者心电图远程判读',
    cases: 2,
  },
  {
    type: 'TRANSFER',
    partnerOrg: '内江市第一人民医院',
    summary: '转诊脑卒中患者至上级卒中中心',
    cases: 1,
  },
  {
    type: 'TRAINING',
    partnerOrg: '四川大学华西医院',
    summary: '基层急危重症识别与处置培训',
    cases: 12,
  },
  {
    type: 'SUPPORT',
    partnerOrg: '四川大学华西医院',
    summary: '华西专家团队现场巡诊指导',
    cases: 8,
  },
  {
    type: 'CONSULTATION',
    partnerOrg: '内江市第一人民医院',
    summary: '多发伤患者多学科远程会诊',
    cases: 1,
  },
  { type: 'TRANSFER', partnerOrg: '威远县人民医院', summary: '下转康复期患者至基层随访', cases: 1 },
]

const RECORDS: OrgCooperationRecord[] = ORGANIZATIONS.flatMap((org) => {
  const total = RECORD_TOTALS[org.id] ?? 0
  return Array.from({ length: total }, (_, index) => {
    const template = RECORD_TEMPLATES[(index + org.id.length) % RECORD_TEMPLATES.length]
    return {
      id: `${org.id}-rec-${index + 1}`,
      orgId: org.id,
      type: template.type,
      partnerOrg: template.partnerOrg,
      time: `2026-10-${String(28 - (index % 28)).padStart(2, '0')} ${String(9 + (index % 9)).padStart(2, '0')}:${index % 2 === 0 ? '30' : '10'}`,
      summary: template.summary,
      cases: template.cases,
    }
  })
})

let nextDeptSeq = 900

function paginate<T>(rows: T[], pageNum: number, pageSize: number): PageData<T> {
  const start = (pageNum - 1) * pageSize
  return { list: rows.slice(start, start + pageSize), total: rows.length }
}

/** 协作机构主列表 · GET /orgs（关键字 / 级别 / 核实状态筛选与服务端分页） */
export async function mockOrgs(query: OrgQuery): Promise<PageData<OrgRow>> {
  await mockDelay(200)
  const keyword = query.keyword.trim()
  const filtered = ORGANIZATIONS.filter((org) => {
    if (query.level && org.level !== query.level) {
      return false
    }
    if (query.verifyStatus && org.verifyStatus !== query.verifyStatus) {
      return false
    }
    if (!keyword) {
      return true
    }
    return [org.name, org.shortName, org.location].some((value) => value.includes(keyword))
  })
  const page = paginate(filtered, query.pageNum, query.pageSize)
  return { list: page.list.map(toRow), total: page.total }
}

/** 机构详情 · GET /orgs/{orgId} */
export async function mockOrgDetail(orgId: string): Promise<OrgDetail> {
  await mockDelay(220)
  const org = ORGANIZATIONS.find((item) => item.id === orgId)
  if (!org) {
    throw new Error('机构不存在或已被删除。')
  }
  return { ...org }
}

/** 修改机构 · PUT /orgs/{orgId} */
export async function mockUpdateOrg(orgId: string, payload: OrgUpdatePayload): Promise<OrgDetail> {
  await mockDelay(350)
  const org = ORGANIZATIONS.find((item) => item.id === orgId)
  if (!org) {
    throw new Error('机构不存在或已被删除。')
  }
  Object.assign(org, payload)
  return { ...org }
}

/** 新增机构 · POST /orgs（新机构默认待核实、离线） */
export async function mockCreateOrg(payload: OrgCreatePayload): Promise<OrgRow> {
  await mockDelay(350)
  const created: OrgDetail = {
    id: `org-new-${Date.now()}`,
    ...payload,
    online: false,
    verifyStatus: 'PENDING',
    code: `ORG-NEW-${String(ORGANIZATIONS.length + 1).padStart(3, '0')}`,
    createdAt: new Date().toISOString().slice(0, 10),
  }
  ORGANIZATIONS.unshift(created)
  return toRow(created)
}

/** 机构核实状态变更 · POST /orgs/{orgId}/verify */
export async function mockVerifyOrg(orgId: string, status: OrgVerifyStatus): Promise<void> {
  await mockDelay(300)
  const org = ORGANIZATIONS.find((item) => item.id === orgId)
  if (!org) {
    throw new Error('机构不存在或已被删除。')
  }
  org.verifyStatus = status
}

/** 科室列表 · GET /departments */
export async function mockDepartments(query: OrgDepartmentQuery): Promise<PageData<OrgDepartment>> {
  await mockDelay(220)
  const keyword = query.keyword.trim()
  const filtered = DEPARTMENTS.filter((dept) => {
    if (dept.orgId !== query.orgId) {
      return false
    }
    if (query.status && dept.status !== query.status) {
      return false
    }
    if (!keyword) {
      return true
    }
    return dept.name.includes(keyword) || dept.chief.includes(keyword)
  })
  const page = paginate(filtered, query.pageNum, query.pageSize)
  return { list: page.list.map((dept) => ({ ...dept })), total: page.total }
}

/** 科室详情 · GET /departments/{id} */
export async function mockDepartmentDetail(id: string): Promise<OrgDepartment> {
  await mockDelay(220)
  const dept = DEPARTMENTS.find((item) => item.id === id)
  if (!dept) {
    throw new Error('科室不存在或已被删除。')
  }
  return { ...dept }
}

/** 新增科室 · POST /orgs/{orgId}/departments */
export async function mockCreateDepartment(
  orgId: string,
  payload: OrgDepartmentPayload,
): Promise<OrgDepartment> {
  await mockDelay(350)
  const org = ORGANIZATIONS.find((item) => item.id === orgId)
  if (!org) {
    throw new Error('机构不存在或已被删除。')
  }
  const created: OrgDepartment = {
    id: `${orgId}-dept-${nextDeptSeq++}`,
    orgId,
    ...payload,
    createdAt: '2026-10-29',
  }
  DEPARTMENTS.push(created)
  MEMBERS.push(...createMembers(created))
  return { ...created }
}

/** 修改科室 · PUT /departments/{id} */
export async function mockUpdateDepartment(
  id: string,
  payload: OrgDepartmentPayload,
): Promise<OrgDepartment> {
  await mockDelay(350)
  const dept = DEPARTMENTS.find((item) => item.id === id)
  if (!dept) {
    throw new Error('科室不存在或已被删除。')
  }
  const needRebuild = dept.memberCount !== payload.memberCount
  Object.assign(dept, payload)
  for (const member of MEMBERS) {
    if (member.departmentId === dept.id) {
      member.departmentName = dept.name
    }
  }
  if (needRebuild) {
    for (let index = MEMBERS.length - 1; index >= 0; index -= 1) {
      if (MEMBERS[index].departmentId === dept.id) {
        MEMBERS.splice(index, 1)
      }
    }
    MEMBERS.push(...createMembers(dept))
  }
  return { ...dept }
}

/** 停用科室 · POST /departments/{id}/disable */
export async function mockDisableDepartment(id: string): Promise<void> {
  await mockDelay(300)
  const dept = DEPARTMENTS.find((item) => item.id === id)
  if (!dept) {
    throw new Error('科室不存在或已被删除。')
  }
  dept.status = 'DISABLED'
}

/** 机构成员列表 · GET /orgs/{orgId}/members */
export async function mockOrgMembers(query: OrgMemberQuery): Promise<PageData<OrgMember>> {
  await mockDelay(220)
  const keyword = query.keyword.trim()
  const filtered = MEMBERS.filter((member) => {
    if (member.orgId !== query.orgId) {
      return false
    }
    if (query.status && member.status !== query.status) {
      return false
    }
    if (query.expert === 'YES' && !member.isExpert) {
      return false
    }
    if (query.expert === 'NO' && member.isExpert) {
      return false
    }
    if (!keyword) {
      return true
    }
    return [member.name, member.phone, member.departmentName].some((value) =>
      value.includes(keyword),
    )
  })
  const page = paginate(filtered, query.pageNum, query.pageSize)
  return { list: page.list.map((member) => ({ ...member })), total: page.total }
}

/** 批量设置成员在职状态 · POST /orgs/{orgId}/members/status */
export async function mockBatchMemberStatus(ids: string[], status: MemberStatus): Promise<void> {
  await mockDelay(320)
  for (const id of ids) {
    const member = MEMBERS.find((item) => item.id === id)
    if (member) {
      member.status = status
    }
  }
}

/** 协作记录列表 · GET /orgs/{orgId}/records */
export async function mockCooperationRecords(
  query: OrgRecordQuery,
): Promise<PageData<OrgCooperationRecord>> {
  await mockDelay(220)
  const filtered = RECORDS.filter((record) => {
    if (record.orgId !== query.orgId) {
      return false
    }
    return !query.type || record.type === query.type
  })
  const page = paginate(filtered, query.pageNum, query.pageSize)
  return { list: page.list.map((record) => ({ ...record })), total: page.total }
}
