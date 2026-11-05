import type { AmbulanceStatus } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type {
  CreatedDispatchTask,
  CreateDispatchTaskPayload,
  DispatchChannelState,
  DispatchScreen,
  DispatchTask,
  DispatchTaskDetail,
  DispatchTaskNode,
  DispatchTaskNodeCode,
  DispatchTaskStatusCode,
  DispatchVehicleOption,
  DispatchVehicleOptionQuery,
  DispatchVehicleOptionResult,
  PendingDispatchTask,
  PendingDispatchTaskPage,
  PendingDispatchTaskQuery,
  PushCase120,
  RealtimeDispatchSnapshot,
  RealtimeVehicle,
  ScreenEventStatus,
  ScreenVehicleStatus,
  VehicleTrackPoint,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockEventList } from '@/mocks/event-mock'
import { mockDelay } from '@/mocks/mock-delay'

/** 演示用：格式化为后端统一格式（Y-m-d H:i:s）。 */
function dbTime(date: Date) {
  const pad = (value: number) => String(value).padStart(2, '0')
  return (
    `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ` +
    `${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
  )
}

/** 演示用：生成“多少分钟前”的 ISO 时间戳，便于构造超时/未超时场景。 */
function minutesAgo(minutes: number) {
  return new Date(Date.now() - minutes * 60000).toISOString()
}

/** 演示用：生成“多少分钟前”的本地时间文案（Y-m-d H:i:s）。 */
function minutesAgoText(minutes: number) {
  return dbTime(new Date(Date.now() - minutes * 60000))
}

/** 以「今天」为基准生成当日固定时刻的本地 ISO 时间，保证「今日调度事件」筛选默认可见。 */
function todayAt(hour: number, minute: number) {
  const now = new Date()
  const mm = String(now.getMonth() + 1).padStart(2, '0')
  const dd = String(now.getDate()).padStart(2, '0')
  const hh = String(hour).padStart(2, '0')
  const mi = String(minute).padStart(2, '0')
  return `${now.getFullYear()}-${mm}-${dd}T${hh}:${mi}:00`
}

/**
 * 实时出警演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 * statusSince 演示值：id 1 / 2 / 4 为超时车辆，id 6 正常，id 3 / 5 待命不监控。
 */
const realtimeVehicles: RealtimeVehicle[] = [
  {
    id: 1,
    plateNo: '川K1201',
    vehicleCode: 'AMB-1',
    status: 'dispatched',
    statusSince: minutesAgo(35),
    taskNo: 'EVT-20261015-01',
    eventId: 1,
    hospitalName: '威远县人民医院',
    crewNames: ['王建国', '陈静'],
    location: { lng: 105, lat: 30 },
  },
  {
    id: 2,
    plateNo: '川K1202',
    vehicleCode: 'AMB-2',
    status: 'on_scene',
    statusSince: minutesAgo(65),
    taskNo: 'EVT-20261015-02',
    eventId: 2,
    hospitalName: '威远县人民医院',
    crewNames: ['张伟', '李娜'],
    location: { lng: 105, lat: 30 },
  },
  {
    id: 3,
    plateNo: '川K1203',
    vehicleCode: 'AMB-3',
    status: 'standby',
    statusSince: minutesAgo(5),
    taskNo: null,
    eventId: null,
    hospitalName: '连界镇中心卫生院',
    crewNames: ['李明', '王芳'],
    location: null,
  },
  {
    id: 4,
    plateNo: '川K1204',
    vehicleCode: 'AMB-4',
    status: 'returning',
    statusSince: minutesAgo(50),
    taskNo: 'EVT-20261015-04',
    eventId: 3,
    hospitalName: '新场镇卫生院',
    crewNames: ['何医生', '杨护士'],
    location: { lng: 105, lat: 30 },
  },
  {
    id: 5,
    plateNo: '川K1205',
    vehicleCode: 'AMB-5',
    status: 'standby',
    statusSince: minutesAgo(25),
    taskNo: null,
    eventId: null,
    hospitalName: '四川大学华西医院',
    crewNames: ['刘敏', '赵敏'],
    location: null,
  },
  {
    id: 6,
    plateNo: '川K1206',
    vehicleCode: 'AMB-6',
    status: 'dispatched',
    statusSince: minutesAgo(12),
    taskNo: 'EVT-20261015-05',
    eventId: 4,
    hospitalName: '内江市第一人民医院',
    crewNames: ['孙丽', '罗护士'],
    location: { lng: 105, lat: 30 },
  },
]

/** 记录初始坐标，让演示点位围绕起点漂移，避免越跑越偏。 */
const baseLocations = realtimeVehicles.map((vehicle) =>
  vehicle.location ? { ...vehicle.location } : null,
)

const dispatchTasks: DispatchTask[] = [
  {
    id: 1,
    taskNo: 'EVT-20261015-01',
    vehicleId: 1,
    plateNo: '川K1201',
    hospitalName: '威远县人民医院',
    crewNames: ['王建国', '陈静'],
    chiefComplaint: '胸痛伴呼吸急促',
    address: '威远县严陵镇建设路9号',
    occurredAt: todayAt(20, 18),
    status: 'dispatched',
    source: 'external',
  },
  {
    id: 2,
    taskNo: 'EVT-20261015-02',
    vehicleId: 2,
    plateNo: '川K1202',
    hospitalName: '威远县人民医院',
    crewNames: ['张伟', '李娜'],
    chiefComplaint: '孕晚期胸痛、阴道流血',
    address: '内江市市中区交通路18号',
    occurredAt: todayAt(19, 3),
    status: 'on_scene',
    source: 'external',
  },
  {
    id: 3,
    taskNo: 'EVT-20261015-05',
    vehicleId: 6,
    plateNo: '川K1206',
    hospitalName: '内江市第一人民医院',
    crewNames: ['孙丽', '罗护士'],
    chiefComplaint: '意识模糊伴呕吐2小时',
    address: '威远县连界镇连界街88号',
    occurredAt: todayAt(17, 5),
    status: 'dispatched',
    source: 'external',
  },
  {
    id: 4,
    taskNo: 'EVT-20261015-06',
    vehicleId: 2,
    plateNo: '川K1202',
    hospitalName: '威远县人民医院',
    crewNames: ['张伟', '李娜'],
    chiefComplaint: '车祸外伤、右腿疼痛',
    address: '威远县连界镇连界街88号',
    occurredAt: todayAt(16, 42),
    status: 'on_scene',
    source: 'external',
  },
  {
    id: 5,
    taskNo: 'EVT-20261015-07',
    vehicleId: 4,
    plateNo: '川K1204',
    hospitalName: '新场镇卫生院',
    crewNames: ['何医生', '杨护士'],
    chiefComplaint: '胸闷伴气促',
    address: '威远县新场镇新兴街6号',
    occurredAt: todayAt(16, 10),
    status: 'on_scene',
    source: 'manual',
  },
  {
    id: 6,
    taskNo: 'EVT-20261015-08',
    vehicleId: 5,
    plateNo: '川K1205',
    hospitalName: '四川大学华西医院',
    crewNames: ['刘敏', '赵敏'],
    chiefComplaint: '上消化道出血',
    address: '威远县严陵镇人民路18号',
    occurredAt: todayAt(15, 38),
    status: 'dispatched',
    source: 'external',
  },
  {
    id: 7,
    taskNo: 'EVT-20261015-09',
    vehicleId: 3,
    plateNo: '川K1203',
    hospitalName: '连界镇中心卫生院',
    crewNames: ['李明', '王芳'],
    chiefComplaint: '摔伤右腕',
    address: '威远县龙会镇新民街5号',
    occurredAt: todayAt(15, 2),
    status: 'on_scene',
    source: 'manual',
  },
  {
    id: 8,
    taskNo: 'EVT-20261015-10',
    vehicleId: 1,
    plateNo: '川K1201',
    hospitalName: '威远县人民医院',
    crewNames: ['王建国', '陈静'],
    chiefComplaint: '头晕伴恶心30分钟',
    address: '威远县新场镇新兴街6号',
    occurredAt: todayAt(14, 26),
    status: 'dispatched',
    source: 'external',
  },
  {
    id: 9,
    taskNo: 'EVT-20261015-11',
    vehicleId: 6,
    plateNo: '川K1206',
    hospitalName: '内江市第一人民医院',
    crewNames: ['孙丽', '罗护士'],
    chiefComplaint: '孕晚期腹痛',
    address: '内江市市中区交通路18号',
    occurredAt: todayAt(13, 50),
    status: 'on_scene',
    source: 'external',
  },
  {
    id: 10,
    taskNo: 'EVT-20261015-12',
    vehicleId: 4,
    plateNo: '川K1204',
    hospitalName: '新场镇卫生院',
    crewNames: ['何医生', '杨护士'],
    chiefComplaint: '小儿高热惊厥',
    address: '威远县越溪镇越溪村3组',
    occurredAt: todayAt(13, 12),
    status: 'dispatched',
    source: 'manual',
  },
]

/**
 * 120 待派车演示数据。
 * 字段与后端 DispatchTaskListService::format 对齐，默认全部为 EXT_120 + PENDING。
 */
const pendingDispatchTasks: PendingDispatchTask[] = [
  {
    id: '70001',
    taskNo: 'TSK20261104001',
    extTaskNo: '120-20261104-0088',
    status: 'PENDING',
    callTime: minutesAgoText(12),
    address: '威远县严陵镇建设路9号',
    patientSummary: '张建国，男，56岁，胸痛伴呼吸急促',
    source: 'EXT_120',
    syncedAt: minutesAgoText(10),
    syncStatus: 'OK',
  },
  {
    id: '70002',
    taskNo: 'TSK20261104002',
    extTaskNo: '120-20261104-0089',
    status: 'PENDING',
    callTime: minutesAgoText(20),
    address: '内江市市中区交通路18号',
    patientSummary: '李秀兰，女，72岁，头晕伴恶心30分钟',
    source: 'EXT_120',
    syncedAt: minutesAgoText(18),
    syncStatus: 'STALE',
  },
  {
    id: '70003',
    taskNo: 'TSK20261104003',
    extTaskNo: null,
    status: 'PENDING',
    callTime: minutesAgoText(28),
    address: '威远县连界镇连界街88号',
    patientSummary: '王强，男，34岁，车祸外伤、右腿疼痛',
    source: 'EXT_120',
    syncedAt: minutesAgoText(26),
    syncStatus: 'FAILED',
  },
  {
    id: '70004',
    taskNo: 'TSK20261104004',
    extTaskNo: '120-20261104-0091',
    status: 'PENDING',
    callTime: minutesAgoText(35),
    address: '威远县新场镇新兴街6号',
    patientSummary: null,
    source: 'EXT_120',
    syncedAt: null,
    syncStatus: 'NONE',
  },
]

const AUTO_TASK_SAMPLES = [
  { chiefComplaint: '胸闷伴气促', address: '威远县严陵镇人民路18号' },
  { chiefComplaint: '车祸外伤、右腿疼痛', address: '威远县连界镇连界街88号' },
  { chiefComplaint: '头晕伴恶心30分钟', address: '威远县新场镇新兴街6号' },
]

let snapshotTick = 0
let taskSeq = 10
let nextTaskId = 100
let channelOnline = true
let lastReceivedAt: string | null = new Date().toISOString()

function pad(value: number) {
  return String(value).padStart(2, '0')
}

function nextTaskNo(prefix = 'EVT') {
  const now = new Date()
  const date = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}`
  taskSeq += 1
  return `${prefix}-${date}-${pad(taskSeq)}`
}

function moveVehicles() {
  realtimeVehicles.forEach((vehicle, index) => {
    const base = baseLocations[index]
    if (!vehicle.location || !base) {
      return
    }
    vehicle.location = {
      lng: base.lng + Math.sin(snapshotTick / 8 + index) * 0.008,
      lat: base.lat + Math.cos(snapshotTick / 9 + index) * 0.004,
    }
  })
}

/** 模拟医院 120 发车后自动推送任务，每 5 次快照（约 15 秒）生成一条。 */
function createExternalTask() {
  const vehicle = realtimeVehicles.find((item) => item.status === 'standby')
  if (!vehicle) {
    return
  }

  const sample = AUTO_TASK_SAMPLES[(taskSeq - 10) % AUTO_TASK_SAMPLES.length]
  const index = realtimeVehicles.indexOf(vehicle)
  const location = {
    lng: 104.7 + ((taskSeq - 10) % 4) * 0.02,
    lat: 29.54 + ((taskSeq - 10) % 3) * 0.01,
  }
  const taskNo = nextTaskNo()
  const occurredAt = new Date().toISOString()

  vehicle.status = 'dispatched'
  vehicle.statusSince = occurredAt
  vehicle.taskNo = taskNo
  vehicle.location = location
  if (index >= 0) {
    baseLocations[index] = { ...location }
  }

  dispatchTasks.unshift({
    id: (nextTaskId += 1),
    taskNo,
    vehicleId: vehicle.id,
    plateNo: vehicle.plateNo,
    hospitalName: vehicle.hospitalName,
    crewNames: [...vehicle.crewNames],
    chiefComplaint: sample.chiefComplaint,
    address: sample.address,
    occurredAt,
    status: 'dispatched',
    source: 'external',
  })

  lastReceivedAt = occurredAt
}

function cloneVehicles(): RealtimeVehicle[] {
  return realtimeVehicles.map((vehicle) => ({
    ...vehicle,
    crewNames: [...vehicle.crewNames],
    location: vehicle.location ? { ...vehicle.location } : null,
  }))
}

function cloneTasks(): DispatchTask[] {
  return dispatchTasks.map((task) => ({
    ...task,
    crewNames: [...task.crewNames],
  }))
}

function currentChannel(): DispatchChannelState {
  return {
    online: channelOnline,
    manualAllowed: !channelOnline,
    lastReceivedAt,
  }
}

/**
 * 实时出警演示快照。
 * 返回车辆、调度任务和 120 通道状态，模拟轮询一次拿全量数据。
 */
export async function mockRealtimeDispatchSnapshot(): Promise<RealtimeDispatchSnapshot> {
  await mockDelay(120)
  snapshotTick += 1
  moveVehicles()

  if (channelOnline && snapshotTick % 5 === 0) {
    createExternalTask()
  }

  return {
    vehicles: cloneVehicles(),
    tasks: cloneTasks(),
    channel: currentChannel(),
  }
}

const SCREEN_VEHICLE_STATUS: Record<AmbulanceStatus, ScreenVehicleStatus> = {
  standby: 'STANDBY',
  dispatched: 'DISPATCHED',
  on_scene: 'ON_SCENE',
  returning: 'RETURNING',
  offline: 'OFFLINE',
  maintenance: 'MAINTENANCE',
}

const SCREEN_EVENT_STATUS: Record<AmbulanceStatus, ScreenEventStatus> = {
  standby: 'ACCEPTED',
  dispatched: 'DISPATCHED',
  on_scene: 'ON_SCENE',
  returning: 'TRANSPORTING',
  offline: 'CLOSED',
  maintenance: 'CLOSED',
}

/** 演示用：实时调度大屏轮询（GET /v1/dispatch/screen）。 */
export async function mockDispatchScreen(): Promise<DispatchScreen> {
  await mockDelay(120)
  const vehicles = cloneVehicles()
  const activeTasks = cloneTasks().filter(
    (task) => task.status === 'dispatched' || task.status === 'on_scene',
  )

  return {
    serverTime: minutesAgoText(0),
    syncedAt: minutesAgoText(1),
    syncStatus: 'OK',
    kpis: {
      inTransitCount: activeTasks.length,
      availableVehicleCount: vehicles.filter((vehicle) => vehicle.status === 'standby').length,
      pendingTaskCount: pendingDispatchTasks.length,
    },
    inTransitEvents: activeTasks.map((task) => {
      const vehicle = vehicles.find((item) => item.id === task.vehicleId)
      return {
        eventId: String(task.id),
        eventNo: task.taskNo,
        status: SCREEN_EVENT_STATUS[task.status],
        riskLevel: 'MEDIUM',
        patientName: null,
        address: task.address,
        vehicleCode: vehicle?.vehicleCode ?? null,
        plateNo: task.plateNo,
        etaMinutes: 8,
        lastLocatedAt: task.occurredAt,
      }
    }),
    vehicles: vehicles.map((vehicle) => ({
      vehicleId: String(vehicle.id),
      vehicleCode: vehicle.vehicleCode,
      plateNo: vehicle.plateNo,
      status: SCREEN_VEHICLE_STATUS[vehicle.status],
      online: vehicle.status !== 'offline',
      longitude: vehicle.location?.lng ?? null,
      latitude: vehicle.location?.lat ?? null,
      locatedAt: vehicle.statusSince,
    })),
  }
}

/** 演示用：模拟 120 通道中断或恢复。 */
export function mockSetDispatchChannelOnline(online: boolean) {
  channelOnline = online
  if (online) {
    lastReceivedAt = new Date().toISOString()
  }
}

/**
 * 演示用：120 待派车任务分页。
 * 与后端一致：不传筛选时默认 EXT_120 + PENDING，关键字匹配任务号或地址，按呼救时间升序。
 */
export async function mockPendingDispatchTaskPage(
  query: PendingDispatchTaskQuery = {},
): Promise<PendingDispatchTaskPage> {
  await mockDelay(150)
  const source = query.source ?? 'EXT_120'
  const status = query.status ?? 'PENDING'
  const keyword = query.keyword?.trim().toLowerCase() ?? ''
  const pageNum = Math.max(1, query.pageNum ?? 1)
  const pageSize = Math.min(100, Math.max(1, query.pageSize ?? 20))

  const matched = pendingDispatchTasks
    .filter((task) => {
      if (task.source !== source || task.status !== status) {
        return false
      }
      if (!keyword) {
        return true
      }
      return (
        task.taskNo.toLowerCase().includes(keyword) || task.address.toLowerCase().includes(keyword)
      )
    })
    .sort((a, b) => (a.callTime ?? '').localeCompare(b.callTime ?? ''))

  const start = (pageNum - 1) * pageSize

  return {
    pageNum,
    pageSize,
    total: matched.length,
    list: matched.slice(start, start + pageSize).map((task) => ({ ...task })),
  }
}

const TASK_STATUS_LABEL: Record<DispatchTaskStatusCode, string> = {
  PENDING: '待派车',
  DISPATCHED: '已派车',
  ON_SCENE: '已到场',
  TRANSPORTING: '转运中',
  ARRIVED: '已到院',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
}

const NODE_FLOW: DispatchTaskNodeCode[] = [
  'ACCEPT',
  'DISPATCH',
  'ARRIVE_SCENE',
  'START_TRANSPORT',
  'ARRIVE_HOSPITAL',
  'COMPLETE',
]

/** 各状态已完成的节点数；已取消只保留接警节点。 */
const STATUS_NODE_COUNT: Record<DispatchTaskStatusCode, number> = {
  PENDING: 1,
  DISPATCHED: 2,
  ON_SCENE: 3,
  TRANSPORTING: 4,
  ARRIVED: 5,
  COMPLETED: 6,
  CANCELLED: 1,
}

/** 演示用：按状态补出节点时间，每步间隔 6 分钟。 */
function mockTaskNodes(
  status: DispatchTaskStatusCode,
  callTime: string | null,
): DispatchTaskNode[] {
  const base = callTime ? new Date(callTime.replace(' ', 'T')) : new Date()
  return NODE_FLOW.slice(0, STATUS_NODE_COUNT[status]).map((node, index) => ({
    node,
    occurredAt: dbTime(new Date(base.getTime() + index * 6 * 60000)),
    operatorName: index === 0 ? '李四' : '王五',
  }))
}

const AMBULANCE_TASK_STATUS: Record<AmbulanceStatus, DispatchTaskStatusCode> = {
  standby: 'PENDING',
  dispatched: 'DISPATCHED',
  on_scene: 'ON_SCENE',
  returning: 'TRANSPORTING',
  offline: 'PENDING',
  maintenance: 'PENDING',
}

/** 演示用：调度任务详情（GET /v1/dispatch/tasks/{id}）。 */
export async function mockFetchDispatchTaskDetail(
  id: number | string,
): Promise<DispatchTaskDetail> {
  await mockDelay(200)

  const pending = pendingDispatchTasks.find((task) => task.id === String(id))
  if (pending) {
    return {
      id: pending.id,
      taskNo: pending.taskNo,
      extTaskNo: pending.extTaskNo,
      source: pending.source,
      status: pending.status,
      currentStatusName: TASK_STATUS_LABEL[pending.status],
      eventId: null,
      eventNo: null,
      ambulanceId: null,
      vehicleCode: null,
      plateNo: null,
      callTime: pending.callTime,
      address: pending.address,
      dispatcherName: '李四',
      syncedAt: pending.syncedAt,
      syncStatus: pending.syncStatus,
      nodes: mockTaskNodes(pending.status, pending.callTime),
      crew: [],
    }
  }

  const task = dispatchTasks.find((item) => String(item.id) === String(id))
  if (!task) {
    throw new Error('调度任务不存在')
  }

  const vehicle = realtimeVehicles.find((item) => item.id === task.vehicleId)
  const status = AMBULANCE_TASK_STATUS[task.status]
  const isManual = task.source === 'manual'
  const callTime = dbTime(new Date(task.occurredAt))
  const eventId = vehicle?.eventId ?? null

  return {
    id: String(task.id),
    taskNo: task.taskNo,
    extTaskNo: isManual ? null : `120-${task.taskNo}`,
    source: isManual ? 'MANUAL' : 'EXT_120',
    status,
    currentStatusName: TASK_STATUS_LABEL[status],
    eventId: eventId === null ? null : String(eventId),
    eventNo: null,
    ambulanceId: String(task.vehicleId),
    vehicleCode: vehicle?.vehicleCode ?? null,
    plateNo: task.plateNo,
    callTime,
    address: task.address,
    dispatcherName: '李四',
    syncedAt: isManual ? null : callTime,
    syncStatus: isManual ? 'NONE' : 'OK',
    nodes: mockTaskNodes(status, callTime),
    crew: task.crewNames.map((name) => ({ name, role: null })),
  }
}

/** 演示用：查询 120 推送的病例信息（只读）。 */
export async function mockFetch120Case(taskNo: string): Promise<PushCase120> {
  await mockDelay(200)
  void taskNo
  return {
    patientName: '张某某',
    patientAge: 58,
    gender: 'male',
    contact: '138****1234',
    chiefComplaint: '胸痛伴呼吸急促',
    vitalSigns: [
      { name: '血压', value: '142/88 mmHg' },
      { name: '心率', value: '96 次/分' },
      { name: '呼吸', value: '24 次/分' },
      { name: '血氧', value: '95%' },
      { name: '体温', value: '36.8℃' },
    ],
    receivedAt: new Date().toISOString(),
  }
}

/** 演示用：查询车辆轨迹点。 */
export async function mockFetchVehicleTrack(vehicleId: number): Promise<VehicleTrackPoint[]> {
  await mockDelay(200)
  const vehicle = realtimeVehicles.find((item) => item.id === vehicleId)
  if (!vehicle || !vehicle.location) {
    return []
  }
  const points: VehicleTrackPoint[] = []
  for (let i = 0; i < 8; i++) {
    points.push({
      lng: Number((vehicle.location.lng - (7 - i) * 0.004).toFixed(6)),
      lat: Number((vehicle.location.lat - (7 - i) * 0.002).toFixed(6)),
      time: new Date(Date.now() - (7 - i) * 60000).toISOString(),
    })
  }
  return points
}

/** 演示用：派车车辆下拉 · GET /v1/dispatch/vehicle-options。 */
export async function mockFetchVehicleOptions(
  query: DispatchVehicleOptionQuery = {},
): Promise<DispatchVehicleOptionResult> {
  await mockDelay(200)
  const limit = Math.min(Math.max(query.limit ?? 50, 1), 200)
  const keyword = query.keyword?.trim().toLowerCase() ?? ''
  const matched = realtimeVehicles
    .filter((vehicle) => vehicle.status === 'standby' && vehicle.online !== false)
    .filter((vehicle) => {
      if (!keyword) {
        return true
      }
      return (
        vehicle.plateNo.toLowerCase().includes(keyword) ||
        vehicle.vehicleCode.toLowerCase().includes(keyword)
      )
    })
    .sort((left, right) => left.plateNo.localeCompare(right.plateNo, 'zh-CN'))

  const list: DispatchVehicleOption[] = matched.slice(0, limit).map((vehicle) => ({
    id: String(vehicle.id),
    vehicleCode: vehicle.vehicleCode,
    plateNo: vehicle.plateNo,
    vehicleType: null,
    orgId: null,
    orgName: vehicle.hospitalName,
    status: 'STANDBY',
    statusName: '待命',
    online: true,
    currentDriverName: vehicle.crewNames[0] ?? null,
    crewNames: [...vehicle.crewNames],
    lastLocatedAt: minutesAgoText(3),
  }))

  return {
    total: matched.length,
    list,
  }
}

/** 演示用：手动补录调度任务（POST /v1/dispatch/tasks）。未传事件时按表单字段建一条本地任务。 */
export async function mockCreateDispatchTask(
  payload: CreateDispatchTaskPayload,
): Promise<CreatedDispatchTask> {
  await mockDelay(300)

  const vehicle = realtimeVehicles.find((item) => String(item.id) === payload.ambulanceId)
  if (!vehicle) {
    throw new Error('救护车不存在')
  }
  if (vehicle.status === 'dispatched' || vehicle.status === 'on_scene') {
    throw new Error('该车辆正在出警中')
  }

  let chiefComplaint = payload.chiefComplaint?.trim() ?? ''
  let address = payload.address?.trim() ?? ''
  let occurredAt = payload.occurredAt ?? ''
  let linkedEventId = 900000 + nextTaskId

  if (payload.eventId) {
    const event = (await mockEventList()).find((item) => String(item.id) === payload.eventId)
    if (!event) {
      throw new Error('关联急救事件不存在')
    }
    if (event.status !== 'ongoing') {
      throw new Error('事件已关闭，无法创建调度任务')
    }
    chiefComplaint = event.chiefComplaint
    address = event.address
    occurredAt = event.occurredAt
    linkedEventId = event.id
  } else if (!payload.extTaskNo?.trim() || !chiefComplaint || !address || !occurredAt) {
    throw new Error('手动建事件缺少必填项')
  }

  const taskNo = nextTaskNo('TSK')
  const index = realtimeVehicles.indexOf(vehicle)
  const location = vehicle.location ?? { lng: 105, lat: 30 }
  vehicle.status = 'dispatched'
  vehicle.statusSince = new Date().toISOString()
  vehicle.taskNo = taskNo
  vehicle.eventId = linkedEventId
  vehicle.location = location
  if (index >= 0) {
    baseLocations[index] = { ...location }
  }

  const task: DispatchTask = {
    id: (nextTaskId += 1),
    taskNo,
    vehicleId: vehicle.id,
    plateNo: vehicle.plateNo,
    hospitalName: vehicle.hospitalName,
    crewNames: [...vehicle.crewNames],
    chiefComplaint,
    address,
    occurredAt,
    status: 'dispatched',
    source: 'manual',
  }
  dispatchTasks.unshift(task)

  return {
    id: String(task.id),
    taskNo,
    source: 'MANUAL',
    eventId: String(linkedEventId),
    ambulanceId: String(vehicle.id),
    status: 'PENDING',
    syncStatus: 'NONE',
    createdAt: minutesAgoText(0),
  }
}
