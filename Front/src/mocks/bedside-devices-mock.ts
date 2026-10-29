import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把床旁设备管理视图跑通，不能当作正式接口字段。
 */

export type DeviceStatus = 'IDLE' | 'BOUND' | 'IN_USE' | 'MAINTENANCE'

export interface DeviceRow {
  id: string
  /** 设备编号，如 DEV-MON-001 */
  code: string
  /** 设备类型，如 监护仪、输液泵 */
  type: string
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
}

export interface DeviceUseRecord {
  id: string
  startTime: string
  endTime?: string
  doctorName: string
  bedNo?: string
  duration?: string
  status: 'IN_USE' | 'RETURNED_OK' | 'RETURNED_ABNORMAL'
  remark?: string
}

export interface DeviceInspection {
  id: string
  deviceId: string
  deviceCode: string
  itemName: string
  result: '正常' | '异常'
  inspector: string
  time: string
}

const BASE_DEVICES: DeviceRow[] = [
  {
    id: 'dev-001',
    code: 'DEV-MON-001',
    type: '监护仪',
    model: '迈瑞 uMEC12',
    orgDept: '威远县人民医院 / 急诊科',
    boundDept: '急诊科',
    bedNo: '急诊-01',
    doctorName: '王秀兰',
    patientName: '王秀兰',
    status: 'IN_USE',
    startTime: '2026-10-22T06:33:00',
    useDuration: '2h 36m',
    location: '急诊科',
  },
  {
    id: 'dev-002',
    code: 'DEV-MON-002',
    type: '监护仪',
    model: '飞利浦 MP20',
    orgDept: '威远县人民医院 / 重症医学科',
    boundDept: 'ICU',
    bedNo: 'ICU-02',
    doctorName: '张桂英',
    patientName: '张桂英',
    status: 'BOUND',
    startTime: '2026-10-22T08:00:00',
    location: 'ICU',
  },
  {
    id: 'dev-003',
    code: 'DEV-INF-001',
    type: '输液泵',
    model: '史密斯 Graseby 1200',
    orgDept: '清溪镇中心卫生院 / 急诊科',
    boundDept: '急诊科',
    bedNo: '急诊-02',
    doctorName: '李国强',
    patientName: '李国强',
    status: 'BOUND',
    startTime: '2026-10-22T07:00:00',
    location: '急诊科',
  },
  {
    id: 'dev-004',
    code: 'DEV-DEF-001',
    type: '除颤仪',
    model: '迈瑞 BeneHeart D3',
    orgDept: '新填镇卫生院',
    boundDept: '',
    bedNo: '',
    doctorName: '',
    patientName: '',
    status: 'IDLE',
    location: '库房',
  },
  {
    id: 'dev-005',
    code: 'DEV-MON-003',
    type: '监护仪',
    model: '迈瑞 iMEC 12',
    orgDept: '新填镇卫生院',
    boundDept: '',
    bedNo: '',
    doctorName: '',
    patientName: '',
    status: 'MAINTENANCE',
    location: '维修间',
  },
  {
    id: 'dev-006',
    code: 'DEV-MES-001',
    type: '输液泵',
    model: '费森尤斯 Agilia',
    orgDept: '清溪镇中心卫生院 / 急诊科',
    boundDept: '急诊科',
    bedNo: '急诊-03',
    doctorName: '孙敏',
    patientName: '陈建国',
    status: 'IN_USE',
    startTime: '2026-10-21T16:25:00',
    useDuration: '18h 05m',
    location: '急诊科',
  },
  {
    id: 'dev-007',
    code: 'DEV-VEN-001',
    type: '输液泵',
    model: '贝朗 Perfusor',
    orgDept: '威远县人民医院 / 急诊科',
    boundDept: '',
    bedNo: '',
    doctorName: '',
    patientName: '',
    status: 'IDLE',
    location: '急诊科',
  },
]

/** 各设备使用记录（详情弹窗用） */
const USE_RECORD_MAP: Record<string, DeviceUseRecord[]> = {
  'dev-001': [
    {
      id: 'ur-001',
      startTime: '2026-10-22 09:12',
      doctorName: '王秀兰',
      bedNo: '急诊-01',
      status: 'IN_USE',
      remark: '持续监护中',
    },
    {
      id: 'ur-002',
      startTime: '2026-10-20 09:00',
      endTime: '2026-10-20 18:40',
      doctorName: '张桂英',
      bedNo: 'ICU-02',
      duration: '用时 9h 40m · 归还至科室库房',
      status: 'RETURNED_OK',
    },
    {
      id: 'ur-003',
      startTime: '2026-10-18 20:15',
      endTime: '2026-10-19 08:02',
      doctorName: '李国强',
      bedNo: '急诊-02',
      duration: '用时 11h 47m · 归还至科室库房',
      status: 'RETURNED_OK',
    },
  ],
  'dev-002': [
    {
      id: 'ur-004',
      startTime: '2026-10-21 10:30',
      endTime: '2026-10-21 14:20',
      doctorName: '赵敏',
      bedNo: 'ICU-03',
      duration: '用时 3h 50m · 归还至科室库房',
      status: 'RETURNED_OK',
    },
  ],
  'dev-003': [
    {
      id: 'ur-005',
      startTime: '2026-10-22 08:00',
      doctorName: '李国强',
      bedNo: '急诊-02',
      status: 'IN_USE',
    },
  ],
  'dev-006': [
    {
      id: 'ur-006',
      startTime: '2026-10-21 16:25',
      doctorName: '孙敏',
      bedNo: '急诊-03',
      status: 'IN_USE',
    },
    {
      id: 'ur-007',
      startTime: '2026-10-20 08:00',
      endTime: '2026-10-20 16:30',
      doctorName: '曹诚俊',
      bedNo: '急诊-02',
      duration: '用时 8h 30m · 归还至维修',
      status: 'RETURNED_ABNORMAL',
      remark: '流速校准异常',
    },
  ],
}

const BASE_INSPECTIONS: DeviceInspection[] = [
  {
    id: 'insp-001',
    deviceId: 'dev-001',
    deviceCode: 'DEV-MON-001',
    itemName: '导联线与电极',
    result: '异常',
    inspector: '孙敏',
    time: '2026-10-15T10:08:00',
  },
  {
    id: 'insp-002',
    deviceId: 'dev-003',
    deviceCode: 'DEV-INF-001',
    itemName: '整机功能',
    result: '异常',
    inspector: '孙敏',
    time: '2026-10-15T10:07:30',
  },
  {
    id: 'insp-003',
    deviceId: 'dev-006',
    deviceCode: 'DEV-MES-001',
    itemName: '流速校准',
    result: '正常',
    inspector: '孙敏',
    time: '2026-10-15T10:10:00',
  },
  {
    id: 'insp-004',
    deviceId: 'dev-004',
    deviceCode: 'DEV-DEF-001',
    itemName: '管路气密性',
    result: '正常',
    inspector: '孙敏',
    time: '2026-10-15T10:20:00',
  },
]

export interface BedsideDevicesOverview {
  devices: DeviceRow[]
  inspections: DeviceInspection[]
}

export async function mockFetchBedsideDevices(): Promise<BedsideDevicesOverview> {
  await mockDelay(150)
  return {
    devices: BASE_DEVICES.map((d) => ({ ...d })),
    inspections: BASE_INSPECTIONS.map((i) => ({ ...i })),
  }
}

export function mockGetDeviceRecords(deviceId: string): DeviceUseRecord[] {
  return USE_RECORD_MAP[deviceId] ?? [
    {
      id: `${deviceId}-default`,
      startTime: '2026-10-20 09:00',
      endTime: '2026-10-20 17:30',
      doctorName: '示例医生',
      bedNo: '示例床位',
      duration: '用时 8h 30m · 归还至科室库房',
      status: 'RETURNED_OK',
    },
  ]
}
