import type {
  EventDeleteResult,
  EventDetail,
  EventDetailRiskLevel,
  EventDetailStatus,
  EventRow,
  EventStage,
  EventTimelineNode,
  EventUpdatePayload,
  RiskLevel,
  TreatmentPlan,
} from '@/features/emergency-dispatch/event-list/types/event'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 事件列表演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

const STAGE_LABEL: Record<string, string> = {
  received: '接警',
  dispatched: '出车',
  on_scene: '到场',
  transferring: '转运',
  arrived: '到院',
}

const STAGE_ORDER: EventStage[] = ['received', 'dispatched', 'on_scene', 'transferring', 'arrived']

function node(stage: string, content: string, occurredAt: string): EventTimelineNode {
  return { stage, content, occurredAt }
}

const events: EventRow[] = [
  {
    id: 1,
    eventNo: 'EVT-20261018-02',
    status: 'ongoing',
    chiefComplaint: '胸痛',
    provisionalDiagnosis: null,
    address: '威远县严陵镇建设路9号',
    organizationName: '四川大学华西医院',
    triageLevel: 'III',
    stage: 'received',
    riskLevel: 'medium',
    occurredAt: '2026-10-18T21:39:00',
    expectedArrivalAt: null,
    patientName: '张伟',
    patientNo: 'PAT-20261018-009',
    timeline: [node('received', '接警建档', '2026-10-18T21:39:00')],
  },
  {
    id: 2,
    eventNo: 'EVT-20261016-01',
    status: 'ongoing',
    chiefComplaint: '胸痛伴呼吸急促',
    provisionalDiagnosis: null,
    address: '威远县新场镇新兴街6号',
    organizationName: '四川大学华西医院',
    triageLevel: 'II',
    stage: 'on_scene',
    riskLevel: 'high',
    occurredAt: '2026-10-16T03:23:00',
    expectedArrivalAt: '2026-10-16T03:55:00',
    patientName: null,
    patientNo: null,
    timeline: [
      node('received', '接警建档', '2026-10-16T03:23:00'),
      node('dispatched', '出车', '2026-10-16T03:26:00'),
      node('on_scene', '到场', '2026-10-16T03:40:00'),
    ],
  },
  {
    id: 3,
    eventNo: 'EVT-20261015-06',
    status: 'ongoing',
    chiefComplaint: '车祸外伤、左下股膝疼痛',
    provisionalDiagnosis: '左下股骨折',
    address: '威远县越溪镇越溪村3组',
    organizationName: '威远县人民医院普外科',
    triageLevel: 'III',
    stage: 'transferring',
    riskLevel: 'medium',
    occurredAt: '2026-10-15T20:18:00',
    expectedArrivalAt: '2026-10-15T20:50:00',
    patientName: '李强',
    patientNo: 'PAT-20261015-011',
    timeline: [
      node('received', '接警建档', '2026-10-15T20:18:00'),
      node('dispatched', '出车', '2026-10-15T20:21:00'),
      node('on_scene', '到场', '2026-10-15T20:35:00'),
      node('transferring', '开始转运', '2026-10-15T20:45:00'),
    ],
  },
  {
    id: 4,
    eventNo: 'EVT-20261015-05',
    status: 'ongoing',
    chiefComplaint: '孕晚期胸痛、阴道流血',
    provisionalDiagnosis: '重症肺炎',
    address: '内江市市中区交通路18号',
    organizationName: '内江市第一人民医院重症医学科',
    triageLevel: 'II',
    stage: 'arrived',
    riskLevel: 'high',
    occurredAt: '2026-10-15T19:03:00',
    expectedArrivalAt: '2026-10-15T19:35:00',
    patientName: null,
    patientNo: null,
    timeline: [
      node('received', '接警建档', '2026-10-15T19:03:00'),
      node('dispatched', '出车', '2026-10-15T19:06:00'),
      node('on_scene', '到场', '2026-10-15T19:18:00'),
      node('transferring', '开始转运', '2026-10-15T19:26:00'),
      node('arrived', '到院', '2026-10-15T19:35:00'),
    ],
  },
  {
    id: 5,
    eventNo: 'EVT-20261015-03',
    status: 'ongoing',
    chiefComplaint: '头晕伴恶心30分钟',
    provisionalDiagnosis: '眩晕查因',
    address: '威远县新场镇新兴街6号',
    organizationName: '新场镇卫生院急诊科',
    triageLevel: 'III',
    stage: 'received',
    riskLevel: 'low',
    occurredAt: '2026-10-15T18:22:00',
    expectedArrivalAt: null,
    patientName: null,
    patientNo: null,
    timeline: [node('received', '接警建档', '2026-10-15T18:22:00')],
  },
  {
    id: 6,
    eventNo: 'EVT-20261015-02',
    status: 'ongoing',
    chiefComplaint: '意识模糊伴呕吐2小时',
    provisionalDiagnosis: '急性脑血管病',
    address: '威远县连界镇连界街88号',
    organizationName: '连界镇中心卫生院神经内科',
    triageLevel: 'II',
    stage: 'on_scene',
    riskLevel: 'high',
    occurredAt: '2026-10-15T17:05:00',
    expectedArrivalAt: '2026-10-15T17:30:00',
    patientName: null,
    patientNo: null,
    timeline: [
      node('received', '接警建档', '2026-10-15T17:05:00'),
      node('dispatched', '出车', '2026-10-15T17:08:00'),
      node('on_scene', '到场', '2026-10-15T17:20:00'),
    ],
  },
  {
    id: 7,
    eventNo: 'EVT-20261014-04',
    status: 'closed',
    chiefComplaint: '呼吸困难',
    provisionalDiagnosis: '慢性阻塞性肺病急性加重',
    address: '资中县重龙镇正街21号',
    organizationName: '资中县人民医院呼吸内科',
    triageLevel: 'II',
    stage: 'arrived',
    riskLevel: 'high',
    occurredAt: '2026-10-14T10:12:00',
    expectedArrivalAt: '2026-10-14T10:48:00',
    patientName: '王强',
    patientNo: 'PAT-20261014-006',
    timeline: [
      node('received', '接警建档', '2026-10-14T10:12:00'),
      node('dispatched', '出车', '2026-10-14T10:15:00'),
      node('on_scene', '到场', '2026-10-14T10:28:00'),
      node('transferring', '开始转运', '2026-10-14T10:36:00'),
      node('arrived', '到院', '2026-10-14T10:48:00'),
      node('closed', '关闭事件', '2026-10-14T12:00:00'),
    ],
  },
  {
    id: 8,
    eventNo: 'EVT-20261014-03',
    status: 'ongoing',
    chiefComplaint: '摔伤右腕',
    provisionalDiagnosis: null,
    address: '威远县龙会镇新民街5号',
    organizationName: '威远县人民医院骨科',
    triageLevel: 'III',
    stage: 'received',
    riskLevel: 'low',
    occurredAt: '2026-10-14T09:05:00',
    expectedArrivalAt: null,
    patientName: null,
    patientNo: null,
    timeline: [],
  },
]

/** 救治方案演示数据：按事件 ID 归档，未配置的事件返回空数组。 */
const TREATMENT_PLANS: Record<number, TreatmentPlan[]> = {
  1: [
    {
      id: 1,
      name: '急性胸痛院前处置方案',
      chiefComplaints: ['胸痛', '胸痛伴呼吸急促'],
      accessTypes: ['120 救护车', '基层转诊'],
      steps: [
        {
          id: 1,
          seq: 1,
          content: '立即心电监护，记录首份 12 导联心电图。',
          note: '到场后 5 分钟内完成',
        },
        { id: 2, seq: 2, content: '评估生命体征，建立静脉通道。', note: null },
        {
          id: 3,
          seq: 3,
          content: '舌下含服硝酸甘油，监测血压变化。',
          note: '收缩压低于 90mmHg 禁用',
        },
        { id: 4, seq: 4, content: '联系接收医院胸痛中心，提前告知到院时间。', note: null },
      ],
    },
  ],
  2: [
    {
      id: 2,
      name: '高危孕产妇院前转运方案',
      chiefComplaints: ['孕晚期胸痛、阴道流血'],
      accessTypes: ['120 救护车', '基层转诊'],
      steps: [
        { id: 5, seq: 1, content: '平卧位转运，避免颠簸，持续胎心监护。', note: null },
        { id: 6, seq: 2, content: '建立静脉通道，按医嘱补液扩容。', note: null },
        {
          id: 7,
          seq: 3,
          content: '联系产科与新生儿科提前待命。',
          note: '优先转运至有产科能力的医院',
        },
      ],
    },
  ],
  3: [
    {
      id: 3,
      name: '意识障碍院前处置方案',
      chiefComplaints: ['意识模糊伴呕吐2小时'],
      accessTypes: ['120 救护车'],
      steps: [
        { id: 8, seq: 1, content: '保持气道通畅，头偏向一侧防止误吸。', note: null },
        { id: 9, seq: 2, content: '快速血糖检测，低血糖者静推葡萄糖。', note: null },
        { id: 10, seq: 3, content: '监测意识与瞳孔变化，记录 GCS 评分。', note: null },
      ],
    },
  ],
}

function clonePlan(plan: TreatmentPlan): TreatmentPlan {
  return {
    ...plan,
    chiefComplaints: [...plan.chiefComplaints],
    accessTypes: [...plan.accessTypes],
    steps: [...plan.steps].sort((a, b) => a.seq - b.seq).map((step) => ({ ...step })),
  }
}

/** 救治方案 · GET /dispatch/events/{id}/treatment-plan */
export async function mockEventTreatmentPlan(eventId: number): Promise<TreatmentPlan[]> {
  await mockDelay(220)
  return (TREATMENT_PLANS[eventId] ?? []).map(clonePlan)
}

function clone(event: EventRow): EventRow {
  return { ...event, timeline: event.timeline.map((item) => ({ ...item })) }
}

function nextStage(stage: EventStage): EventStage | null {
  const index = STAGE_ORDER.indexOf(stage)
  return index >= 0 && index < STAGE_ORDER.length - 1 ? STAGE_ORDER[index + 1] : null
}

function findEvent(id: number): EventRow {
  const event = events.find((item) => item.id === id)
  if (!event) {
    throw new Error('事件不存在或已被删除。')
  }
  return event
}

/** 演示数据：仍供 GIS 大屏等本地演示页复用。 */
export async function mockEventList(): Promise<EventRow[]> {
  await mockDelay(350)
  return events.map(clone)
}

const DETAIL_STATUS_BY_STAGE: Record<EventStage, EventDetailStatus> = {
  received: 'ACCEPTED',
  dispatched: 'DISPATCHED',
  on_scene: 'ON_SCENE',
  transferring: 'TRANSPORTING',
  arrived: 'ARRIVED',
}

const DETAIL_RISK_BY_LEVEL: Record<RiskLevel, EventDetailRiskLevel> = {
  high: 'HIGH',
  medium: 'MEDIUM',
  low: 'LOW',
}

/** 把列表演示数据补成详情接口口径，便于 mock 模式下展示完整字段。 */
function toDetail(event: EventRow): EventDetail {
  const status =
    event.status === 'ongoing' ? DETAIL_STATUS_BY_STAGE[event.stage] : ('CLOSED' as const)
  const patient = event.patientName
    ? {
        id: String(event.id + 50000),
        patientNo: event.patientNo,
        name: event.patientName,
        gender: 'MALE' as const,
        age: 40 + event.id,
        stage: status,
        sourceSystem: '120',
        syncedAt: event.occurredAt,
        readOnly: true,
      }
    : null
  const dispatched = event.stage !== 'received'
  return {
    id: String(event.id),
    eventNo: event.eventNo,
    status,
    riskLevel: DETAIL_RISK_BY_LEVEL[event.riskLevel],
    triageLevel: event.triageLevel,
    chiefComplaint: event.chiefComplaint,
    address: event.address,
    callTime: event.occurredAt,
    occurredAt: event.occurredAt,
    targetOrgId: null,
    targetDeptId: null,
    patientId: patient?.id ?? null,
    version: 1,
    updatedAt: event.occurredAt,
    patient,
    latestDispatchTask: dispatched
      ? {
          id: String(event.id + 70000),
          taskNo: `TSK-${event.eventNo}`,
          extTaskNo: `120-${event.eventNo}`,
          status,
          ambulanceId: '3101',
          dispatchedAt: event.occurredAt,
        }
      : null,
    ambulance: dispatched
      ? {
          id: '3101',
          vehicleCode: 'AMB-003',
          plateNo: '川A12345',
          status: 'DISPATCHED',
          lastLocation: {
            longitude: 104.0658,
            latitude: 30.6594,
            locatedAt: event.occurredAt,
          },
        }
      : null,
  }
}

/** 事件详情（列表/详情分离：详情独立请求）。 */
export async function mockEventDetail(id: number): Promise<EventDetail> {
  await mockDelay(200)
  return toDetail(findEvent(id))
}

/** 状态推进：按接警 → 出车 → 到场 → 转运 → 到院 顺序推进，写入只读时间线。 */
export async function mockAdvanceEventStage(id: number): Promise<EventRow> {
  await mockDelay(250)
  const event = findEvent(id)
  const next = nextStage(event.stage)
  if (!next) {
    throw new Error('事件已到院，无法继续推进。')
  }
  event.stage = next
  event.timeline = [
    ...event.timeline,
    node(next, `${STAGE_LABEL[next]}节点上报`, new Date().toISOString()),
  ]
  return clone(event)
}

/** 事件信息修改（字段白名单）。 */
export async function mockUpdateEvent(id: number, payload: EventUpdatePayload): Promise<EventRow> {
  await mockDelay(250)
  const event = findEvent(id)
  event.chiefComplaint = payload.chiefComplaint
  event.provisionalDiagnosis = payload.provisionalDiagnosis || null
  event.address = payload.address
  event.riskLevel = payload.riskLevel
  return clone(event)
}

/** 关闭事件：终态，不再接受推进。 */
export async function mockCloseEvent(id: number): Promise<EventRow> {
  await mockDelay(250)
  const event = findEvent(id)
  event.status = 'closed'
  event.timeline = [...event.timeline, node('closed', '关闭事件', new Date().toISOString())]
  return clone(event)
}

/** 作废事件（软删除，保留痕迹）· DELETE /events/{id}。 */
export async function mockVoidEvent(id: number): Promise<EventDeleteResult> {
  await mockDelay(250)
  const event = findEvent(id)
  event.status = 'voided'
  event.timeline = [...event.timeline, node('voided', '作废事件', new Date().toISOString())]
  return { id: String(event.id), deleted: true }
}
