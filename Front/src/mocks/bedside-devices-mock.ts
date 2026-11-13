import { mockDelay } from '@/mocks/mock-delay'

/**
 * 床旁设备演示数据。
 * 字段口径对齐后端：类型、状态、同步状态均为英文码，展示层负责中文映射。
 */

export type DeviceStatus = 'IDLE' | 'BOUND' | 'IN_USE' | 'MAINTENANCE'

export type DeviceTypeCode =
  'MONITOR' | 'INFUSION_PUMP' | 'DEFIBRILLATOR' | 'VENTILATOR' | 'DETECTOR' | 'CAMERA'

export type DeviceCollectionStatus = 'COLLECTING' | 'PAUSED' | 'UNSUPPORTED'

export type DeviceSyncStatus = 'SYNCED' | 'PENDING' | 'FAILED'

export type DeviceExtSource = 'HIS' | 'EMR' | 'GATEWAY' | 'MANUAL'

export interface DeviceTypeOption {
  value: DeviceTypeCode
  label: string
  collectionStatus: DeviceCollectionStatus
}

export interface DeviceRow {
  id: string
  /** 设备编号，如 DEV-MON-001 */
  code: string
  /** 设备类型英文码，中文名称由 GET /devices/type-options 提供 */
  typeCode: DeviceTypeCode
  /** 设备型号，如 迈瑞 uMEC12 */
  model: string
  /** 所属机构/科室，如 威远县人民医院 / 急诊科 */
  orgDept: string
  /** 绑定科室（空表示未绑定） */
  boundDept: string
  /** 关联床位，如 急诊-01 */
  bedNo: string
  /** 关联医生 */
  doctorName: string
  /** 关联患者 */
  patientName: string
  /** 当前状态 */
  status: DeviceStatus
  /** 开始使用时间（ISO） */
  startTime?: string
  /** 使用时长展示，如 2h 36m */
  useDuration?: string
  /** 位置，如 急诊科 */
  location: string
  /** 镜像来源系统 */
  extSource: DeviceExtSource
  /** 外部系统主键 */
  extId: string
  /** 最近同步时间 */
  syncedAt: string
  /** 同步状态 */
  syncStatus: DeviceSyncStatus
  /** 摄像头流地址（仅 CAMERA 类型有值，短时效现签、不进 OSS） */
  streamUrl?: string
  /** 摄像头流地址过期时间 */
  streamExpireAt?: string
}

/** 设备详情：只读台账字段 + 类型展示信息，不含使用/巡检历史。 */
export interface DeviceDetail extends DeviceRow {
  /** 类型中文名称，由类型字典给出 */
  typeLabel: string
  collectionStatus: DeviceCollectionStatus
}

export interface DeviceListQuery {
  pageNum?: number
  pageSize?: number
  status?: DeviceStatus | ''
  typeCode?: DeviceTypeCode | ''
  patientKeyword?: string
  dept?: string
  code?: string
}

export interface DevicePage {
  list: DeviceRow[]
  total: number
  statusCounts: Record<DeviceStatus, number>
}

const DEVICE_TYPE_OPTIONS: DeviceTypeOption[] = [
  { value: 'MONITOR', label: '监护仪', collectionStatus: 'COLLECTING' },
  { value: 'INFUSION_PUMP', label: '输液泵', collectionStatus: 'COLLECTING' },
  { value: 'DEFIBRILLATOR', label: '除颤仪', collectionStatus: 'UNSUPPORTED' },
  { value: 'VENTILATOR', label: '呼吸机', collectionStatus: 'COLLECTING' },
  { value: 'DETECTOR', label: '检测仪', collectionStatus: 'PAUSED' },
  { value: 'CAMERA', label: '摄像头', collectionStatus: 'COLLECTING' },
]

interface DeviceSeed {
  id: string
  code: string
  typeCode: DeviceTypeCode
  model: string
  orgDept: string
  status: DeviceStatus
  extra?: Partial<DeviceRow>
}

const DEVICE_SEEDS: DeviceSeed[] = [
  {
    id: 'dev-001',
    code: 'DEV-MON-001',
    typeCode: 'MONITOR',
    model: '迈瑞 uMEC12',
    orgDept: '威远县人民医院 / 急诊科',
    status: 'IN_USE',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-01',
      doctorName: '王秀兰',
      patientName: '王秀兰',
      startTime: '2026-10-22T06:33:00',
      useDuration: '2h 36m',
      location: '急诊科',
    },
  },
  {
    id: 'dev-002',
    code: 'DEV-MON-002',
    typeCode: 'MONITOR',
    model: '飞利浦 MP20',
    orgDept: '威远县人民医院 / 重症医学科',
    status: 'BOUND',
    extra: {
      boundDept: 'ICU',
      bedNo: 'ICU-02',
      doctorName: '张桂英',
      patientName: '张桂英',
      startTime: '2026-10-22T08:00:00',
      location: 'ICU',
    },
  },
  {
    id: 'dev-003',
    code: 'DEV-INF-001',
    typeCode: 'INFUSION_PUMP',
    model: '史密斯 Graseby 1200',
    orgDept: '清溪镇中心卫生院 / 急诊科',
    status: 'BOUND',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-02',
      doctorName: '李国强',
      patientName: '李国强',
      startTime: '2026-10-22T07:00:00',
      location: '急诊科',
    },
  },
  {
    id: 'dev-004',
    code: 'DEV-DEF-001',
    typeCode: 'DEFIBRILLATOR',
    model: '迈瑞 BeneHeart D3',
    orgDept: '新填镇卫生院',
    status: 'IDLE',
    extra: { location: '库房', syncStatus: 'PENDING', syncedAt: '2026-10-29 08:10' },
  },
  {
    id: 'dev-005',
    code: 'DEV-MON-003',
    typeCode: 'MONITOR',
    model: '迈瑞 iMEC 12',
    orgDept: '新填镇卫生院',
    status: 'MAINTENANCE',
    extra: { location: '维修间', syncStatus: 'FAILED', syncedAt: '2026-10-28 21:00' },
  },
  {
    id: 'dev-006',
    code: 'DEV-INF-002',
    typeCode: 'INFUSION_PUMP',
    model: '费森尤斯 Agilia',
    orgDept: '清溪镇中心卫生院 / 急诊科',
    status: 'IN_USE',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-03',
      doctorName: '孙敏',
      patientName: '陈建国',
      startTime: '2026-10-21T16:25:00',
      useDuration: '18h 05m',
      location: '急诊科',
    },
  },
  {
    id: 'dev-007',
    code: 'DEV-VEN-001',
    typeCode: 'VENTILATOR',
    model: '迈瑞 SV300',
    orgDept: '威远县人民医院 / 急诊科',
    status: 'IDLE',
    extra: { location: '急诊科' },
  },
  {
    id: 'dev-008',
    code: 'DEV-MON-004',
    typeCode: 'MONITOR',
    model: '理邦 iM8',
    orgDept: '四川大学华西医院 / 重症医学科',
    status: 'IN_USE',
    extra: {
      boundDept: 'ICU',
      bedNo: 'ICU-01',
      doctorName: '赵敏',
      patientName: '赵敏',
      startTime: '2026-10-29T03:30:00',
      useDuration: '6h 12m',
      location: 'ICU',
      extSource: 'EMR',
    },
  },
  {
    id: 'dev-009',
    code: 'DEV-INF-003',
    typeCode: 'INFUSION_PUMP',
    model: '贝朗 Perfusor',
    orgDept: '四川大学华西医院 / 急诊科',
    status: 'IN_USE',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-04',
      doctorName: '刘芳',
      patientName: '李明',
      startTime: '2026-10-29T06:00:00',
      useDuration: '3h 40m',
      location: '急诊科',
    },
  },
  {
    id: 'dev-010',
    code: 'DEV-DET-001',
    typeCode: 'DETECTOR',
    model: '雷度 ABL800',
    orgDept: '内江市第一人民医院 / 急诊科',
    status: 'IDLE',
    extra: { location: '库房', extSource: 'MANUAL', syncStatus: 'PENDING' },
  },
  {
    id: 'dev-011',
    code: 'DEV-VEN-002',
    typeCode: 'VENTILATOR',
    model: '德尔格 Savina 300',
    orgDept: '四川大学华西医院 / 重症医学科',
    status: 'BOUND',
    extra: {
      boundDept: 'ICU',
      bedNo: 'ICU-07',
      doctorName: '周强',
      patientName: '何秀兰',
      location: 'ICU',
    },
  },
  {
    id: 'dev-012',
    code: 'DEV-DEF-002',
    typeCode: 'DEFIBRILLATOR',
    model: '飞利浦 HeartStart',
    orgDept: '内江市第一人民医院 / 重症医学科',
    status: 'IDLE',
    extra: { location: '库房' },
  },
  {
    id: 'dev-013',
    code: 'DEV-MON-005',
    typeCode: 'MONITOR',
    model: '宝莱特 M9500',
    orgDept: '清溪镇中心卫生院 / 急诊科',
    status: 'IN_USE',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-05',
      doctorName: '孙磊',
      patientName: '王桂芳',
      startTime: '2026-10-29T08:20:00',
      useDuration: '1h 20m',
      location: '急诊科',
      extSource: 'GATEWAY',
    },
  },
  {
    id: 'dev-014',
    code: 'DEV-INF-004',
    typeCode: 'INFUSION_PUMP',
    model: '史密斯 1200',
    orgDept: '威远县人民医院 / 急诊科',
    status: 'IN_USE',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-06',
      doctorName: '陈建国',
      patientName: '刘海',
      startTime: '2026-10-28T00:30:00',
      useDuration: '9h 15m',
      location: '急诊科',
      syncStatus: 'FAILED',
      syncedAt: '2026-10-28 20:45',
    },
  },
  {
    id: 'dev-015',
    code: 'DEV-DET-002',
    typeCode: 'DETECTOR',
    model: '雅培 i-STAT',
    orgDept: '成武县人民医院 / 急诊科',
    status: 'IDLE',
    extra: { location: '库房', extSource: 'MANUAL', syncedAt: '2026-10-27 10:20' },
  },
  {
    id: 'dev-016',
    code: 'DEV-VEN-003',
    typeCode: 'VENTILATOR',
    model: '迈瑞 SV600',
    orgDept: '成武县人民医院 / 重症医学科',
    status: 'MAINTENANCE',
    extra: {
      location: '维修间',
      extSource: 'GATEWAY',
      syncStatus: 'PENDING',
      syncedAt: '2026-10-29 07:30',
    },
  },
  {
    id: 'dev-cam-001',
    code: 'DEV-CAM-001',
    typeCode: 'CAMERA',
    model: '海康威视 DS-2CD2T47',
    orgDept: '威远县人民医院 / 急诊科',
    status: 'BOUND',
    extra: {
      boundDept: '急诊科',
      bedNo: '急诊-01',
      location: '急诊-01 床旁',
      streamUrl: 'https://demo.huaxi.local/live/cam-001/index.m3u8',
      streamExpireAt: '2026-10-29 12:30',
    },
  },
  {
    id: 'dev-cam-002',
    code: 'DEV-CAM-002',
    typeCode: 'CAMERA',
    model: '大华 DH-IPC-HFW',
    orgDept: '威远县人民医院 / 门诊部',
    status: 'IDLE',
    extra: {
      location: '门诊大厅公共区域',
      streamUrl: 'https://demo.huaxi.local/live/cam-002/index.m3u8',
      streamExpireAt: '2026-10-29 12:30',
    },
  },
]

function makeDevice(seed: DeviceSeed): DeviceRow {
  return {
    id: seed.id,
    code: seed.code,
    typeCode: seed.typeCode,
    model: seed.model,
    orgDept: seed.orgDept,
    boundDept: '',
    bedNo: '',
    doctorName: '',
    patientName: '',
    status: seed.status,
    location: '',
    extSource: 'HIS',
    extId: `HIS-${seed.code}`,
    syncedAt: '2026-10-29 09:30',
    syncStatus: 'SYNCED',
    ...seed.extra,
  }
}

const BASE_DEVICES: DeviceRow[] = DEVICE_SEEDS.map(makeDevice)

/** GET /devices/type-options —— 设备类型下拉字典。 */
export async function mockDeviceTypeOptions(): Promise<DeviceTypeOption[]> {
  await mockDelay(120)
  return DEVICE_TYPE_OPTIONS.map((option) => ({ ...option }))
}

/** GET /devices —— 服务端分页与筛选。 */
export async function mockDevices(query: DeviceListQuery = {}): Promise<DevicePage> {
  await mockDelay(150)
  const patientKeyword = query.patientKeyword?.trim() ?? ''
  const dept = query.dept?.trim() ?? ''
  const code = query.code?.trim() ?? ''
  const scoped = BASE_DEVICES.filter((device) => {
    if (query.typeCode && device.typeCode !== query.typeCode) {
      return false
    }
    if (patientKeyword && !`${device.patientName}${device.doctorName}`.includes(patientKeyword)) {
      return false
    }
    if (dept && !`${device.boundDept}${device.orgDept}`.includes(dept)) {
      return false
    }
    if (code && !device.code.includes(code)) {
      return false
    }
    return true
  })
  const statusCounts: Record<DeviceStatus, number> = {
    IDLE: 0,
    BOUND: 0,
    IN_USE: 0,
    MAINTENANCE: 0,
  }
  for (const device of scoped) {
    statusCounts[device.status] += 1
  }
  const filtered = query.status ? scoped.filter((device) => device.status === query.status) : scoped
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 10
  const start = (pageNum - 1) * pageSize
  return {
    list: filtered.slice(start, start + pageSize).map((device) => ({ ...device })),
    total: filtered.length,
    statusCounts,
  }
}

/** 床旁绑定入参：床位号 + 绑定科室（演示环境直接取床位管理数据）。 */
export interface BindDeviceBedPayload {
  bedNo: string
  boundDept: string
}

/** POST /devices/{id}/bed-bind —— 设备绑定床旁（维修中禁绑）。 */
export async function mockBindDeviceBed(id: string, payload: BindDeviceBedPayload): Promise<void> {
  await mockDelay(180)
  const device = BASE_DEVICES.find((item) => item.id === id)
  if (!device) {
    throw new Error('设备不存在或已被删除，请刷新后重试。')
  }
  if (device.status === 'MAINTENANCE') {
    throw new Error('维修中的设备不可绑定床旁。')
  }
  device.boundDept = payload.boundDept
  device.bedNo = payload.bedNo
  device.patientName = ''
  device.startTime = undefined
  device.useDuration = undefined
  device.status = 'BOUND'
}

/** POST /devices/{id}/bed-unbind —— 设备解除床旁绑定。 */
export async function mockUnbindDeviceBed(id: string): Promise<void> {
  await mockDelay(180)
  const device = BASE_DEVICES.find((item) => item.id === id)
  if (!device) {
    throw new Error('设备不存在或已被删除，请刷新后重试。')
  }
  if (device.status === 'IDLE' || !device.bedNo) {
    throw new Error('该设备尚未绑定床旁。')
  }
  device.boundDept = ''
  device.bedNo = ''
  device.patientName = ''
  device.startTime = undefined
  device.useDuration = undefined
  device.status = 'IDLE'
}

/** GET /devices/{id} —— 设备详情，独立于列表接口。 */
export async function mockDeviceDetail(id: string): Promise<DeviceDetail> {
  await mockDelay(150)
  const device = BASE_DEVICES.find((item) => item.id === id)
  if (!device) {
    throw new Error(`设备不存在：${id}`)
  }
  const typeOption = DEVICE_TYPE_OPTIONS.find((option) => option.value === device.typeCode)
  return {
    ...device,
    typeLabel: typeOption?.label ?? device.typeCode,
    collectionStatus: typeOption?.collectionStatus ?? 'UNSUPPORTED',
  }
}
