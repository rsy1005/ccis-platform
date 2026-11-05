import type {
  DispatchChannelState,
  DispatchTask,
  ManualDispatchTaskForm,
  PushCase120,
  RealtimeDispatchSnapshot,
  RealtimeVehicle,
  VehicleTrackPoint,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockDelay } from '@/mocks/mock-delay'

/** 演示用：生成“多少分钟前”的 ISO 时间戳，便于构造超时/未超时场景。 */
function minutesAgo(minutes: number) {
  return new Date(Date.now() - minutes * 60000).toISOString()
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

function nextTaskNo() {
  const now = new Date()
  const date = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}`
  taskSeq += 1
  return `EVT-${date}-${pad(taskSeq)}`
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

/** 演示用：模拟 120 通道中断或恢复。 */
export function mockSetDispatchChannelOnline(online: boolean) {
  channelOnline = online
  if (online) {
    lastReceivedAt = new Date().toISOString()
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

/** 演示用：手动补录一条未接收到的 120 任务。 */
export async function mockCreateManualDispatchTask(
  form: ManualDispatchTaskForm,
): Promise<DispatchTask> {
  await mockDelay(300)

  if (channelOnline) {
    throw new Error('120 通道正常，无需手动建单')
  }

  const taskNo = form.taskNo.trim()
  if (dispatchTasks.some((task) => task.taskNo === taskNo)) {
    throw new Error('任务号已存在')
  }

  const vehicle = realtimeVehicles.find((item) => item.id === form.vehicleId)
  if (!vehicle) {
    throw new Error('车辆不存在')
  }
  if (vehicle.status === 'dispatched' || vehicle.status === 'on_scene') {
    throw new Error('该车辆正在出警中')
  }

  const index = realtimeVehicles.indexOf(vehicle)
  const location = vehicle.location ?? { lng: 105, lat: 30 }
  vehicle.status = 'dispatched'
  vehicle.statusSince = new Date().toISOString()
  vehicle.taskNo = taskNo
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
    chiefComplaint: form.chiefComplaint.trim(),
    address: form.address.trim(),
    occurredAt: form.occurredAt,
    status: 'dispatched',
    source: 'manual',
  }
  dispatchTasks.unshift(task)

  return { ...task, crewNames: [...task.crewNames] }
}
