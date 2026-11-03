import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把床位全景视图跑通，不能当作正式接口字段。
 */

export type BedStatus = 'OCCUPIED' | 'CLEANING' | 'MAINTENANCE' | 'AVAILABLE'
export type BedType = 'ICU' | 'ERS' | 'RESP' | 'CARD' | 'NEURO' | 'GENERAL'
export type Severity = 'CRITICAL' | 'URGENT' | 'GENERAL'

export interface BedPatient {
  name: string
  severity: Severity
}

export interface BedTile {
  id: string
  bedNo: string
  status: BedStatus
  bedType: BedType
  patient?: BedPatient
}

export interface BedDeptRow {
  deptName: string
  deptType: BedType
  beds: BedTile[]
}

export interface HospitalBedGroup {
  hospital: string
  depts: BedDeptRow[]
}

export interface BedOverviewStats {
  total: number
  occupied: number
  available: number
  cleaning: number
  maintenance: number
  /** 入住率 0~1 */
  utilizationRate: number
  /** 床位占用率（已占用 / 可开放床位）0~1 */
  occupancyRate: number
}

export interface BedListItem extends BedTile {
  hospital: string
  deptName: string
  deptType: BedType
}

export interface BedListQuery {
  pageNum?: number
  pageSize?: number
  hospital?: string
  deptType?: BedType | ''
  status?: BedStatus | ''
  keyword?: string
}

export interface BedListPage {
  list: BedListItem[]
  total: number
}

export type BedGender = 'MALE' | 'FEMALE'

export interface BedDetailPatient extends BedPatient {
  gender: BedGender
  age: number
  diagnosis: string
  admittedAt: string
}

export interface BedCamera {
  cameraId: string
  cameraName: string
  online: boolean
  playUrl: string
  expireAt: string
}

export interface BedVitals {
  hr: number
  spo2: number
  rr: number
  nibp: string
  temp: number
  updatedAt: string
}

export interface BedDetail {
  id: string
  bedNo: string
  hospital: string
  deptName: string
  deptType: BedType
  status: BedStatus
  patient?: BedDetailPatient
  camera: BedCamera
  vitals?: BedVitals
  /** 绑定设备数量，设备明细需单独请求 GET /beds/{id}/devices */
  deviceCount: number
}

export type BedDeviceStatus = 'BOUND' | 'IN_USE' | 'MAINTENANCE'

export interface BedBoundDevice {
  id: string
  code: string
  typeLabel: string
  model: string
  status: BedDeviceStatus
  boundAt: string
}

export interface CriticalAlert {
  id: string
  time: string
  title: string
  location: string
  level: Severity
}

export interface BedOverview {
  hospitals: HospitalBedGroup[]
  stats: BedOverviewStats
  alerts: CriticalAlert[]
  /** 右侧栏重症监控区域数据 */
  monitor: {
    bedCount: number
    totalPatients: number
    occupied: number
    cleaning: number
  }
  /** 右侧栏床房体征（展示用静态数字，非实时） */
  vitals: {
    hr: number
    spo2: number
    rr: number
    nibp: string
  }
}

function makeBed(
  id: string,
  bedNo: string,
  status: BedStatus,
  bedType: BedType,
  patient?: BedPatient,
): BedTile {
  return { id, bedNo, status, bedType, patient }
}

function makeDept(deptName: string, deptType: BedType, beds: BedTile[]): BedDeptRow {
  return { deptName, deptType, beds }
}

/** 4 家医院 × 2~3 科室 × 8~10 床位，总计约 90 床位。 */
const HOSPITALS: HospitalBedGroup[] = [
  {
    hospital: '成武县人民医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('cw-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', { name: '张佳美', severity: 'URGENT' }),
        makeBed('cw-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', {
          name: '李国强',
          severity: 'CRITICAL',
        }),
        makeBed('cw-ers-03', '急诊 A-3', 'OCCUPIED', 'ERS', {
          name: '王秀兰',
          severity: 'GENERAL',
        }),
        makeBed('cw-ers-04', '急诊 A-4', 'CLEANING', 'ERS'),
        makeBed('cw-ers-05', '急诊 A-5', 'OCCUPIED', 'ERS', {
          name: '陈建国',
          severity: 'CRITICAL',
        }),
        makeBed('cw-ers-06', '急诊 A-6', 'AVAILABLE', 'ERS'),
        makeBed('cw-ers-07', '急诊 B-1', 'OCCUPIED', 'ERS', { name: '赵敏', severity: 'URGENT' }),
        makeBed('cw-ers-08', '急诊 B-2', 'OCCUPIED', 'ERS', { name: '孙磊', severity: 'GENERAL' }),
        makeBed('cw-ers-09', '急诊 B-3', 'MAINTENANCE', 'ERS'),
        makeBed('cw-ers-10', '急诊 B-4', 'AVAILABLE', 'ERS'),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('cw-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '周强', severity: 'CRITICAL' }),
        makeBed('cw-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '吴琳', severity: 'CRITICAL' }),
        makeBed('cw-icu-03', 'ICU-3', 'OCCUPIED', 'ICU', { name: '郭庆南', severity: 'URGENT' }),
        makeBed('cw-icu-04', 'ICU-4', 'CLEANING', 'ICU'),
        makeBed('cw-icu-05', 'ICU-5', 'OCCUPIED', 'ICU', { name: '赵明', severity: 'CRITICAL' }),
        makeBed('cw-icu-06', 'ICU-6', 'OCCUPIED', 'ICU', { name: '何秀兰', severity: 'URGENT' }),
        makeBed('cw-icu-07', 'ICU-7', 'AVAILABLE', 'ICU'),
        makeBed('cw-icu-08', 'ICU-8', 'MAINTENANCE', 'ICU'),
      ]),
    ],
  },
  {
    hospital: '威远县人民医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('wy-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', { name: '刘芳', severity: 'CRITICAL' }),
        makeBed('wy-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', { name: '陈建国', severity: 'URGENT' }),
        makeBed('wy-ers-03', '急诊 A-3', 'AVAILABLE', 'ERS'),
        makeBed('wy-ers-04', '急诊 A-4', 'OCCUPIED', 'ERS', { name: '孙磊', severity: 'URGENT' }),
        makeBed('wy-ers-05', '急诊 A-5', 'OCCUPIED', 'ERS', {
          name: '张佳美',
          severity: 'GENERAL',
        }),
        makeBed('wy-ers-06', '急诊 A-6', 'CLEANING', 'ERS'),
        makeBed('wy-ers-07', '急诊 B-1', 'OCCUPIED', 'ERS', {
          name: '李国强',
          severity: 'CRITICAL',
        }),
        makeBed('wy-ers-08', '急诊 B-2', 'AVAILABLE', 'ERS'),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('wy-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '赵敏', severity: 'CRITICAL' }),
        makeBed('wy-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '周强', severity: 'CRITICAL' }),
        makeBed('wy-icu-03', 'ICU-3', 'OCCUPIED', 'ICU', { name: '吴琳', severity: 'URGENT' }),
        makeBed('wy-icu-04', 'ICU-4', 'CLEANING', 'ICU'),
        makeBed('wy-icu-05', 'ICU-5', 'OCCUPIED', 'ICU', { name: '郭庆南', severity: 'URGENT' }),
        makeBed('wy-icu-06', 'ICU-6', 'AVAILABLE', 'ICU'),
        makeBed('wy-icu-07', 'ICU-7', 'OCCUPIED', 'ICU', { name: '何秀兰', severity: 'CRITICAL' }),
        makeBed('wy-icu-08', 'ICU-8', 'MAINTENANCE', 'ICU'),
      ]),
    ],
  },
  {
    hospital: '四川大学华西医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('hx-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', {
          name: '王秀兰',
          severity: 'CRITICAL',
        }),
        makeBed('hx-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', { name: '刘芳', severity: 'URGENT' }),
        makeBed('hx-ers-03', '急诊 A-3', 'OCCUPIED', 'ERS', { name: '陈建国', severity: 'URGENT' }),
        makeBed('hx-ers-04', '急诊 A-4', 'AVAILABLE', 'ERS'),
        makeBed('hx-ers-05', '急诊 A-5', 'CLEANING', 'ERS'),
        makeBed('hx-ers-06', '急诊 B-1', 'OCCUPIED', 'ERS', {
          name: '张佳美',
          severity: 'GENERAL',
        }),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('hx-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '赵敏', severity: 'CRITICAL' }),
        makeBed('hx-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '周强', severity: 'CRITICAL' }),
        makeBed('hx-icu-03', 'ICU-3', 'OCCUPIED', 'ICU', { name: '吴琳', severity: 'CRITICAL' }),
        makeBed('hx-icu-04', 'ICU-4', 'OCCUPIED', 'ICU', { name: '郭庆南', severity: 'URGENT' }),
        makeBed('hx-icu-05', 'ICU-5', 'CLEANING', 'ICU'),
        makeBed('hx-icu-06', 'ICU-6', 'AVAILABLE', 'ICU'),
        makeBed('hx-icu-07', 'ICU-7', 'OCCUPIED', 'ICU', { name: '何秀兰', severity: 'CRITICAL' }),
        makeBed('hx-icu-08', 'ICU-8', 'OCCUPIED', 'ICU', { name: '李国强', severity: 'CRITICAL' }),
      ]),
    ],
  },
  {
    hospital: '内江市第一人民医院',
    depts: [
      makeDept('急诊科', 'ERS', [
        makeBed('nj-ers-01', '急诊 A-1', 'OCCUPIED', 'ERS', { name: '孙磊', severity: 'CRITICAL' }),
        makeBed('nj-ers-02', '急诊 A-2', 'OCCUPIED', 'ERS', { name: '赵敏', severity: 'URGENT' }),
        makeBed('nj-ers-03', '急诊 A-3', 'AVAILABLE', 'ERS'),
        makeBed('nj-ers-04', '急诊 A-4', 'OCCUPIED', 'ERS', { name: '何秀兰', severity: 'URGENT' }),
        makeBed('nj-ers-05', '急诊 A-5', 'CLEANING', 'ERS'),
        makeBed('nj-ers-06', '急诊 B-1', 'OCCUPIED', 'ERS', { name: '吴琳', severity: 'GENERAL' }),
      ]),
      makeDept('重症医学科', 'ICU', [
        makeBed('nj-icu-01', 'ICU-1', 'OCCUPIED', 'ICU', { name: '张佳美', severity: 'CRITICAL' }),
        makeBed('nj-icu-02', 'ICU-2', 'OCCUPIED', 'ICU', { name: '刘芳', severity: 'URGENT' }),
        makeBed('nj-icu-03', 'ICU-3', 'CLEANING', 'ICU'),
        makeBed('nj-icu-04', 'ICU-4', 'OCCUPIED', 'ICU', { name: '陈建国', severity: 'CRITICAL' }),
        makeBed('nj-icu-05', 'ICU-5', 'AVAILABLE', 'ICU'),
        makeBed('nj-icu-06', 'ICU-6', 'MAINTENANCE', 'ICU'),
      ]),
    ],
  },
]

const ALERTS: CriticalAlert[] = [
  {
    id: 'a-01',
    time: '09:42',
    title: '张佳美 SpO₂ 降至 82%',
    location: '威远县人民医院 ICU-2',
    level: 'CRITICAL',
  },
  {
    id: 'a-02',
    time: '09:38',
    title: '成武县人民医院 ICU-5 心电异常',
    location: '成武县人民医院 ICU-5',
    level: 'CRITICAL',
  },
  {
    id: 'a-03',
    time: '09:25',
    title: '何秀兰 NEWS 评分升至 9',
    location: '威远县人民医院 ICU-7',
    level: 'CRITICAL',
  },
  {
    id: 'a-04',
    time: '09:12',
    title: '陈建国 转入 ICU',
    location: '成武县人民医院 ICU',
    level: 'URGENT',
  },
  {
    id: 'a-05',
    time: '09:05',
    title: '周强 膜肺参数告警',
    location: '成武县人民医院 ICU-1',
    level: 'CRITICAL',
  },
  {
    id: 'a-06',
    time: '08:50',
    title: '孙磊 转入观察区',
    location: '内江市第一人民医院',
    level: 'URGENT',
  },
]

function buildStats(): BedOverviewStats {
  let total = 0
  let occupied = 0
  let available = 0
  let cleaning = 0
  let maintenance = 0
  for (const h of HOSPITALS) {
    for (const d of h.depts) {
      for (const b of d.beds) {
        total++
        switch (b.status) {
          case 'OCCUPIED':
            occupied++
            break
          case 'CLEANING':
            cleaning++
            break
          case 'MAINTENANCE':
            maintenance++
            break
          case 'AVAILABLE':
            available++
            break
        }
      }
    }
  }
  const openBeds = total - maintenance
  return {
    total,
    occupied,
    available,
    cleaning,
    maintenance,
    utilizationRate: total ? occupied / total : 0,
    occupancyRate: openBeds > 0 ? occupied / openBeds : 0,
  }
}

const BASE: BedOverview = {
  hospitals: HOSPITALS,
  stats: buildStats(),
  alerts: ALERTS,
  monitor: {
    bedCount: 88,
    totalPatients: 62,
    occupied: 58,
    cleaning: 8,
  },
  vitals: {
    hr: 84,
    spo2: 93,
    rr: 18,
    nibp: '110/65',
  },
}

export async function mockFetchBedOverview(): Promise<BedOverview> {
  await mockDelay(200)
  return {
    ...BASE,
    hospitals: HOSPITALS.map((h) => ({
      ...h,
      depts: h.depts.map((d) => ({
        ...d,
        beds: d.beds.map((b) => ({ ...b })),
      })),
    })),
  }
}

const DETAIL_DIAGNOSES = [
  '急性心肌梗死',
  '重症肺炎',
  '脑出血术后',
  '慢阻肺急性加重',
  '感染性休克',
  '急性胰腺炎',
]

const BED_DEVICE_SEEDS: Array<{
  code: string
  typeLabel: string
  model: string
  status: BedDeviceStatus
}> = [
  { code: 'DEV-MON', typeLabel: '监护仪', model: '迈瑞 uMEC12', status: 'IN_USE' },
  { code: 'DEV-INF', typeLabel: '输液泵', model: '史密斯 Graseby 1200', status: 'BOUND' },
  { code: 'DEV-VEN', typeLabel: '呼吸机', model: '德尔格 Savina 300', status: 'IN_USE' },
]

function hashCode(value: string) {
  return Array.from(value).reduce((sum, ch) => sum + ch.charCodeAt(0), 0)
}

function listAllBeds(): BedListItem[] {
  const list: BedListItem[] = []
  for (const hospital of HOSPITALS) {
    for (const dept of hospital.depts) {
      for (const bed of dept.beds) {
        list.push({
          ...bed,
          hospital: hospital.hospital,
          deptName: dept.deptName,
          deptType: dept.deptType,
        })
      }
    }
  }
  return list
}

function paginate<T>(list: T[], pageNum = 1, pageSize = 10) {
  const start = (pageNum - 1) * pageSize
  return { list: list.slice(start, start + pageSize), total: list.length }
}

function buildBedDevices(bed: BedListItem): BedBoundDevice[] {
  if (bed.status !== 'OCCUPIED') {
    return []
  }
  const count = (bed.id.length % BED_DEVICE_SEEDS.length) + 1
  return BED_DEVICE_SEEDS.slice(0, count).map((seed, index) => ({
    id: `${bed.id}-dev-${index + 1}`,
    code: `${seed.code}-${(hashCode(bed.id) % 90) + 10}`,
    typeLabel: seed.typeLabel,
    model: seed.model,
    status: seed.status,
    boundAt: '2026-10-29 08:20',
  }))
}

/** GET /beds —— 服务端分页 + 筛选。 */
export async function mockBedList(query: BedListQuery = {}): Promise<BedListPage> {
  await mockDelay(150)
  const keyword = query.keyword?.trim() ?? ''
  const filtered = listAllBeds().filter((bed) => {
    if (query.hospital && bed.hospital !== query.hospital) {
      return false
    }
    if (query.deptType && bed.deptType !== query.deptType) {
      return false
    }
    if (query.status && bed.status !== query.status) {
      return false
    }
    if (keyword && !`${bed.bedNo}${bed.patient?.name ?? ''}`.includes(keyword)) {
      return false
    }
    return true
  })
  return paginate(filtered, query.pageNum ?? 1, query.pageSize ?? 20)
}

/** GET /beds/{id} —— 床位监护详情，不复用列表行数据。 */
export async function mockBedDetail(id: string): Promise<BedDetail> {
  await mockDelay(150)
  const bed = listAllBeds().find((item) => item.id === id)
  if (!bed) {
    throw new Error(`床位不存在：${id}`)
  }
  const hash = hashCode(bed.id)
  const patient: BedDetailPatient | undefined = bed.patient
    ? {
        ...bed.patient,
        gender: hash % 2 === 0 ? 'MALE' : 'FEMALE',
        age: 40 + (hash % 40),
        diagnosis: DETAIL_DIAGNOSES[hash % DETAIL_DIAGNOSES.length],
        admittedAt: '2026-10-29 06:30',
      }
    : undefined
  return {
    id: bed.id,
    bedNo: bed.bedNo,
    hospital: bed.hospital,
    deptName: bed.deptName,
    deptType: bed.deptType,
    status: bed.status,
    patient,
    camera: {
      cameraId: `cam-${bed.id}`,
      cameraName: `${bed.bedNo} 床旁摄像头`,
      online: bed.status === 'OCCUPIED',
      playUrl: `https://demo.huaxi.local/live/${bed.id}/index.m3u8`,
      expireAt: '2026-10-29 12:30',
    },
    vitals: patient
      ? {
          hr: 62 + (hash % 40),
          spo2: 88 + (hash % 10),
          rr: 14 + (hash % 8),
          nibp: `${110 + (hash % 30)}/${65 + (hash % 15)}`,
          temp: Math.round(36 + (hash % 2)),
          updatedAt: '2026-10-29 09:42',
        }
      : undefined,
    deviceCount: buildBedDevices(bed).length,
  }
}

/** GET /beds/{id}/devices —— 床位绑定设备，独立于详情接口。 */
export async function mockBedDevices(id: string): Promise<BedBoundDevice[]> {
  await mockDelay(150)
  const bed = listAllBeds().find((item) => item.id === id)
  if (!bed) {
    throw new Error(`床位不存在：${id}`)
  }
  return buildBedDevices(bed)
}
