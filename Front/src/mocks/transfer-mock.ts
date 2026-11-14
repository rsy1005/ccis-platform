import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 医院转诊演示数据。
 * 状态码与接口口径保持一致：DRAFT / SUBMITTED / ACCEPTED / DISPATCHED / ARRIVED / COMPLETED / CANCELED。
 */

export type TransferStatus =
  'DRAFT' | 'SUBMITTED' | 'ACCEPTED' | 'DISPATCHED' | 'ARRIVED' | 'COMPLETED' | 'CANCELED'

export type TransferDirection = 'UP' | 'DOWN'

export type TransferEmergency = 'CRITICAL' | 'URGENT' | 'GENERAL'

/** 状态流转动作 */
export type TransferAction = 'submit' | 'receive' | 'dispatch' | 'arrive' | 'complete' | 'cancel'

export interface TransferRow {
  id: number
  /** 转诊编号 */
  transferNo: string
  /** 患者姓名 */
  patientName: string
  patientGender: Gender
  patientAge: number
  /** 转出机构 */
  fromHospital: string
  /** 转出科室 */
  fromDept: string
  /** 转入机构 */
  toHospital: string
  /** 转入科室 */
  toDept: string
  /** 转诊原因 */
  reason: string
  /** 初步诊断 */
  diagnosis: string
  direction: TransferDirection
  status: TransferStatus
  emergency: TransferEmergency
  createdAt: string
  updatedAt: string
  /** 乐观锁版本号，更新/流转时必须回传 */
  version: number
  escortName?: string
  ambulanceNo?: string
  receiverDoctor?: string
  patientDestination?: string
}

export interface TransferDetail extends TransferRow {
  contactPhone: string
  bedNo: string
  expectedArriveAt?: string
  submittedAt?: string
  acceptedAt?: string
  dispatchedAt?: string
  arrivedAt?: string
  completedAt?: string
  canceledAt?: string
  cancelReason?: string
  remark?: string
}

export interface TransferTrackNode {
  id: number
  /** 对应动作，create 为创建草稿 */
  action: string
  title: string
  operator: string
  time: string
  remark?: string
}

export interface TransferQuery {
  keyword: string
  /** 多值状态筛选 */
  status: TransferStatus[]
  direction: TransferDirection | ''
  hospital: string
}

/** 编辑草稿（PUT /transfers/{id}）请求体 */
export interface TransferDraftPayload {
  version: number
  patientName: string
  direction: TransferDirection
  emergency: TransferEmergency
  toHospital: string
  toDept: string
  reason: string
  ambulanceNo?: string
  escortName?: string
}

/** 人工新增转诊记录（POST /transfers）请求体：字段与列表展示口径一致 */
export interface TransferCreatePayload {
  patientName: string
  fromHospital: string
  fromDept: string
  toHospital: string
  toDept: string
  reason: string
  direction: TransferDirection
}

/** 状态流转（POST /transfers/{id}/actions）请求体 */
export interface TransferActionPayload {
  action: TransferAction
  /** 乐观锁版本号 */
  version: number
  receiverDoctor?: string
  patientDestination?: string
  remark?: string
}

/** 由基层会诊发起转诊（POST /transfers）请求体 */
export interface TransferFromConsultationPayload {
  patientName: string
  patientGender: Gender
  patientAge: number
  /** 转出机构 / 科室，取自会诊申请 */
  fromHospital: string
  fromDept: string
  /** 转入机构，默认取会诊目标医院 */
  toHospital: string
  chiefComplaint: string
  /** 会诊意见，为空时用主诉兜底 */
  consultationNote?: string
}

/** 由基层会诊发起转诊的结果：existed 为 true 表示命中已有转诊，未新建 */
export interface TransferFromConsultationResult {
  existed: boolean
  row: TransferDetail
}

/** 版本冲突：前端需提示刷新后重试 */
export class TransferVersionConflictError extends Error {
  constructor() {
    super('数据已更新，请刷新后重试')
    this.name = 'TransferVersionConflictError'
  }
}

const rows: TransferDetail[] = [
  {
    id: 8,
    transferNo: 'TRF-20261029-001',
    patientName: '周强',
    patientGender: 'male',
    patientAge: 68,
    fromHospital: '船石村卫生室',
    fromDept: '村卫生室',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '村民突发胸痛，基层无法处理',
    diagnosis: '急性胸痛待查',
    direction: 'UP',
    status: 'DRAFT',
    emergency: 'CRITICAL',
    createdAt: '2026-10-29T08:15:00',
    updatedAt: '2026-10-29T08:30:00',
    version: 2,
    contactPhone: '138****6621',
    bedNo: '观察区-02',
    escortName: '刘建军（村医）',
    remark: '患者尚在村卫生室留观，等待救护车调度',
  },
  {
    id: 9,
    transferNo: 'TRF-20261029-002',
    patientName: '吴琳',
    patientGender: 'female',
    patientAge: 45,
    fromHospital: '连界卫生院',
    fromDept: '内科',
    toHospital: '四川大学华西医院',
    toDept: '心脏大血管外科',
    reason: '复杂主动脉夹层，需上级医院手术治疗',
    diagnosis: '主动脉夹层（Stanford B 型）',
    direction: 'UP',
    status: 'DRAFT',
    emergency: 'CRITICAL',
    createdAt: '2026-10-29T09:40:00',
    updatedAt: '2026-10-29T09:52:00',
    version: 1,
    contactPhone: '139****3088',
    bedNo: '内科-12',
    escortName: '李国强（基层医生）',
    expectedArriveAt: '2026-10-29T15:30:00',
  },
  {
    id: 6,
    transferNo: 'TRF-20261028-003',
    patientName: '赵敏',
    patientGender: 'female',
    patientAge: 52,
    fromHospital: '连界卫生院',
    fromDept: '内科',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '急性脓毒症，基层无监护条件',
    diagnosis: '脓毒症休克',
    direction: 'UP',
    status: 'SUBMITTED',
    emergency: 'CRITICAL',
    createdAt: '2026-10-28T09:10:00',
    updatedAt: '2026-10-28T09:15:00',
    version: 2,
    contactPhone: '137****4455',
    bedNo: '内科-08',
    submittedAt: '2026-10-28T09:15:00',
    escortName: '李国强（基层医生）',
    ambulanceNo: '川K-T0815',
  },
  {
    id: 10,
    transferNo: 'TRF-20261028-004',
    patientName: '何军',
    patientGender: 'male',
    patientAge: 60,
    fromHospital: '新场镇卫生院',
    fromDept: '全科',
    toHospital: '威远县人民医院',
    toDept: '心血管内科',
    reason: '反复心悸，疑似房颤伴快速心室率',
    diagnosis: '心房颤动',
    direction: 'UP',
    status: 'SUBMITTED',
    emergency: 'URGENT',
    createdAt: '2026-10-28T13:20:00',
    updatedAt: '2026-10-28T13:26:00',
    version: 2,
    contactPhone: '135****9012',
    bedNo: '全科-05',
    submittedAt: '2026-10-28T13:26:00',
    escortName: '张伟（卫生院医生）',
  },
  {
    id: 2,
    transferNo: 'TRF-20261027-005',
    patientName: '李国强',
    patientGender: 'male',
    patientAge: 62,
    fromHospital: '连界卫生院',
    fromDept: '内科',
    toHospital: '威远县人民医院',
    toDept: '呼吸科',
    reason: '呼吸衰竭需无创通气支持',
    diagnosis: 'II 型呼吸衰竭',
    direction: 'UP',
    status: 'ACCEPTED',
    emergency: 'URGENT',
    createdAt: '2026-10-27T12:45:00',
    updatedAt: '2026-10-27T13:02:00',
    version: 3,
    contactPhone: '136****7788',
    bedNo: '内科-16',
    submittedAt: '2026-10-27T12:50:00',
    acceptedAt: '2026-10-27T13:02:00',
    escortName: '李国强（基层医生）',
    ambulanceNo: '川K-T0815',
    receiverDoctor: '王秀兰',
    expectedArriveAt: '2026-10-27T13:40:00',
  },
  {
    id: 7,
    transferNo: 'TRF-20261027-006',
    patientName: '孙磊',
    patientGender: 'male',
    patientAge: 58,
    fromHospital: '威远县人民医院',
    fromDept: '心血管内科',
    toHospital: '连界卫生院',
    toDept: '康复科',
    reason: '术后恢复良好，下转基层继续康复',
    diagnosis: '冠脉支架植入术后',
    direction: 'DOWN',
    status: 'DISPATCHED',
    emergency: 'GENERAL',
    createdAt: '2026-10-27T14:20:00',
    updatedAt: '2026-10-27T14:55:00',
    version: 4,
    contactPhone: '133****2211',
    bedNo: '心内-09',
    submittedAt: '2026-10-27T14:25:00',
    acceptedAt: '2026-10-27T14:40:00',
    dispatchedAt: '2026-10-27T14:55:00',
    escortName: '陈晨（县医院医生）',
    ambulanceNo: '川K-T1026',
    receiverDoctor: '张伟',
  },
  {
    id: 11,
    transferNo: 'TRF-20261026-007',
    patientName: '陈建国',
    patientGender: 'male',
    patientAge: 66,
    fromHospital: '威远县人民医院',
    fromDept: '急诊科',
    toHospital: '连界卫生院',
    toDept: '康复科',
    reason: '卒中重症后，下转基层随访康复',
    diagnosis: '脑梗死恢复期',
    direction: 'DOWN',
    status: 'ARRIVED',
    emergency: 'GENERAL',
    createdAt: '2026-10-26T08:25:00',
    updatedAt: '2026-10-26T09:30:00',
    version: 5,
    contactPhone: '132****5566',
    bedNo: '急诊-03',
    submittedAt: '2026-10-26T08:30:00',
    acceptedAt: '2026-10-26T08:42:00',
    dispatchedAt: '2026-10-26T09:00:00',
    arrivedAt: '2026-10-26T09:30:00',
    escortName: '赵磊（县医院医生）',
    ambulanceNo: '川K-T0921',
    receiverDoctor: '张伟',
  },
  {
    id: 1,
    transferNo: 'TRF-20261025-008',
    patientName: '张佳美',
    patientGender: 'female',
    patientAge: 55,
    fromHospital: '连界卫生院',
    fromDept: '急诊科',
    toHospital: '威远县人民医院',
    toDept: '急诊科',
    reason: '疑似急性脑卒中，溶栓评估',
    diagnosis: '急性缺血性脑卒中',
    direction: 'UP',
    status: 'COMPLETED',
    emergency: 'CRITICAL',
    createdAt: '2026-10-25T08:40:00',
    updatedAt: '2026-10-25T09:41:00',
    version: 6,
    contactPhone: '138****3355',
    bedNo: '急诊-06',
    submittedAt: '2026-10-25T08:45:00',
    acceptedAt: '2026-10-25T08:52:00',
    dispatchedAt: '2026-10-25T09:05:00',
    arrivedAt: '2026-10-25T09:28:00',
    completedAt: '2026-10-25T09:41:00',
    escortName: '李国强（基层医生）',
    ambulanceNo: '川K-T0815',
    receiverDoctor: '王秀兰',
    patientDestination: '直达导管室（绕行急诊）',
    remark: 'D2B 时间 25 分钟',
  },
  {
    id: 5,
    transferNo: 'TRF-20261025-009',
    patientName: '刘芳',
    patientGender: 'female',
    patientAge: 47,
    fromHospital: '新场镇卫生院',
    fromDept: '全科',
    toHospital: '威远县人民医院',
    toDept: '普外科',
    reason: '疑似外伤性胃肠道穿孔',
    diagnosis: '消化道穿孔待排',
    direction: 'UP',
    status: 'CANCELED',
    emergency: 'CRITICAL',
    createdAt: '2026-10-25T09:32:00',
    updatedAt: '2026-10-25T09:55:00',
    version: 3,
    contactPhone: '139****8877',
    bedNo: '全科-11',
    submittedAt: '2026-10-25T09:36:00',
    canceledAt: '2026-10-25T09:55:00',
    cancelReason: '家属要求转往市第一人民医院',
    escortName: '张伟（卫生院医生）',
  },
]

function findRow(id: number) {
  const row = rows.find((item) => item.id === id)
  if (!row) {
    throw new Error('转诊记录不存在')
  }
  return row
}

function matches(row: TransferRow, params: TransferQuery & PageQuery) {
  const keyword = params.keyword.trim()
  if (keyword && !row.transferNo.includes(keyword) && !row.patientName.includes(keyword)) {
    return false
  }
  if (params.status.length && !params.status.includes(row.status)) {
    return false
  }
  if (params.direction && row.direction !== params.direction) {
    return false
  }
  if (params.hospital) {
    const hit =
      row.fromHospital === params.hospital ||
      row.toHospital === params.hospital ||
      row.fromDept === params.hospital ||
      row.toDept === params.hospital
    if (!hit) {
      return false
    }
  }
  return true
}

/** GET /transfers：服务端分页 + 多值状态筛选 */
export async function mockTransfers(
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

/** GET /transfers/{id}：详情独立请求，不复用列表行数据 */
export async function mockTransferDetail(id: number): Promise<TransferDetail> {
  await mockDelay(300)
  return { ...findRow(id) }
}

/** GET /transfers/{id}/track：转诊轨迹 */
export async function mockTransferTrack(id: number): Promise<TransferTrackNode[]> {
  await mockDelay(200)
  return buildTrack(findRow(id))
}

function buildTrack(row: TransferDetail): TransferTrackNode[] {
  const nodes: Array<Omit<TransferTrackNode, 'id'>> = [
    {
      action: 'create',
      title: '创建转诊草稿',
      operator: '发起机构医生',
      time: row.createdAt,
      remark: row.reason,
    },
  ]
  if (row.submittedAt) {
    nodes.push({
      action: 'submit',
      title: '提交转诊申请',
      operator: '发起机构医生',
      time: row.submittedAt,
      remark: '已通知接收医院值班医生',
    })
  }
  if (row.acceptedAt) {
    nodes.push({
      action: 'receive',
      title: '接收医院确认接收',
      operator: row.receiverDoctor ?? '接收医院值班医生',
      time: row.acceptedAt,
      remark: `分配科室：${row.toDept}`,
    })
  }
  if (row.dispatchedAt) {
    nodes.push({
      action: 'dispatch',
      title: '救护车发车',
      operator: row.escortName ?? '随车医生',
      time: row.dispatchedAt,
      remark: row.ambulanceNo ? `车牌 ${row.ambulanceNo}` : undefined,
    })
  }
  if (row.arrivedAt) {
    nodes.push({
      action: 'arrive',
      title: '患者到达接收医院',
      operator: row.receiverDoctor ?? '接收医院',
      time: row.arrivedAt,
    })
  }
  if (row.completedAt) {
    nodes.push({
      action: 'complete',
      title: '完成到院交接',
      operator: row.receiverDoctor ?? '接收医院',
      time: row.completedAt,
      remark: row.patientDestination,
    })
  }
  if (row.canceledAt) {
    nodes.push({
      action: 'cancel',
      title: '转诊已取消',
      operator: '发起机构医生',
      time: row.canceledAt,
      remark: row.cancelReason,
    })
  }
  return nodes.map((node, index) => ({ id: index + 1, ...node }))
}

/** PUT /transfers/{id}：仅 DRAFT 状态可修改 */
export async function mockUpdateTransferDraft(
  id: number,
  payload: TransferDraftPayload,
): Promise<TransferDetail> {
  await mockDelay(400)
  const row = findRow(id)
  if (row.status !== 'DRAFT') {
    throw new Error('仅草稿状态可修改转诊申请')
  }
  if (payload.version !== row.version) {
    throw new TransferVersionConflictError()
  }
  row.patientName = payload.patientName
  row.direction = payload.direction
  row.emergency = payload.emergency
  row.toHospital = payload.toHospital
  row.toDept = payload.toDept
  row.reason = payload.reason
  row.ambulanceNo = payload.ambulanceNo || undefined
  row.escortName = payload.escortName || undefined
  row.version += 1
  row.updatedAt = new Date().toISOString()
  return { ...row }
}

interface ActionRule {
  label: string
  from: TransferStatus[]
  to: TransferStatus
}

const ACTION_RULES: Record<TransferAction, ActionRule> = {
  submit: { label: '提交转诊申请', from: ['DRAFT'], to: 'SUBMITTED' },
  receive: { label: '确认接收', from: ['SUBMITTED'], to: 'ACCEPTED' },
  dispatch: { label: '发车', from: ['ACCEPTED'], to: 'DISPATCHED' },
  arrive: { label: '确认到院', from: ['DISPATCHED'], to: 'ARRIVED' },
  complete: { label: '完成交接', from: ['ARRIVED'], to: 'COMPLETED' },
  cancel: {
    label: '取消转诊',
    from: ['DRAFT', 'SUBMITTED', 'ACCEPTED', 'DISPATCHED', 'ARRIVED'],
    to: 'CANCELED',
  },
}

function transferNoAt(date: Date, id: number) {
  const pad = (value: number) => String(value).padStart(2, '0')
  return `TRF-${date.getFullYear()}${pad(date.getMonth() + 1)}${pad(date.getDate())}-${String(id).padStart(3, '0')}`
}

/**
 * POST /transfers：由基层会诊发起转诊草稿。
 * 同一患者同一发起机构已有未取消的转诊时直接返回原单，避免重复创建。
 */
export async function mockEnsureTransferFromConsultation(
  payload: TransferFromConsultationPayload,
): Promise<TransferFromConsultationResult> {
  await mockDelay(280)
  const existed = rows.find(
    (row) =>
      row.patientName === payload.patientName &&
      row.fromHospital === payload.fromHospital &&
      row.status !== 'CANCELED',
  )
  if (existed) {
    return { existed: true, row: { ...existed } }
  }

  const now = new Date()
  const iso = now.toISOString()
  const id = rows.reduce((max, row) => Math.max(max, row.id), 0) + 1
  const row: TransferDetail = {
    id,
    transferNo: transferNoAt(now, id),
    patientName: payload.patientName,
    patientGender: payload.patientGender,
    patientAge: payload.patientAge,
    fromHospital: payload.fromHospital,
    fromDept: payload.fromDept,
    toHospital: payload.toHospital,
    toDept: '',
    reason: payload.consultationNote
      ? `会诊意见：${payload.consultationNote}`
      : `会诊后建议上转：${payload.chiefComplaint}`,
    diagnosis: payload.chiefComplaint,
    direction: 'UP',
    status: 'DRAFT',
    emergency: 'URGENT',
    createdAt: iso,
    updatedAt: iso,
    version: 1,
    contactPhone: '',
    bedNo: '',
    remark: '由基层会诊发起，待完善转诊信息',
  }
  rows.unshift(row)
  return { existed: false, row: { ...row } }
}

/** POST /transfers：人工新增转诊记录，落为 DRAFT 草稿，编号系统生成 */
export async function mockCreateTransfer(payload: TransferCreatePayload): Promise<TransferDetail> {
  await mockDelay(320)
  const now = new Date()
  const iso = now.toISOString()
  const id = rows.reduce((max, row) => Math.max(max, row.id), 0) + 1
  const row: TransferDetail = {
    id,
    transferNo: transferNoAt(now, id),
    patientName: payload.patientName,
    patientGender: 'male',
    patientAge: 0,
    fromHospital: payload.fromHospital,
    fromDept: payload.fromDept,
    toHospital: payload.toHospital,
    toDept: payload.toDept,
    reason: payload.reason,
    diagnosis: payload.reason,
    direction: payload.direction,
    status: 'DRAFT',
    emergency: 'GENERAL',
    createdAt: iso,
    updatedAt: iso,
    version: 1,
    contactPhone: '',
    bedNo: '',
    remark: '人工新增转诊记录，待完善详情',
  }
  rows.unshift(row)
  return { ...row }
}

/** POST /transfers/{id}/actions：动作式流转，携带 version 做乐观锁校验 */
export async function mockTransferAction(
  id: number,
  payload: TransferActionPayload,
): Promise<TransferDetail> {
  await mockDelay(400)
  const row = findRow(id)
  if (payload.version !== row.version) {
    throw new TransferVersionConflictError()
  }
  const rule: ActionRule | undefined = ACTION_RULES[payload.action]
  if (!rule) {
    throw new Error('不支持的转诊操作')
  }
  if (!rule.from.includes(row.status)) {
    throw new Error(`当前状态不允许执行「${rule.label}」`)
  }

  const now = new Date().toISOString()
  row.status = rule.to
  row.version += 1
  row.updatedAt = now

  switch (payload.action) {
    case 'submit':
      row.submittedAt = now
      break
    case 'receive':
      row.acceptedAt = now
      row.receiverDoctor = payload.receiverDoctor ?? row.receiverDoctor ?? '接收医院值班医生'
      break
    case 'dispatch':
      row.dispatchedAt = now
      break
    case 'arrive':
      row.arrivedAt = now
      break
    case 'complete':
      row.completedAt = now
      row.receiverDoctor = payload.receiverDoctor ?? row.receiverDoctor
      row.patientDestination = payload.patientDestination ?? row.patientDestination
      row.remark = payload.remark ?? row.remark
      break
    case 'cancel':
      row.canceledAt = now
      row.cancelReason = payload.remark ?? '发起机构取消转诊'
      break
  }

  return { ...row }
}
