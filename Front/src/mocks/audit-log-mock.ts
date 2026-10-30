import type {
  AuditLogQuery,
  AuditLogRow,
  AuditResult,
  AuditRiskLevel,
  AuditStats,
  LoginLogRow,
} from '@/features/system-config/audit-log/types/audit-log'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 操作审计日志演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

interface OperatorSeed {
  operatorName: string
  operatorAccount: string
  dept: string
}

interface ActionSeed {
  module: string
  action: string
  riskLevel: AuditRiskLevel
}

const OPERATORS: OperatorSeed[] = [
  { operatorName: '张伟', operatorAccount: 'zhangwei', dept: '急诊科' },
  { operatorName: '李娜', operatorAccount: 'lina', dept: '信息中心' },
  { operatorName: '王强', operatorAccount: 'wangqiang', dept: '医务部' },
  { operatorName: '陈静', operatorAccount: 'chenjing', dept: '护理部' },
  { operatorName: '刘洋', operatorAccount: 'liuyang', dept: '系统管理员' },
  { operatorName: '赵敏', operatorAccount: 'zhaomin', dept: '质控科' },
]

const ACTIONS: ActionSeed[] = [
  { module: '患者管理', action: '删除患者档案', riskLevel: 'danger' },
  { module: '患者管理', action: '修改患者基本信息', riskLevel: 'sensitive' },
  { module: '患者管理', action: '查看患者详情', riskLevel: 'normal' },
  { module: '急救调度', action: '关闭急救事件', riskLevel: 'danger' },
  { module: '急救调度', action: '删除急救事件', riskLevel: 'danger' },
  { module: '远程会诊', action: '发起远程会诊', riskLevel: 'sensitive' },
  { module: '远程会诊', action: '上传会诊资料', riskLevel: 'normal' },
  { module: '系统配置', action: '修改外部系统接入配置', riskLevel: 'danger' },
  { module: '基础设置', action: '删除基础设置项', riskLevel: 'danger' },
  { module: '基础设置', action: '新增基础设置项', riskLevel: 'sensitive' },
  { module: '用户权限', action: '重置用户密码', riskLevel: 'danger' },
  { module: '用户权限', action: '分配角色权限', riskLevel: 'danger' },
  { module: '设备管理', action: '解绑床旁设备', riskLevel: 'sensitive' },
  { module: '设备管理', action: '绑定床旁设备', riskLevel: 'normal' },
]

function datetime(day: number, hour: number, minute: number, second: number): string {
  const pad = (value: number) => String(value).padStart(2, '0')
  return `2026-10-${pad(day)}T${pad(hour)}:${pad(minute)}:${pad(second)}`
}

const rows: AuditLogRow[] = Array.from({ length: 60 }, (_, index) => {
  const operator = OPERATORS[index % OPERATORS.length]
  const template = ACTIONS[index % ACTIONS.length]
  const result: AuditResult = index % 13 === 0 ? 'failed' : 'success'
  return {
    id: index + 1,
    operatorName: operator.operatorName,
    operatorAccount: operator.operatorAccount,
    dept: operator.dept,
    module: template.module,
    action: template.action,
    riskLevel: template.riskLevel,
    result,
    ip: `10.24.${(index % 48) + 1}.${((index * 5) % 254) + 1}`,
    operatedAt: datetime(27 - (index % 7), 8 + (index % 12), (index * 7) % 60, (index * 13) % 60),
    detail: `${operator.operatorName}（${operator.operatorAccount}）在「${template.module}」模块执行「${template.action}」，操作对象编号 ${1000 + index}。`,
  }
})

function matches(row: AuditLogRow, params: AuditLogQuery & PageQuery) {
  const keyword = params.keyword.trim()
  if (
    keyword &&
    !row.operatorName.includes(keyword) &&
    !row.operatorAccount.includes(keyword) &&
    !row.action.includes(keyword)
  ) {
    return false
  }
  if (params.module && row.module !== params.module) {
    return false
  }
  if (params.riskLevel && row.riskLevel !== params.riskLevel) {
    return false
  }
  if (params.result && row.result !== params.result) {
    return false
  }
  const range = params.dateRange ?? []
  const [start, end] = range
  const day = row.operatedAt.slice(0, 10)
  if (start && day < start) {
    return false
  }
  if (end && day > end) {
    return false
  }
  return true
}

export async function mockAuditList(
  params: AuditLogQuery & PageQuery,
): Promise<PageData<AuditLogRow>> {
  await mockDelay(300)
  const filtered = rows.filter((row) => matches(row, params))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map((row) => ({ ...row })),
    total: filtered.length,
  }
}

export async function mockAuditStats(): Promise<AuditStats> {
  await mockDelay(200)
  return {
    total: rows.length,
    danger: rows.filter((row) => row.riskLevel === 'danger').length,
    sensitive: rows.filter((row) => row.riskLevel === 'sensitive').length,
    failed: rows.filter((row) => row.result === 'failed').length,
  }
}

const LOGIN_LOGS: LoginLogRow[] = [
  {
    id: 1,
    account: 'zhangwei',
    name: '张伟',
    type: 'LOGIN_SUCCESS',
    reason: '',
    ip: '10.24.1.10',
    device: 'Chrome / Windows',
    loginAt: '2026-10-29T08:32:10',
  },
  {
    id: 2,
    account: 'lina',
    name: '李娜',
    type: 'LOGIN_SUCCESS',
    reason: '',
    ip: '10.24.1.22',
    device: 'Edge / Windows',
    loginAt: '2026-10-29T08:30:55',
  },
  {
    id: 3,
    account: 'wangqiang',
    name: '王强',
    type: 'LOGIN_FAILED',
    reason: '密码错误',
    ip: '10.24.2.8',
    device: 'Chrome / Windows',
    loginAt: '2026-10-29T08:28:41',
  },
  {
    id: 4,
    account: 'chenjing',
    name: '陈静',
    type: 'LOGIN_SUCCESS',
    reason: '',
    ip: '10.24.3.15',
    device: 'App / Android',
    loginAt: '2026-10-29T07:55:02',
  },
  {
    id: 5,
    account: 'liuyang',
    name: '刘洋',
    type: 'LOGOUT',
    reason: '',
    ip: '10.24.1.5',
    device: 'Chrome / Windows',
    loginAt: '2026-10-28T22:10:33',
  },
  {
    id: 6,
    account: 'zhaomin',
    name: '赵敏',
    type: 'LOGIN_SUCCESS',
    reason: '',
    ip: '10.24.2.31',
    device: 'Safari / macOS',
    loginAt: '2026-10-28T18:44:20',
  },
  {
    id: 7,
    account: 'sunli',
    name: '孙丽',
    type: 'REFRESH_FAILED',
    reason: '令牌已失效',
    ip: '10.24.4.9',
    device: 'App / iOS',
    loginAt: '2026-10-28T16:20:47',
  },
  {
    id: 8,
    account: 'zhoujie',
    name: '周杰',
    type: 'LOGIN_FAILED',
    reason: '账号已锁定',
    ip: '10.24.2.50',
    device: 'Chrome / Windows',
    loginAt: '2026-10-28T14:05:12',
  },
  {
    id: 9,
    account: 'wuxia',
    name: '吴霞',
    type: 'LOGIN_SUCCESS',
    reason: '',
    ip: '10.24.1.18',
    device: 'Chrome / Windows',
    loginAt: '2026-10-28T11:30:08',
  },
  {
    id: 10,
    account: 'zhengli',
    name: '郑丽',
    type: 'LOGIN_FAILED',
    reason: '密码错误',
    ip: '10.24.3.27',
    device: 'App / Android',
    loginAt: '2026-10-28T09:12:55',
  },
]

export async function mockLoginLogs(): Promise<LoginLogRow[]> {
  await mockDelay(200)
  return LOGIN_LOGS.map((row) => ({ ...row }))
}
