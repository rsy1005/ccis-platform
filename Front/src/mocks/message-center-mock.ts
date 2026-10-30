import type {
  MessageLevel,
  MessageRow,
  MessageTarget,
  MessageUnreadCount,
} from '@/features/hospital-warning/message-center/types/message-center'
import { mockDelay } from '@/mocks/mock-delay'
import { formatDate } from '@/utils/format-date'

export type { MessageRow, MessageUnreadCount }

/**
 * 消息中心演示数据。
 * 内容按原型截图整理，共 16 条：预警 5 条、会诊 3 条、系统 4 条、任务 4 条，其中 10 条初始未读。
 * 已读状态由 mock 侧模拟服务端持久化，前端不再写入 localStorage。
 */

/** 种子数据以「距当前多少分钟」描述，便于展示 today 的时间格式 */
const BASE_TIME = Date.now()

interface MessageSeed {
  id: number
  category: MessageRow['category']
  level: MessageLevel
  title: string
  description: string
  /** 距离模块初始化时的分钟数 */
  minutesAgo: number
  /** 初始是否已读 */
  read: boolean
  target: MessageTarget
}

const SEEDS: MessageSeed[] = [
  {
    id: 1,
    category: 'warning',
    level: 'level1',
    title: 'GCS≤8 院前危急预警',
    description: '院前传回 GCS 7分，呼吸 12 次/分，SpO2 88%，疑似中毒或脑出血，已触发危急预警。',
    minutesAgo: 6,
    read: false,
    target: { path: '/dispatch/events' },
  },
  {
    id: 2,
    category: 'warning',
    level: 'level2',
    title: '患者 P-10002 分诊级别升级：III → II（生命体征恶化）',
    description: '诊室：红区-诊室 · SpO2 持续下降至 89% · HR 上升至 135，建议立即转入抢救室。',
    minutesAgo: 30,
    read: false,
    target: { path: '/warning/focus-patients' },
  },
  {
    id: 3,
    category: 'task',
    level: '',
    title: '预警处置任务分配',
    description: 'W-202606190003（GCS≤8 + 呼吸抑制）已分配至李护士，请尽快完成床旁评估。',
    minutesAgo: 35,
    read: false,
    target: { path: '/warning/focus-patients' },
  },
  {
    id: 4,
    category: 'warning',
    level: '',
    title: 'STEMI 危急值合并预警',
    description: '患者李建华 肌钙蛋白 I 12.5 ng/mL，心电图 V1-V4 ST 抬高 2-3mm，已触发高危预警。',
    minutesAgo: 60,
    read: true,
    target: { path: '/patients/3001' },
  },
  {
    id: 5,
    category: 'warning',
    level: '',
    title: '急性心衰风险预警',
    description: '患者沈大伟 BNP 升高 + RR 28 + SpO2 92% + 双下肢水肿，请立即确认。',
    minutesAgo: 3,
    read: false,
    target: { path: '/patients/3002' },
  },
  {
    id: 6,
    category: 'task',
    level: '',
    title: '复评记录缺失提醒',
    description: '质控检测到 P-10003 NEWS≥6 预警未在 30 分钟内复评并归档，请责任医护补录。',
    minutesAgo: 12,
    read: false,
    target: { path: '/medical-quality' },
  },
  {
    id: 7,
    category: 'system',
    level: '',
    title: 'AT-EWM v1.3.0 影子运行启动',
    description: 'AI 模型管理员已启动新版预警模型影子运行，当前不影响线上决策。',
    minutesAgo: 12,
    read: false,
    target: { path: '/warning' },
  },
  {
    id: 8,
    category: 'task',
    level: '',
    title: '院前预通知',
    description:
      '车载终端接入预通知：胸痛待查患者（疑似 ACS）预计 12 分钟后到院，请急诊科做好接诊准备。',
    minutesAgo: 15,
    read: true,
    target: { path: '/dispatch/events' },
  },
  {
    id: 9,
    category: 'consultation',
    level: '',
    title: '创伤中心会诊意见已出',
    description: 'C-202606-007 周专家建议优先处置颈髓及胸腹损伤，必要时 DCS 损伤控制，已部分采纳。',
    minutesAgo: 20,
    read: false,
    target: { path: '/consultations' },
  },
  {
    id: 10,
    category: 'warning',
    level: '',
    title: '卒中 NIHSS≥6 预警',
    description: '患者王秀英 NIHSS 12 分，右侧肢体肌力 0 级，发病 90min 内，请立即评估。',
    minutesAgo: 25,
    read: false,
    target: { path: '/patients/3003' },
  },
  {
    id: 11,
    category: 'system',
    level: '',
    title: 'LIS 接口延迟告警',
    description: '近 30 分钟 LIS 化验报告接口平均延迟超过 10s，当前延迟 11.2s，请运维关注。',
    minutesAgo: 30,
    read: false,
    target: { path: '/warning' },
  },
  {
    id: 12,
    category: 'consultation',
    level: '',
    title: '多学科会诊申请待响应',
    description: 'P-10002 脓毒症休克多学科会诊申请已提交 40 分钟，请心内科、感染科尽快响应。',
    minutesAgo: 45,
    read: true,
    target: { path: '/consultations' },
  },
  {
    id: 13,
    category: 'consultation',
    level: '',
    title: '会诊影像资料已上传',
    description: 'C-202606-005 头颅 CT 与胸部 CT 影像已上传，请会诊专家及时查阅并补充意见。',
    minutesAgo: 120,
    read: true,
    target: { path: '/consultations' },
  },
  {
    id: 14,
    category: 'system',
    level: '',
    title: '床旁设备数据网关升级完成',
    description: '重症医学科 12 台床旁设备数据网关已升级至 v2.4.1，采集延迟恢复至 1.2s 以内。',
    minutesAgo: 180,
    read: true,
    target: { path: '/devices' },
  },
  {
    id: 15,
    category: 'system',
    level: '',
    title: '预警模型每日效果评估完成',
    description: 'AT-EWM 模型昨日预警准确率 91.4%，假阳性率 6.8%，整体表现稳定。',
    minutesAgo: 240,
    read: true,
    target: { path: '/warning' },
  },
  {
    id: 16,
    category: 'task',
    level: '',
    title: '交班草稿待确认',
    description: '抢救区早班交班单已自动生成，请确认后提交',
    minutesAgo: 2,
    read: false,
    target: { path: '/handover', query: {} },
  },
]

function seedTime(minutesAgo: number) {
  return BASE_TIME - minutesAgo * 60_000
}

/** 模拟服务端消息表，已读状态在进程内保持 */
const rows: MessageRow[] = SEEDS.map((seed) => ({
  id: seed.id,
  category: seed.category,
  level: seed.level,
  title: seed.title,
  description: seed.description,
  createdAt: formatDate(new Date(seedTime(seed.minutesAgo))),
  readAt: seed.read ? formatDate(new Date(seedTime(seed.minutesAgo) + 120_000)) : null,
  target: { ...seed.target, query: seed.target.query ? { ...seed.target.query } : undefined },
}))

/** mock 侧已读持久化，仅用于模拟服务端保存，真实接口接入后可整体删除 */
const READ_STATE_KEY = 'huaxi:mock:message-read-at'

function loadReadState(): Record<number, string> {
  try {
    const raw = sessionStorage.getItem(READ_STATE_KEY)
    return raw ? (JSON.parse(raw) as Record<number, string>) : {}
  } catch {
    return {}
  }
}

function persistReadState() {
  try {
    const state: Record<number, string> = {}
    rows.forEach((row) => {
      if (row.readAt) {
        state[row.id] = row.readAt
      }
    })
    sessionStorage.setItem(READ_STATE_KEY, JSON.stringify(state))
  } catch {
    // 存储不可用时保持内存态即可
  }
}

const storedReadState = loadReadState()
rows.forEach((row) => {
  row.readAt = storedReadState[row.id] ?? row.readAt
})

/** 新增消息的自增 id，接在种子数据之后 */
let messageIdSeq = SEEDS.reduce((max, seed) => Math.max(max, seed.id), 0)

function nextMessageId() {
  messageIdSeq += 1
  return messageIdSeq
}

/** 排序口径与服务端一致：等级高的在前，同等级按创建时间倒序 */
const LEVEL_ORDER: Record<MessageLevel, number> = { level1: 0, level2: 1, level3: 2, '': 3 }

function compareMessage(a: MessageRow, b: MessageRow) {
  const byLevel = LEVEL_ORDER[a.level] - LEVEL_ORDER[b.level]
  return byLevel !== 0 ? byLevel : b.createdAt.localeCompare(a.createdAt)
}

/** 模拟写入消息（实时出警超时提醒等系统推送统一落到服务端消息表） */
export async function mockCreateMessage(input: {
  category: MessageRow['category']
  level?: MessageLevel
  title: string
  description: string
  target: MessageTarget
}): Promise<MessageRow> {
  await mockDelay(120)
  const row: MessageRow = {
    id: nextMessageId(),
    category: input.category,
    level: input.level ?? '',
    title: input.title,
    description: input.description,
    createdAt: formatDate(new Date()),
    readAt: null,
    target: { ...input.target, query: input.target.query ? { ...input.target.query } : undefined },
  }
  rows.push(row)
  return { ...row, target: { ...row.target } }
}

/** 模拟 GET /api/v1/messages */
export async function mockMessageList(): Promise<MessageRow[]> {
  await mockDelay(160)
  return rows
    .map((row) => ({
      ...row,
      target: { ...row.target, query: row.target.query ? { ...row.target.query } : undefined },
    }))
    .sort(compareMessage)
}

/** 模拟 GET /api/v1/messages/unread-count */
export async function mockMessageUnreadCount(): Promise<MessageUnreadCount> {
  await mockDelay(80)
  return {
    unreadCount: rows.filter((row) => row.readAt === null).length,
    total: rows.length,
  }
}

/** 模拟 PUT /api/v1/messages/{id}/read，重复调用幂等 */
export async function mockMarkMessageRead(id: number): Promise<{ id: number; readAt: string }> {
  await mockDelay(120)
  const row = rows.find((item) => item.id === id)
  if (!row) {
    throw new Error('消息不存在')
  }
  row.readAt ??= formatDate(new Date())
  persistReadState()
  return { id: row.id, readAt: row.readAt }
}

/** 模拟 PUT /api/v1/messages/read-all */
export async function mockMarkAllMessagesRead(): Promise<{
  updatedCount: number
  unreadCount: number
  readAt: string
}> {
  await mockDelay(160)
  const readAt = formatDate(new Date())
  let updatedCount = 0
  for (const row of rows) {
    if (row.readAt === null) {
      row.readAt = readAt
      updatedCount += 1
    }
  }
  persistReadState()
  return { updatedCount, unreadCount: 0, readAt }
}
