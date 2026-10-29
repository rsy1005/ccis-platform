import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把列表、查询、分页、弹窗和状态流转跑通，不能当作正式接口字段。
 */

export type TransferStatus =
  'PENDING_INIT' | 'PENDING_RECEIVE' | 'RECEIVED' | 'IN_TRANSIT' | 'COMPLETED' | 'REJECTED'

export type TransferDirection = 'UP' | 'DOWN'

export interface TransferRow {
  id: number
  /** 转诊编号 */
  transferNo: string
  /** 患者姓名 */
  patientName: string
  /** 转出科室 */
  fromDept: string
  /** 转入机构（接收机构名称） */
  toHospital: string
  /** 转入科室 */
  toDept: string
  /** 转诊原因 */
  reason: string
  /** 转诊方向 */
  direction: TransferDirection
  /** 转诊状态 */
  status: TransferStatus
  /** 紧急程度 */
  emergency: string
  /** 发起时间（ISO 字符串） */
  createdAt: string
  /** 随车人员 */
  escortName?: string
  /** 救护车车牌 */
  ambulanceNo?: string
  /** 接收医生 */
  receiverDoctor?: string
  /** 患者去向（到院交接时） */
  patientDestination?: string
}

export interface TransferQuery {
  keyword: string
  status: TransferStatus | ''
  direction: TransferDirection | ''
  hospital: string
}

export interface TransferStats {
  /** 待发起 */
  pendingInit: number
  /** 待接收 */
  pendingReceive: number
  /** 已接收 */
  received: number
  /** 转运中 */
  inTransit: number
  /** 已完成 */
  completed: number
  /** 已拒绝 */
  rejected: number
  /** 合计 */
  total: number
}

const rows: TransferRow[] = [
  {
    id: 1,
    transferNo: 'TRF-20261015-003',
    patientName: '张佳美',
    fromDept: '连界中心卫生院',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '疑似急性脑卒中，溶栓评估',
    direction: 'UP',
    status: 'COMPLETED',
    emergency: 'CRITICAL',
    createdAt: '2026-10-15T08:40:00',
    escortName: '李国强（基层医生）',
    ambulanceNo: '川K-T0815',
    receiverDoctor: '王秀兰',
    patientDestination: '直达导管室（绕行急诊）',
  },
  {
    id: 2,
    transferNo: 'TRF-20261015-002',
    patientName: '李国强',
    fromDept: '连界中心卫生院',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '呼吸衰竭需无创通气支持',
    direction: 'UP',
    status: 'RECEIVED',
    emergency: 'URGENT',
    createdAt: '2026-10-15T12:45:00',
    escortName: '李国强（基层医生）',
    ambulanceNo: '川K-T0815',
    receiverDoctor: '王秀兰 · CCU-01',
    patientDestination: '直达导管室（绕行急诊）',
  },
  {
    id: 3,
    transferNo: 'TRF-20261014-001',
    patientName: '王秀兰',
    fromDept: '威远县人民医院',
    toHospital: '连界中心卫生院',
    toDept: '急诊科',
    reason: '急性胸痛需 PCI 介入治疗',
    direction: 'DOWN',
    status: 'RECEIVED',
    emergency: 'CRITICAL',
    createdAt: '2026-10-14T08:25:00',
  },
  {
    id: 4,
    transferNo: 'TRF-20261014-006',
    patientName: '陈建国',
    fromDept: '威远县人民医院',
    toHospital: '连界中心卫生院',
    toDept: '急诊科',
    reason: '卒中重症后，下转社区随访',
    direction: 'DOWN',
    status: 'COMPLETED',
    emergency: 'GENERAL',
    createdAt: '2026-10-14T16:10:00',
  },
  {
    id: 5,
    transferNo: 'TRF-20261014-005',
    patientName: '刘芳',
    fromDept: '新场镇卫生院',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '疑似外伤性胃肠道穿孔',
    direction: 'UP',
    status: 'REJECTED',
    emergency: 'CRITICAL',
    createdAt: '2026-10-14T09:32:00',
  },
  {
    id: 6,
    transferNo: 'TRF-20261020-001',
    patientName: '赵敏',
    fromDept: '连界中心卫生院',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '急性脓毒症，基层无监护',
    direction: 'UP',
    status: 'PENDING_RECEIVE',
    emergency: 'CRITICAL',
    createdAt: '2026-10-20T09:10:00',
  },
  {
    id: 7,
    transferNo: 'TRF-20261021-002',
    patientName: '孙磊',
    fromDept: '威远县人民医院',
    toHospital: '连界中心卫生院',
    toDept: '急诊科',
    reason: '术后恢复良好，下转基层继续康复',
    direction: 'DOWN',
    status: 'IN_TRANSIT',
    emergency: 'GENERAL',
    createdAt: '2026-10-21T14:20:00',
  },
  {
    id: 8,
    transferNo: 'TRF-20261022-001',
    patientName: '周强',
    fromDept: '船石村卫生室',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '村民突发胸痛，基层无法处理',
    direction: 'UP',
    status: 'PENDING_INIT',
    emergency: 'CRITICAL',
    createdAt: '2026-10-22T10:05:00',
  },
  {
    id: 9,
    transferNo: 'TRF-20261022-002',
    patientName: '吴琳',
    fromDept: '连界中心卫生院',
    toHospital: '四川大学华西医院',
    toDept: '急诊科',
    reason: '复杂夹层需上级手术',
    direction: 'UP',
    status: 'PENDING_INIT',
    emergency: 'CRITICAL',
    createdAt: '2026-10-22T11:30:00',
  },
]

function matches(row: TransferRow, params: TransferQuery & PageQuery) {
  const keyword = params.keyword.trim()
  if (keyword && !row.transferNo.includes(keyword) && !row.patientName.includes(keyword)) {
    return false
  }
  if (params.status && row.status !== params.status) {
    return false
  }
  if (params.direction && row.direction !== params.direction) {
    return false
  }
  if (params.hospital) {
    // hospital 筛选匹配转出机构或转入机构（图二胶囊代表"当前医院"视角）
    const hit =
      row.toHospital === params.hospital ||
      row.fromDept.includes(params.hospital) ||
      row.toDept.includes(params.hospital)
    if (!hit) {
      return false
    }
  }
  return true
}

export async function mockTransferList(
  params: TransferQuery & PageQuery,
): Promise<PageData<TransferRow>> {
  await mockDelay(300)
  const filtered = rows.filter((row) => matches(row, params))
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize),
    total: filtered.length,
  }
}

export async function mockTransferStats(): Promise<TransferStats> {
  await mockDelay(200)
  const stats: TransferStats = {
    pendingInit: 0,
    pendingReceive: 0,
    received: 0,
    inTransit: 0,
    completed: 0,
    rejected: 0,
    total: rows.length,
  }
  for (const row of rows) {
    switch (row.status) {
      case 'PENDING_INIT':
        stats.pendingInit++
        break
      case 'PENDING_RECEIVE':
        stats.pendingReceive++
        break
      case 'RECEIVED':
        stats.received++
        break
      case 'IN_TRANSIT':
        stats.inTransit++
        break
      case 'COMPLETED':
        stats.completed++
        break
      case 'REJECTED':
        stats.rejected++
        break
    }
  }
  return stats
}

/** 创建转诊申请：把状态从 PENDING_INIT → PENDING_RECEIVE */
export async function mockCreateTransfer(payload: { transferNo: string }) {
  await mockDelay(400)
  const row = rows.find((item) => item.transferNo === payload.transferNo)
  if (!row) {
    throw new Error('转诊记录不存在')
  }
  row.status = 'PENDING_RECEIVE'
  row.createdAt = new Date().toISOString()
  return { ...row }
}

/** 上级医院确认接收：把状态从 PENDING_RECEIVE → RECEIVED */
export async function mockReceiveTransfer(payload: { transferNo: string }) {
  await mockDelay(400)
  const row = rows.find((item) => item.transferNo === payload.transferNo)
  if (!row) {
    throw new Error('转诊记录不存在')
  }
  row.status = 'RECEIVED'
  return { ...row }
}

/** 到院交接：把状态从 RECEIVED → COMPLETED */
export async function mockCompleteHandover(payload: {
  transferNo: string
  patientDestination?: string
  escortName?: string
  receiverDoctor?: string
}) {
  await mockDelay(400)
  const row = rows.find((item) => item.transferNo === payload.transferNo)
  if (!row) {
    throw new Error('转诊记录不存在')
  }
  row.status = 'COMPLETED'
  row.patientDestination = payload.patientDestination ?? row.patientDestination
  row.escortName = row.escortName ?? payload.escortName
  row.receiverDoctor = row.receiverDoctor ?? payload.receiverDoctor
  return { ...row }
}
