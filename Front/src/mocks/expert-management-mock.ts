import type {
  ExpertCreatePayload,
  ExpertLogQuery,
  ExpertLogRow,
  ExpertQuery,
  ExpertRow,
  ExpertStatus,
  ExpertUpdatePayload,
} from '@/features/system-config/expert-management/types/expert-management'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 专家管理演示数据（专家档案 + 登录账号 + 操作日志 三层关联）。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

/**
 * 演示环境伪加密：FNV-1a 哈希模拟密码加密存储，不落明文；
 * 正式实现应由后端 bcrypt / argon2 加盐哈希，前端不参与密码存储。
 */
function pseudoHashPassword(plain: string): string {
  let hash = 0x811C9DC5
  for (let i = 0; i < plain.length; i += 1) {
    hash ^= plain.charCodeAt(i)
    hash = Math.imul(hash, 0x01000193)
  }
  return `fnv1a-${(hash >>> 0).toString(16).padStart(8, '0')}`
}

/** 专家档案记录（账号摘要返回时动态关联） */
type ExpertRecord = Omit<ExpertRow, 'account'>

interface ExpertAccountRecord {
  id: number
  /** 关联专家 id，与专家一一对应 */
  expertId: number
  username: string
  /** 加密后的密码，不存明文 */
  passwordHash: string
  enabled: boolean
  createdAt: string
}

const experts: ExpertRecord[] = [
  {
    id: 1,
    name: '王建国',
    phone: '13900001001',
    title: 'CHIEF',
    dept: '急诊科',
    hospital: '威远县人民医院',
    specialty: '急性创伤、多发伤救治',
    province: '四川省',
    city: '内江市',
    district: '威远县',
    nationality: '中国',
    email: 'wangjg@meddemo.cn',
    remark: '县域创伤中心核心专家，周末需预约',
    status: 1,
    workStatus: 'BUSY',
    createdAt: '2025-02-10T09:00:00',
  },
  {
    id: 2,
    name: '李淑华',
    phone: '13900001002',
    title: 'DEPUTY_CHIEF',
    dept: '心血管内科',
    hospital: '威远县人民医院',
    specialty: '急性心梗、胸痛中心',
    province: '四川省',
    city: '内江市',
    district: '市中区',
    nationality: '中国',
    email: 'lish@meddemo.cn',
    remark: '胸痛中心会诊首选，响应速度快',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-02-18T09:30:00',
  },
  {
    id: 3,
    name: '陈志明',
    phone: '13900001003',
    title: 'CHIEF',
    dept: '神经内科',
    hospital: '内江市第一人民医院',
    specialty: '脑卒中溶栓取栓',
    province: '四川省',
    city: '成都市',
    district: '武侯区',
    nationality: '中国',
    email: 'chenzm@meddemo.cn',
    remark: '卒中绿色通道负责人，支持远程读片',
    status: 1,
    workStatus: 'BUSY',
    createdAt: '2025-03-05T10:00:00',
  },
  {
    id: 4,
    name: '周文丽',
    phone: '13900001004',
    title: 'ATTENDING',
    dept: '重症医学科',
    hospital: '威远县人民医院',
    specialty: '危重症监护、器官支持',
    province: '四川省',
    city: '内江市',
    district: '威远县',
    nationality: '中国',
    email: 'zhouwl@meddemo.cn',
    remark: '长期承担基层帮扶带教任务',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-03-22T14:00:00',
  },
  {
    id: 5,
    name: '赵国庆',
    phone: '13900001005',
    title: 'DEPUTY_CHIEF',
    dept: '普外科',
    hospital: '资中县人民医院',
    specialty: '急腹症、腹腔镜手术',
    province: '四川省',
    city: '资阳市',
    district: '雁江区',
    nationality: '中国',
    email: 'zhaogq@meddemo.cn',
    remark: '高危孕产妇重症救治经验丰富',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-04-11T09:00:00',
  },
  {
    id: 6,
    name: '吴雅琴',
    phone: '13900001006',
    title: 'NURSE_PRACTITIONER',
    dept: '护理部',
    hospital: '威远县人民医院',
    specialty: '急诊护理、伤口造口',
    province: '四川省',
    city: '内江市',
    district: '市中区',
    nationality: '中国',
    email: 'wuyq@meddemo.cn',
    remark: '新生儿复苏培训导师',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-05-06T09:00:00',
  },
  {
    id: 7,
    name: '孙德海',
    phone: '13900001007',
    title: 'ATTENDING',
    dept: '呼吸内科',
    hospital: '连界镇中心卫生院',
    specialty: '呼吸衰竭、呼吸支持',
    province: '四川省',
    city: '内江市',
    district: '资中县',
    nationality: '中国',
    email: 'sundh@meddemo.cn',
    remark: '严重创伤损伤控制手术方向',
    status: 1,
    workStatus: 'BUSY',
    createdAt: '2025-06-15T09:00:00',
  },
  {
    id: 8,
    name: '郑美玲',
    phone: '13900001008',
    title: 'DEPUTY_CHIEF',
    dept: '骨科',
    hospital: '威远县人民医院',
    specialty: '骨折创伤、关节损伤',
    province: '四川省',
    city: '自贡市',
    district: '大安区',
    nationality: '中国',
    email: 'zhengml@meddemo.cn',
    remark: '急诊超声（POCUS）带教专家',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-07-01T09:00:00',
  },
  {
    id: 9,
    name: '罗建军',
    phone: '13900001009',
    title: 'RESIDENT',
    dept: '急诊科',
    hospital: '威远县人民医院',
    specialty: '院前急救、复苏',
    province: '四川省',
    city: '成都市',
    district: '锦江区',
    nationality: '中国',
    email: 'luojj@meddemo.cn',
    remark: '账号暂停使用，恢复前请联系管理员',
    status: 0,
    workStatus: 'FREE',
    createdAt: '2025-08-20T09:00:00',
  },
  {
    id: 10,
    name: '黄雅芝',
    phone: '13900001010',
    title: 'CHIEF',
    dept: '儿科',
    hospital: '内江市第一人民医院',
    specialty: '小儿危重症救治',
    province: '重庆市',
    city: '重庆市',
    district: '渝中区',
    nationality: '中国',
    email: 'huangyz@meddemo.cn',
    remark: '跨院会诊请提前一天提交病历资料',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-09-12T09:00:00',
  },
  {
    id: 11,
    name: '徐海涛',
    phone: '13900001011',
    title: 'ATTENDING',
    dept: '急诊科',
    hospital: '资中县人民医院',
    specialty: '急性中毒、蛇咬伤',
    province: '四川省',
    city: '内江市',
    district: '资中县',
    nationality: '中国',
    email: 'xuht@meddemo.cn',
    remark: '擅长ECMO支持与转运监护',
    status: 1,
    workStatus: 'BUSY',
    createdAt: '2025-10-08T09:00:00',
  },
  {
    id: 12,
    name: '何静怡',
    phone: '13900001012',
    title: 'DEPUTY_CHIEF',
    dept: '妇产科',
    hospital: '威远县人民医院',
    specialty: '产科急症、高危孕产妇',
    province: '广东省',
    city: '深圳市',
    district: '南山区',
    nationality: '中国',
    email: 'hejy@meddemo.cn',
    remark: '',
    status: 1,
    workStatus: 'FREE',
    createdAt: '2025-11-15T09:00:00',
  },
]

/** 登录账号：与专家档案一一对应，密码仅存哈希 */
const accounts: ExpertAccountRecord[] = [
  { id: 1, expertId: 1, username: 'wangjg', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-02-10T09:05:00' },
  { id: 2, expertId: 2, username: 'lish', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-02-18T09:35:00' },
  { id: 3, expertId: 3, username: 'chenzm', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-03-05T10:05:00' },
  { id: 4, expertId: 4, username: 'zhouwl', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-03-22T14:05:00' },
  { id: 5, expertId: 5, username: 'zhaogq', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-04-11T09:05:00' },
  { id: 6, expertId: 6, username: 'wuyq', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-05-06T09:05:00' },
  { id: 7, expertId: 7, username: 'sundh', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-06-15T09:05:00' },
  { id: 8, expertId: 8, username: 'zhengml', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-07-01T09:05:00' },
  { id: 9, expertId: 9, username: 'luojj', passwordHash: pseudoHashPassword('expert@123'), enabled: false, createdAt: '2025-08-20T09:05:00' },
  { id: 10, expertId: 10, username: 'huangyz', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-09-12T09:05:00' },
  { id: 11, expertId: 11, username: 'xuht', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-10-08T09:05:00' },
  { id: 12, expertId: 12, username: 'hejy', passwordHash: pseudoHashPassword('expert@123'), enabled: true, createdAt: '2025-11-15T09:05:00' },
]

/** 操作日志：信息修改 / 账号变更 / 状态调整均留存 */
const logs: ExpertLogRow[] = [
  {
    id: 3,
    expertId: 1,
    expertName: '王建国',
    action: '切换工作状态',
    detail: '空闲 → 繁忙（接诊高峰）',
    operator: '系统管理员',
    createdAt: '2025-12-01T08:30:00',
  },
  {
    id: 2,
    expertId: 9,
    expertName: '罗建军',
    action: '禁用账号',
    detail: '账号 luojj 已禁用（专家同步停用）',
    operator: '系统管理员',
    createdAt: '2025-11-20T10:15:00',
  },
  {
    id: 1,
    expertId: 3,
    expertName: '陈志明',
    action: '重置密码',
    detail: '账号 chenzm 密码已重置',
    operator: '系统管理员',
    createdAt: '2025-11-10T16:40:00',
  },
]

let nextExpertId = 100
let nextAccountId = 100
let nextLogId = 1000

/** 记录操作日志，便于追溯审计 */
function addLog(expert: ExpertRecord, action: string, detail: string) {
  logs.unshift({
    id: nextLogId++,
    expertId: expert.id,
    expertName: expert.name,
    action,
    detail,
    operator: '系统管理员',
    createdAt: '2026-10-27T11:02:00',
  })
}

function accountOf(expertId: number): ExpertAccountRecord | undefined {
  return accounts.find((item) => item.expertId === expertId)
}

function findExpert(id: number): ExpertRecord {
  const expert = experts.find((row) => row.id === id)
  if (!expert) {
    throw new Error('该专家已被删除，请刷新后重试。')
  }
  return expert
}

/** 组装返回行：档案 + 关联账号摘要（一一对应） */
function toRow(record: ExpertRecord): ExpertRow {
  const account = accountOf(record.id)
  return {
    ...record,
    account: account
      ? {
          username: account.username,
          enabled: account.enabled,
          createdAt: account.createdAt,
        }
      : null,
  }
}

function matches(record: ExpertRecord, params: ExpertQuery & PageQuery) {
  const keyword = params.keyword.trim()
  const dept = params.dept.trim()
  if (
    keyword &&
    !record.name.includes(keyword) &&
    !record.phone.includes(keyword) &&
    !record.specialty.includes(keyword)
  ) {
    return false
  }
  if (dept && !record.dept.includes(dept)) {
    return false
  }
  if (params.title && record.title !== params.title) {
    return false
  }
  if (params.status !== '' && params.status !== null && record.status !== params.status) {
    return false
  }
  return true
}

export async function mockExpertList(params: ExpertQuery & PageQuery): Promise<PageData<ExpertRow>> {
  await mockDelay(300)
  const filtered = experts.filter((row) => matches(row, params))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map(toRow),
    total: filtered.length,
  }
}

export async function mockExpertDetail(id: number): Promise<ExpertRow> {
  await mockDelay(200)
  return toRow(findExpert(id))
}

export async function mockCreateExpert(payload: ExpertCreatePayload): Promise<ExpertRow> {
  await mockDelay(400)
  if (accounts.some((item) => item.username === payload.username)) {
    throw new Error('该登录账号已存在，请更换后重试。')
  }
  if (experts.some((row) => row.phone === payload.phone)) {
    throw new Error('该手机号已登记过专家，请更换后重试。')
  }
  const created: ExpertRecord = {
    id: nextExpertId++,
    name: payload.name,
    phone: payload.phone,
    title: payload.title,
    dept: payload.dept,
    hospital: payload.hospital,
    specialty: payload.specialty,
    province: payload.province,
    city: payload.city,
    district: payload.district,
    nationality: payload.nationality || '中国',
    email: payload.email,
    remark: payload.remark,
    status: 1,
    workStatus: 'FREE',
    createdAt: '2026-10-27T10:30:00',
  }
  experts.unshift(created)
  accounts.unshift({
    id: nextAccountId++,
    expertId: created.id,
    username: payload.username,
    passwordHash: pseudoHashPassword(payload.password),
    enabled: true,
    createdAt: '2026-10-27T10:30:00',
  })
  addLog(created, '新增专家', `创建档案并开通账号 ${payload.username}`)
  return toRow(created)
}

export async function mockUpdateExpert(
  id: number,
  payload: ExpertUpdatePayload,
): Promise<ExpertRow> {
  await mockDelay(300)
  const expert = findExpert(id)
  Object.assign(expert, payload)
  addLog(expert, '编辑信息', `更新基础信息：${payload.name} / ${payload.phone} / ${payload.dept || '未填科室'}`)
  return toRow(expert)
}

export async function mockDeleteExpert(id: number): Promise<void> {
  await mockDelay(300)
  const expert = findExpert(id)
  const index = experts.findIndex((row) => row.id === id)
  experts.splice(index, 1)
  const accountIndex = accounts.findIndex((item) => item.expertId === id)
  if (accountIndex !== -1) {
    accounts.splice(accountIndex, 1)
  }
  addLog(expert, '删除专家', `删除档案并同步删除关联账号 ${accountOf(id)?.username ?? '（无）'}`)
}

/** 停用 / 恢复专家，关联账号同步禁用 / 启用，保证账号与档案状态一致 */
export async function mockToggleExpertStatus(id: number, status: ExpertStatus): Promise<ExpertRow> {
  await mockDelay(300)
  const expert = findExpert(id)
  expert.status = status
  const account = accountOf(id)
  if (account) {
    account.enabled = status === 1
  }
  const action = status === 1 ? '恢复在册' : '停用专家'
  const detail =
    status === 1
      ? `专家恢复在册，账号 ${account?.username ?? '（无）'} 同步启用`
      : `专家停用，账号 ${account?.username ?? '（无）'} 同步禁用`
  addLog(expert, action, detail)
  return toRow(expert)
}

/** 手动切换工作状态：空闲 ↔ 繁忙 */
export async function mockToggleExpertWorkStatus(id: number): Promise<ExpertRow> {
  await mockDelay(250)
  const expert = findExpert(id)
  const from = expert.workStatus
  expert.workStatus = from === 'FREE' ? 'BUSY' : 'FREE'
  addLog(
    expert,
    '切换工作状态',
    `${from === 'FREE' ? '空闲' : '繁忙'} → ${expert.workStatus === 'FREE' ? '空闲' : '繁忙'}`,
  )
  return toRow(expert)
}

/** 重置账号密码：加密后存储，不落明文 */
export async function mockResetExpertPassword(id: number, password: string): Promise<void> {
  await mockDelay(300)
  const expert = findExpert(id)
  const account = accountOf(id)
  if (!account) {
    throw new Error('该专家暂无登录账号，请刷新后重试。')
  }
  account.passwordHash = pseudoHashPassword(password)
  addLog(expert, '重置密码', `账号 ${account.username} 密码已重置`)
}

/** 启用 / 禁用登录账号（仅当专家在册时可启用） */
export async function mockToggleExpertAccountEnabled(
  id: number,
  enabled: boolean,
): Promise<ExpertRow> {
  await mockDelay(300)
  const expert = findExpert(id)
  const account = accountOf(id)
  if (!account) {
    throw new Error('该专家暂无登录账号，请刷新后重试。')
  }
  if (enabled && expert.status !== 1) {
    throw new Error('专家已停用，请先恢复在册后再启用账号。')
  }
  account.enabled = enabled
  addLog(
    expert,
    enabled ? '启用账号' : '禁用账号',
    `账号 ${account.username} 已${enabled ? '启用' : '禁用'}`,
  )
  return toRow(expert)
}

export async function mockExpertLogs(
  params: ExpertLogQuery & PageQuery,
): Promise<PageData<ExpertLogRow>> {
  await mockDelay(250)
  const keyword = params.keyword.trim()
  const filtered = keyword
    ? logs.filter(
        (row) =>
          row.expertName.includes(keyword) ||
          row.action.includes(keyword) ||
          row.detail.includes(keyword),
      )
    : logs
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map((row) => ({ ...row })),
    total: filtered.length,
  }
}
