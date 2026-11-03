import type {
  ExternalSystemQuery,
  ExternalSystemRow,
  ExternalSystemStats,
  IntegrationStatus,
} from '@/features/system-config/external-systems/types/external-system'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 外部系统接入演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

const SYSTEMS: ExternalSystemRow[] = [
  {
    id: 'sys-his',
    name: '医院信息系统 HIS',
    vendor: '东软集团',
    method: 'api',
    status: 'connected',
    endpoint: 'https://his.huaxi.local/openapi',
    lastSyncAt: '2026-10-27T08:30:00',
    connectedAt: '2025-03-12T09:00:00',
    owner: '王建国',
    ownerPhone: '13800001111',
    remark: '门急诊挂号、收费、医嘱主数据同步',
  },
  {
    id: 'sys-lis',
    name: '实验室信息系统 LIS',
    vendor: '迈瑞医疗',
    method: 'api',
    status: 'connected',
    endpoint: 'https://lis.huaxi.local/api/v2',
    lastSyncAt: '2026-10-27T08:22:00',
    connectedAt: '2025-03-12T09:10:00',
    owner: '李娜',
    ownerPhone: '13800002222',
    remark: '检验申请与报告实时回传',
  },
  {
    id: 'sys-pacs',
    name: '医学影像系统 PACS',
    vendor: '联影医疗',
    method: 'api',
    status: 'connected',
    endpoint: 'https://pacs.huaxi.local/gateway',
    lastSyncAt: '2026-10-27T08:05:00',
    connectedAt: '2025-04-20T14:00:00',
    owner: '李娜',
    ownerPhone: '13800002222',
    remark: '影像检查申请与报告调阅',
  },
  {
    id: 'sys-emr',
    name: '电子病历系统 EMR',
    vendor: '嘉和美康',
    method: 'database',
    status: 'connected',
    endpoint: 'jdbc:mysql://10.24.1.20/emr',
    lastSyncAt: '2026-10-27T07:45:00',
    connectedAt: '2025-03-12T10:00:00',
    owner: '王建国',
    ownerPhone: '13800001111',
    remark: '病历文书与医嘱结构化数据',
  },
  {
    id: 'sys-region',
    name: '区域卫生信息平台',
    vendor: '省卫健委',
    method: 'message-queue',
    status: 'connected',
    endpoint: 'amqp://10.24.2.5/region',
    lastSyncAt: '2026-10-27T06:30:00',
    connectedAt: '2025-06-01T09:00:00',
    owner: '陈静',
    ownerPhone: '13800003333',
    remark: '居民健康档案同步',
  },
  {
    id: 'sys-120',
    name: '120 急救指挥调度系统',
    vendor: '市急救中心',
    method: 'api',
    status: 'connected',
    endpoint: 'https://120.gov.cn/api/dispatch',
    lastSyncAt: '2026-10-27T08:50:00',
    connectedAt: '2025-02-18T08:30:00',
    owner: '张伟',
    ownerPhone: '13800004444',
    remark: '派单信息与车辆定位',
  },
  {
    id: 'sys-medicare',
    name: '医保结算平台',
    vendor: '市医保局',
    method: 'api',
    status: 'error',
    endpoint: 'https://yibao.gov.cn/api/settle',
    lastSyncAt: '2026-10-26T23:10:00',
    connectedAt: '2025-05-12T09:00:00',
    owner: '陈静',
    ownerPhone: '13800003333',
    remark: '结算接口超时，已联系医保局排查',
  },
  {
    id: 'sys-consultation',
    name: '远程会诊平台',
    vendor: '华西医院',
    method: 'api',
    status: 'maintenance',
    endpoint: 'https://consult.huaxi.cn/api',
    lastSyncAt: '2026-10-25T18:00:00',
    connectedAt: '2025-07-08T10:00:00',
    owner: '王强',
    ownerPhone: '13800005555',
    remark: '平台版本升级中，预计本周五恢复',
  },
  {
    id: 'sys-iot',
    name: '床旁设备物联网平台',
    vendor: '迈瑞医疗',
    method: 'message-queue',
    status: 'connected',
    endpoint: 'amqp://10.24.3.8/iot',
    lastSyncAt: '2026-10-27T08:55:00',
    connectedAt: '2025-08-15T09:00:00',
    owner: '王强',
    ownerPhone: '13800005555',
    remark: '监护设备实时数据流',
  },
  {
    id: 'sys-followup',
    name: '随访管理系统',
    vendor: '第三方服务商',
    method: 'api',
    status: 'disconnected',
    endpoint: 'https://followup.example.cn/api',
    lastSyncAt: null,
    connectedAt: '2026-10-01T09:00:00',
    owner: '赵敏',
    ownerPhone: '13800006666',
    remark: '接口联调中，待完成验收后上线',
  },
  {
    id: 'sys-drug',
    name: '药品供应链系统',
    vendor: '国药控股',
    method: 'file',
    status: 'disconnected',
    endpoint: 'ftp://10.24.4.12/drug',
    lastSyncAt: null,
    connectedAt: '2026-10-10T09:00:00',
    owner: '赵敏',
    ownerPhone: '13800006666',
    remark: '每日凌晨批量文件交换，暂未启用',
  },
  {
    id: 'sys-archive',
    name: '居民健康档案系统',
    vendor: '省卫健委',
    method: 'database',
    status: 'connected',
    endpoint: 'jdbc:mysql://10.24.1.30/archive',
    lastSyncAt: '2026-10-27T05:00:00',
    connectedAt: '2025-04-01T09:00:00',
    owner: '陈静',
    ownerPhone: '13800003333',
    remark: '居民建档与就诊档案调阅',
  },
]

function matches(row: ExternalSystemRow, params: ExternalSystemQuery & PageQuery) {
  const keyword = params.keyword.trim()
  if (
    keyword &&
    !row.name.includes(keyword) &&
    !row.vendor.includes(keyword) &&
    !row.owner.includes(keyword)
  ) {
    return false
  }
  if (params.status && row.status !== params.status) {
    return false
  }
  return true
}

export async function mockExternalSystems(
  params: ExternalSystemQuery & PageQuery,
): Promise<PageData<ExternalSystemRow>> {
  await mockDelay(300)
  const filtered = SYSTEMS.filter((row) => matches(row, params))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map((row) => ({ ...row })),
    total: filtered.length,
  }
}

export async function mockExternalSystemStats(): Promise<ExternalSystemStats> {
  await mockDelay(200)
  return {
    total: SYSTEMS.length,
    connected: SYSTEMS.filter((row) => row.status === 'connected').length,
    error: SYSTEMS.filter((row) => row.status === 'error').length,
    maintenance: SYSTEMS.filter((row) => row.status === 'maintenance').length,
  }
}

export async function mockTestIntegration(
  id: string,
): Promise<{ success: boolean; latencyMs: number }> {
  await mockDelay(600)
  const row = SYSTEMS.find((item) => item.id === id)
  if (!row) {
    throw new Error('该接入卡已被删除，请刷新后重试。')
  }
  return {
    success: row.status === 'connected',
    latencyMs: row.status === 'connected' ? 120 : -1,
  }
}

export async function mockUpdateIntegrationStatus(
  id: string,
  status: IntegrationStatus,
): Promise<ExternalSystemRow> {
  await mockDelay(300)
  const row = SYSTEMS.find((item) => item.id === id)
  if (!row) {
    throw new Error('该接入卡已被删除，请刷新后重试。')
  }
  row.status = status
  return { ...row }
}
